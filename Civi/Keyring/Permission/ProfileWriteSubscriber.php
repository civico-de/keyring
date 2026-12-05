<?php

declare(strict_types = 1);

namespace Civi\Keyring\Permission;

use Civi\Api4\KeyringToken;
use Civi\Core\Event\PreEvent;
use Civi\Core\Service\AutoSubscriber;
use Civi\Keyring\ScopeProfiles;
use Civi\Keyring\Value;

final class ProfileWriteSubscriber extends AutoSubscriber {

  /**
   * @return array<string, string>
   */
  public static function getSubscribedEvents(): array {
    return ['hook_civicrm_pre' => 'onPre'];
  }

  public static function onPre(PreEvent $event): void {
    if ($event->entity !== 'KeyringProfile') {
      return;
    }
    $values = Value::row($event->params);
    if ($event->id) {
      ProfileDomain::requireProfile((int) $event->id);
    }
    if ($event->action === 'delete') {
      self::requireUnused((int) $event->id);
      return;
    }
    if (isset($values['domain_id']) && ($event->id || !empty($values['check_permissions']))) {
      if (Value::int($values['domain_id']) !== \CRM_Core_BAO_Domain::getDomainID()) {
        throw new \CRM_Core_Exception('Keyring: the permission profile belongs to a different domain.');
      }
    }
    if (array_key_exists('name', $values)) {
      $event->params['name'] = ScopeProfiles::name($values['name']);
    }
    if ($event->action === 'create' && !isset($values['permissions'])) {
      $values['permissions'] = [];
    }
    if (array_key_exists('permissions', $values)) {
      $event->params['permissions'] = ScopeProfiles::explicitPermissions($values['permissions']);
    }
  }

  private static function requireUnused(int $id): void {
    $count = KeyringToken::get(FALSE)->addWhere('profile_id', '=', $id)->selectRowCount()->execute()->count();
    if ($count) {
      throw new \CRM_Core_Exception('Keyring: reassign the tokens using this profile before deleting it.');
    }
  }

}
