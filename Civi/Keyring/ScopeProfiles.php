<?php

declare(strict_types = 1);

namespace Civi\Keyring;

/**
 * Validates profile names and permission lists and reads legacy settings during upgrade.
 */
final class ScopeProfiles {

  public const SETTING = 'keyring_scope_profiles';

  /**
   * Offer registered permissions and keep previously configured extension permissions selectable.
   *
   * @return array<string, string>
   */
  public static function options(): array {
    $options = array_map(
      Value::str(...),
      Value::row(\CRM_Core_SelectValues::permissions(NULL, ['include_disabled' => TRUE])),
    );
    $rows = \Civi\Api4\KeyringProfile::get(FALSE)
      ->addSelect('permissions')
      ->addWhere('domain_id', '=', \CRM_Core_BAO_Domain::getDomainID())
      ->execute();
    foreach ($rows as $row) {
      foreach (Value::arrayField(Value::row($row), 'permissions') as $permission) {
        $key = Value::str($permission);
        $options[$key] ??= $key;
      }
    }
    unset($options[Permissions::ALWAYS_IN_SCOPE], $options[Permissions::NEVER_IN_SCOPE]);
    return $options;
  }

  /**
   * @return array<string, list<string>>
   *
   * @throws \Civi\Keyring\KeyringException
   */
  public static function parse(string $json): array {
    $json = trim($json);
    if ($json === '') {
      return [];
    }
    $decoded = json_decode($json, TRUE);
    if (!is_array($decoded)) {
      throw new KeyringException(self::SHAPE_ERROR);
    }
    $profiles = [];
    foreach ($decoded as $name => $permissions) {
      $profileName = self::name($name);
      $profiles[$profileName] = self::permissions($profileName, $permissions);
    }
    return $profiles;
  }

  private const SHAPE_ERROR = 'keyring: scope profiles must be a JSON object of name => list of permissions.';

  public const MAX_NAME_LENGTH = 64;

  /**
   * @param mixed $name
   */
  public static function name($name): string {
    if (!is_string($name) || trim($name) === '') {
      throw new KeyringException('Keyring: a permission profile needs a name.');
    }
    $name = trim($name);
    if (mb_strlen($name) > self::MAX_NAME_LENGTH) {
      throw new KeyringException(sprintf(
        'keyring: scope profile name "%s" is longer than %d characters.',
        mb_substr($name, 0, 20) . '…',
        self::MAX_NAME_LENGTH,
      ));
    }
    return $name;
  }

  /**
   * @return list<string>
   */
  public static function explicitPermissions(mixed $permissions): array {
    if (!is_array($permissions) || !array_is_list($permissions)) {
      throw new \CRM_Core_Exception('Keyring: permissions must be a list of permission names.');
    }
    return array_values(array_diff(
      self::permissions('permissions', $permissions),
      [
        Permissions::NEVER_IN_SCOPE,
        Permissions::ALWAYS_IN_SCOPE,
      ],
    ));
  }

  /**
   * @param mixed $permissions
   *
   * @return list<string>
   */
  public static function permissions(string $name, $permissions): array {
    if (!is_array($permissions)) {
      throw new KeyringException('Keyring: permissions must be a list of permission names.');
    }
    $clean = [];
    foreach ($permissions as $permission) {
      if (!is_string($permission) || trim($permission) === '') {
        throw new KeyringException(
          sprintf('keyring: scope profile "%s" must be a list of non-empty permission names.', $name),
        );
      }
      // A repeated permission is the same allowlist written twice.
      $clean[] = trim($permission);
    }
    return array_values(array_unique($clean));
  }

}
