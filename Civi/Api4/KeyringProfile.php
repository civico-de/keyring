<?php

declare(strict_types = 1);

namespace Civi\Api4;

use Civi\Keyring\Permissions;

/**
 * @searchable primary
 */
class KeyringProfile extends Generic\DAOEntity {

  public static function getUsage(bool $checkPermissions = TRUE): Action\KeyringProfile\GetUsage {
    return (new Action\KeyringProfile\GetUsage(static::getEntityName(), __FUNCTION__))
      ->setCheckPermissions($checkPermissions);
  }

  /**
   * @return array<string, list<mixed>>
   */
  public static function permissions(): array {
    $read = [[Permissions::MANAGE_OWN, Permissions::ADMINISTER]];
    return [
      'meta' => ['access CiviCRM'],
      'get' => $read,
      'autocomplete' => $read,
      'default' => [Permissions::ADMINISTER],
      'replace' => [\CRM_Core_Permission::ALWAYS_DENY_PERMISSION],
    ];
  }

}
