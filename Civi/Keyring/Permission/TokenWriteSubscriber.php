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
    if ($entity !== 'KeyringToken' || !in_array($op, ['create', 'edit'], TRUE)) {
      return;
    }
    $incoming = Value::row($params);
    TokenScopeWrite::apply($event, $incoming);
    $stored = $op === 'edit' ? self::checkEdit(Value::int($id), $incoming) : [];
    $normalized = self::normalizeExpiry($incoming, $stored);
    if ($normalized !== NULL) {
      // PreEvent::$params is a live reference to the record the DAO is about
      // to write; its __set() is a no-op because it overrides getHookValues().
      $event->params['expires_at'] = $normalized;
      $incoming['expires_at'] = $normalized;
    }
    ReportDeadline::apply($event, $incoming, $stored);
  }

  /**
   * @param array<string, mixed> $incoming
   * @return array<string, mixed>
   */
  private static function checkEdit(int $id, array $incoming): array {
    if (array_key_exists('token_hash', $incoming)) {
      throw new \CRM_Core_Exception(ImmutableFields::refusal('token_hash'));
    }
    $stored = self::stored($id);
    $violation = ImmutableFields::violation($incoming, $stored);
    if ($violation !== NULL) {
      throw new \CRM_Core_Exception(ImmutableFields::refusal($violation));
    }
    return $stored;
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
    // A locking read sees the committed deadline when two administrators edit the same token.
    // ckconform-ignore raw-sql -- APIv4 does not provide SELECT FOR UPDATE.
    $dao = \CRM_Core_DAO::executeQuery(
      'SELECT domain_id, contact_id, token_prefix, created_id, created_date, mode, expires_at, report_deadline
         FROM civicrm_keyring_token WHERE id = %1 AND domain_id = %2 FOR UPDATE',
      [1 => [$id, 'Integer'], 2 => [\CRM_Core_BAO_Domain::getDomainID(), 'Integer']],
    );
    if (!$dao instanceof \CRM_Core_DAO || !$dao->fetch()) {
      throw new \CRM_Core_Exception('Keyring: token not found in this domain.');
    }
    return Value::row($dao->toArray());
  }

}
