<?php

declare(strict_types = 1);

namespace Civi\Keyring\Permission;

use Civi\Core\Event\PreEvent;
use Civi\Core\Service\AutoSubscriber;
use Civi\Keyring\Expiry;
use Civi\Keyring\KeyringException;
use Civi\Keyring\Value;

/**
 * Validates scope assignments, immutable issuance fields and expiry dates on DAO writes.
 */
final class TokenWriteSubscriber extends AutoSubscriber {

  /**
   * @return array<string, string>
   */
  public static function getSubscribedEvents(): array {
    return ['hook_civicrm_pre' => 'onPre'];
  }

  public static function onPre(PreEvent $event): void {
    // Hook fields are ['op', 'objectName', 'id', 'params'].
    [$op, $entity, $id, $params] = $event->getHookValues();
    if ($entity !== \Civi\Api4\KeyringToken::getEntityName()) {
      return;
    }
    $incoming = Value::row($params);
    if ($op === 'create' || $op === 'edit') {
      TokenScopeWrite::apply($event, $incoming);
    }
    if ($op !== 'edit' || !is_numeric($id)) {
      return;
    }
    if (array_key_exists('token_hash', $incoming)) {
      throw new \CRM_Core_Exception(ImmutableFields::refusal('token_hash'));
    }

    $stored = self::stored((int) $id);
    $violation = ImmutableFields::violation($incoming, $stored);
    if ($violation !== NULL) {
      throw new \CRM_Core_Exception(ImmutableFields::refusal($violation));
    }

    $normalized = self::normalizeExpiry($incoming, $stored);
    if ($normalized !== NULL) {
      // PreEvent::$params is a live reference to the record the DAO is about
      // to write; its __set() is a no-op because it overrides getHookValues().
      $event->params['expires_at'] = $normalized;
    }
  }

  /**
   * The value `expires_at` should be written as, or NULL when the edit does not
   * change it. Re-sending the stored value is a no-op, so a token whose day has
   * already passed can still be relabelled.
   *
   * @param array<string, mixed> $incoming
   * @param array<string, mixed> $stored
   */
  private static function normalizeExpiry(array $incoming, array $stored): ?string {
    if (!array_key_exists('expires_at', $incoming)) {
      return NULL;
    }
    $value = Value::text($incoming['expires_at']);
    if ($value === '' || Expiry::isSameInstant($value, Value::text($stored['expires_at'] ?? NULL))) {
      return NULL;
    }
    try {
      return Expiry::normalizeWritten($value);
    }
    catch (KeyringException $e) {
      throw new \CRM_Core_Exception($e->getMessage(), 0, [], $e);
    }
  }

  /**
   * @return array<string, mixed>
   */
  private static function stored(int $id): array {
    $row = \Civi\Api4\KeyringToken::get(FALSE)
      ->addSelect('domain_id', 'contact_id', 'token_prefix', 'created_id', 'created_date', 'expires_at')
      ->addWhere('id', '=', $id)
      ->addWhere('domain_id', '=', \CRM_Core_BAO_Domain::getDomainID())
      ->execute()
      ->first();
    if ($row === NULL) {
      throw new \CRM_Core_Exception('Keyring: token not found in this domain.');
    }
    return Value::row($row);
  }

}
