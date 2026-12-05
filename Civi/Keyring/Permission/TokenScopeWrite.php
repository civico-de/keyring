<?php

declare(strict_types = 1);

namespace Civi\Keyring\Permission;

use Civi\Core\Event\PreEvent;
use Civi\Keyring\ScopeProfiles;
use Civi\Keyring\Value;

final class TokenScopeWrite {

  /**
   * Set the two scope fields together on every assignment.
   *
   * @param array<string, mixed> $values
   */
  public static function apply(PreEvent $event, array $values): void {
    if (isset($values['domain_id']) && Value::int($values['domain_id']) !== \CRM_Core_BAO_Domain::getDomainID()) {
      throw new \CRM_Core_Exception('Keyring: token belongs to a different domain.');
    }
    if (
      $event->action === 'edit'
      && !array_key_exists('profile_id', $values)
      && !array_key_exists('permissions', $values)
    ) {
      return;
    }
    $profile = Value::strOrNull($values['profile_id'] ?? NULL);
    $permissions = $values['permissions'] ?? NULL;
    $direct = $permissions !== NULL && $permissions !== '';
    if (($profile !== NULL) === $direct) {
      throw new \CRM_Core_Exception('Keyring: choose a permission profile or individual permissions.');
    }
    // DAO::copyValues uses an empty string to write SQL NULL on updates.
    if ($profile !== NULL) {
      ProfileDomain::requireProfile(Value::int($profile));
      $event->params['permissions'] = '';
      return;
    }
    $event->params['permissions'] = ScopeProfiles::explicitPermissions($permissions);
    $event->params['profile_id'] = '';
  }

}
