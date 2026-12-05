<?php

declare(strict_types = 1);

namespace Civi\Keyring\Permission;

use Civi\Api4\KeyringProfile;
use Civi\Core\Event\GenericHookEvent;
use Civi\Core\Service\AutoSubscriber;
use Civi\Keyring\Value;

/**
 * Scope profile, token and denial results to the current domain.
 */
final class ProfileDomain extends AutoSubscriber {

  /**
   * @return array<string, string>
   */
  public static function getSubscribedEvents(): array {
    return ['hook_civicrm_selectWhereClause' => 'onSelectWhere'];
  }

  public static function onSelectWhere(GenericHookEvent $event): void {
    [$entity, $clauses] = $event->getHookValues();
    if (!in_array($entity, ['KeyringProfile', 'KeyringToken', 'KeyringDenial'], TRUE)) {
      return;
    }
    $domain = \CRM_Core_BAO_Domain::getDomainID();
    [$field, $condition] = $entity === 'KeyringDenial'
      ? ['token_id', 'IN (SELECT id FROM civicrm_keyring_token WHERE domain_id = ' . $domain . ')']
      : ['domain_id', '= ' . $domain];
    $clauses = Value::row($clauses);
    $clauses[$field] = [...Value::arrayField($clauses, $field), $condition];
    $event->__set('clauses', $clauses);
  }

  public static function requireProfile(int $id): void {
    $exists = KeyringProfile::get(FALSE)
      ->addWhere('domain_id', '=', \CRM_Core_BAO_Domain::getDomainID())
      ->addWhere('id', '=', $id)
      ->selectRowCount()
      ->execute()
      ->count();
    if (!$exists) {
      throw new \CRM_Core_Exception('Keyring: choose a permission profile in this domain.');
    }
  }

}
