<?php

declare(strict_types = 1);

namespace Civi\Keyring;

/**
 * Normalising and looking up permission allowlists.
 */
final class ScopeService {

  /**
   * The scope as it is stored and enforced.
   *
   * `authenticate with api key` is added because authx checks it before login,
   * `all CiviCRM permissions and ACLs` is removed because it would short-
   * circuit every later check and make the allowlist a no-op.
   *
   * @param list<string> $permissions
   *
   * @return list<string>
   */
  public static function normalize(array $permissions): array {
    $clean = [Permissions::ALWAYS_IN_SCOPE];
    foreach ($permissions as $permission) {
      $permission = trim($permission);
      if ($permission === '' || $permission === Permissions::NEVER_IN_SCOPE) {
        continue;
      }
      $clean[] = $permission;
    }
    $out = array_values(array_unique($clean));
    sort($out, SORT_STRING);
    return $out;
  }

  /**
   * Lookup table for the hot path.
   *
   * @param list<string> $permissions
   *
   * @return array<string, true>
   */
  public static function lookupTable(array $permissions): array {
    return array_fill_keys(self::normalize($permissions), TRUE);
  }

}
