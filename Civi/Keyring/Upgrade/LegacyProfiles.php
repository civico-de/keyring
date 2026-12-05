<?php

declare(strict_types = 1);

namespace Civi\Keyring\Upgrade;

use Civi\Api4\Domain;
use Civi\Keyring\ScopeProfiles;
use Civi\Keyring\Value;

/**
 * Imports the domain settings and the effective permission list of each legacy token.
 */
final class LegacyProfiles {

  public static function assignProfileDomains(): void {
    // Profile-only installations already have an authoritative domain for each token.
    \CRM_Core_DAO::executeQuery(
      'UPDATE civicrm_keyring_token t JOIN civicrm_keyring_profile p ON p.id = t.profile_id
       SET t.domain_id = p.domain_id WHERE t.domain_id IS NULL',
    );
  }

  /**
   * @param array<array-key, mixed> $domainMap Token ID to domain ID for multisite installations.
   */
  public static function import(array $domainMap): void {
    $domains = [];
    foreach (Domain::get(FALSE)->addSelect('id')->execute()->column('id') as $id) {
      $id = Value::int($id);
      $domains[$id] = new DomainImport($id);
      // SettingsBag also resolves civicrm.settings.php overrides for this domain.
      $raw = \Civi::settings($id)->get(ScopeProfiles::SETTING);
      $domains[$id]->configure(ScopeProfiles::parse(Value::str($raw ?? '{"empty":[]}')));
    }
    $rows = \CRM_Utils_SQL_Select::from('civicrm_keyring_token')
      ->select('id, scope, scope_profile')
      ->orderBy('id')
      ->execute();
    while ($rows->fetch()) {
      $token = Value::row($rows->toArray());
      $id = Value::int($token['id']);
      $domain = self::tokenDomain($id, $domains, $domainMap);
      $scope = ProfileRows::decode(Value::strOrNull($token['scope'] ?? NULL));
      $profile = $domains[$domain]->matchingProfile(Value::strOrNull($token['scope_profile'] ?? NULL), $scope);
      // The released token schema contains the authoritative snapshot until this transaction commits.
      if ($profile === NULL) {
        \CRM_Core_DAO::executeQuery(
          'UPDATE civicrm_keyring_token SET domain_id = %1, profile_id = NULL, permissions = %2 WHERE id = %3',
          [1 => [$domain, 'Integer'], 2 => [json_encode($scope, JSON_THROW_ON_ERROR), 'String'], 3 => [$id, 'Integer']],
        );
        continue;
      }
      \CRM_Core_DAO::executeQuery(
        'UPDATE civicrm_keyring_token SET domain_id = %1, profile_id = %2, permissions = NULL WHERE id = %3',
        [1 => [$domain, 'Integer'], 2 => [$profile, 'Integer'], 3 => [$id, 'Integer']],
      );
    }
  }

  /**
   * @param array<int, DomainImport> $domains
   * @param array<array-key, mixed> $map
   */
  private static function tokenDomain(int $id, array $domains, array $map): int {
    if (count($domains) === 1) {
      return array_key_first($domains);
    }
    $domain = $map[$id] ?? NULL;
    if (!is_int($domain) || !isset($domains[$domain])) {
      throw new \CRM_Core_Exception(
        "Keyring token #{$id} has no domain. Set KEYRING_UPGRADE_TOKEN_DOMAINS in civicrm.settings.php with a token-ID to domain-ID map and retry.",
      );
    }
    return $domain;
  }

}
