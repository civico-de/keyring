<?php

declare(strict_types = 1);

namespace Civi\Keyring\Upgrade;

use Civi\Keyring\Permissions;
use Civi\Keyring\ScopeService;
use Civi\Keyring\Value;

/**
 * Cross-domain profile writes during installation and migration.
 */
final class ProfileRows {

  public static function seed(int $domain): void {
    if (self::find($domain, 'empty') === NULL) {
      self::insert($domain, 'empty', []);
    }
  }

  /**
   * @param list<string> $permissions
   */
  public static function insert(int $domain, string $name, array $permissions): int {
    \CRM_Utils_SQL_Insert::into('civicrm_keyring_profile')->row([
      'domain_id' => $domain,
      'name' => $name,
      'permissions' => json_encode(self::explicit($permissions), JSON_THROW_ON_ERROR),
    ])->execute();
    return Value::int(\CRM_Core_DAO::singleValueQuery('SELECT LAST_INSERT_ID()'));
  }

  /**
   * @param list<string> $permissions
   * @return list<string>
   */
  public static function explicit(array $permissions): array {
    return array_values(array_diff(ScopeService::normalize($permissions), [Permissions::ALWAYS_IN_SCOPE]));
  }

  /**
   * @return list<string>
   */
  public static function decode(?string $json): array {
    if ($json === NULL || $json === '') {
      return [];
    }
    $list = json_decode($json, FALSE, flags: JSON_THROW_ON_ERROR);
    if (!is_array($list) || array_filter($list, 'is_string') !== $list) {
      throw new \CRM_Core_Exception('Keyring migration requires permission lists containing only strings.');
    }
    return self::explicit(array_values($list));
  }

  /**
   * @return array<string, mixed>|null
   */
  public static function find(int $domain, string $name): ?array {
    $dao = \CRM_Utils_SQL_Select::from('civicrm_keyring_profile')
      ->select('id, name, permissions')
      ->where('domain_id = #domain AND name = @name', ['domain' => $domain, 'name' => $name])
      ->execute();
    return $dao->fetch() ? Value::row($dao->toArray()) : NULL;
  }

}
