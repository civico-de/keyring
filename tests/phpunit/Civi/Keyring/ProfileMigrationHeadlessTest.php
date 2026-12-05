<?php

declare(strict_types = 1);

namespace Civi\Keyring;

use Civi\Api4\Domain;
use Civi\Api4\SavedSearch;
use Civi\Api4\SearchDisplay;
use Civi\Keyring\Upgrade\LegacyProfiles;
use Civi\Keyring\Upgrade\ProfileRows;
use Civi\Keyring\Upgrade\TokenSearch;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;
use PHPUnit\Framework\TestCase;

/**
 * @group headless
 */
final class ProfileMigrationHeadlessTest extends TestCase implements HeadlessInterface, TransactionalInterface {

  public function setUpHeadless(): \Civi\Test\CiviEnvBuilder {
    return ck_headless()->apply();
  }

  protected function setUp(): void {
    parent::setUp();
    // A connection-local legacy token table exercises the backfill without changing the installed schema.
    \CRM_Core_DAO::executeQuery(
      'CREATE TEMPORARY TABLE civicrm_keyring_token (
        id int unsigned PRIMARY KEY, scope text, scope_profile varchar(64),
        profile_id int unsigned NULL, domain_id int unsigned NULL, permissions text
      )',
    );
  }

  protected function tearDown(): void {
    \CRM_Core_DAO::executeQuery('DROP TEMPORARY TABLE IF EXISTS civicrm_keyring_token');
    \CRM_Utils_SQL_Delete::from('civicrm_setting')
      ->where('name = @name', ['name' => ScopeProfiles::SETTING])
      ->execute();
    \Civi::settings()->loadValues();
    parent::tearDown();
  }

  public function testNamedDriftedAndAnonymousScopesSurviveRetry(): void {
    $domain = (int) \CRM_Core_Config::domainID();
    \CRM_Utils_SQL_Insert::into('civicrm_setting')->row([
      'domain_id' => $domain,
      'is_domain' => TRUE,
      'name' => ScopeProfiles::SETTING,
      'value' => serialize('{"Sync":["access AJAX API"],"sync":["view all contacts"],"Legacy token #3":[]}'),
    ])->execute();
    \Civi::settings()->loadValues();
    self::legacyToken(1, 'Sync', '["authenticate with api key","access AJAX API"]');
    self::legacyToken(2, 'Sync', '["edit all contacts"]');
    self::legacyToken(3, NULL, '[]');
    self::legacyToken(4, 'sync', '["view all contacts"]');

    $domainMap = array_fill_keys([1, 2, 3, 4], $domain);
    LegacyProfiles::import($domainMap);
    $profiles = self::assignments();
    self::assertSame(['Sync', ['access AJAX API']], $profiles[1]);
    self::assertSame([NULL, ['edit all contacts']], $profiles[2]);
    self::assertSame([NULL, []], $profiles[3]);
    self::assertSame('sync (1)', $profiles[4][0]);
    self::assertSame(['view all contacts'], $profiles[4][1]);

    $count = \CRM_Core_DAO::singleValueQuery('SELECT COUNT(*) FROM civicrm_keyring_profile');
    LegacyProfiles::import($domainMap);
    self::assertSame($profiles, self::assignments());
    self::assertSame($count, \CRM_Core_DAO::singleValueQuery('SELECT COUNT(*) FROM civicrm_keyring_profile'));
  }

  public function testMultisiteRequiresExplicitLegacyOwnerDomain(): void {
    $other = (int) Domain::create(FALSE)
      ->addValue('name', 'Migration domain')
      ->addValue('version', \CRM_Utils_System::version())
      ->execute()
      ->single()['id'];
    self::assertNotNull(ProfileRows::find($other, 'empty'));
    self::legacyToken(7, 'empty', '[]');
    try {
      LegacyProfiles::import([]);
      self::fail('An unmapped multisite token must block the upgrade.');
    }
    catch (\CRM_Core_Exception $e) {
      self::assertStringContainsString('KEYRING_UPGRADE_TOKEN_DOMAINS', $e->getMessage());
    }
    LegacyProfiles::import([7 => $other]);
    $domain = \CRM_Core_DAO::singleValueQuery(
      'SELECT domain_id FROM civicrm_keyring_token WHERE id = 7',
    );
    self::assertSame($other, (int) $domain);
  }

  public function testProfileOnlyTokensInheritTheirProfilesDomain(): void {
    $domain = (int) \CRM_Core_BAO_Domain::getDomainID();
    $profile = ProfileRows::insert($domain, 'Upgrade fixture', ['view all contacts']);
    \CRM_Utils_SQL_Insert::into('civicrm_keyring_token')
      ->row(['id' => 1, 'profile_id' => $profile])
      ->execute();
    LegacyProfiles::assignProfileDomains();
    LegacyProfiles::assignProfileDomains();
    $assignedDomain = \CRM_Core_DAO::singleValueQuery('SELECT domain_id FROM civicrm_keyring_token WHERE id = 1');
    self::assertSame($domain, (int) $assignedDomain);
    self::assertSame(['Upgrade fixture', ['view all contacts']], self::assignments()[1]);
  }

  public function testMalformedLegacyScopeAborts(): void {
    self::legacyToken(1, NULL, '{"invalid":"shape"}');
    $this->expectException(\CRM_Core_Exception::class);
    LegacyProfiles::import([1 => (int) \CRM_Core_Config::domainID()]);
  }

  public function testCustomizedTokenSearchAndDisplayKeepLocalOptions(): void {
    $search = SavedSearch::get(FALSE)
      ->addSelect('api_params')
      ->addWhere('name', '=', 'KeyringTokens')
      ->execute()
      ->single();
    $params = $search['api_params'];
    $params['select'] = ['label', 'scope_profile', 'expires_at'];
    SavedSearch::update(FALSE)->addWhere('name', '=', 'KeyringTokens')->addValue('api_params', $params)->execute();
    $display = SearchDisplay::get(FALSE)
      ->addSelect('settings')
      ->addWhere('name', '=', 'KeyringTokens_Table')
      ->execute()
      ->single();
    $settings = $display['settings'];
    $settings['columns'] = [
      ['key' => 'scope_profile', 'type' => 'field', 'label' => 'My profile column'],
      ['key' => 'label', 'type' => 'field', 'label' => 'scope_profile'],
    ];
    $settings['limit'] = 17;
    SearchDisplay::update(FALSE)
      ->addWhere('name', '=', 'KeyringTokens_Table')
      ->addValue('settings', $settings)
      ->execute();

    TokenSearch::migrate();
    TokenSearch::migrate();
    $params['select'][1] = 'profile_id.name';
    $settings['columns'][0]['key'] = 'profile_id.name';
    self::assertSame(
      $params,
      SavedSearch::get(FALSE)
        ->addSelect('api_params')
        ->addWhere('name', '=', 'KeyringTokens')
        ->execute()
        ->single()['api_params'],
    );
    self::assertSame(
      $settings,
      SearchDisplay::get(FALSE)
        ->addSelect('settings')
        ->addWhere('name', '=', 'KeyringTokens_Table')
        ->execute()
        ->single()['settings'],
    );
  }

  private static function legacyToken(int $id, ?string $name, string $scope): void {
    \CRM_Utils_SQL_Insert::into('civicrm_keyring_token')->row([
      'id' => $id,
      'scope_profile' => $name,
      'scope' => $scope,
    ])->execute();
  }

  /**
   * @return array<int, array{?string, list<string>}>
   */
  private static function assignments(): array {
    $assignments = [];
    $rows = \CRM_Utils_SQL_Select::from('civicrm_keyring_token t')
      ->select('t.id, p.name, p.permissions AS shared, t.permissions AS direct, t.profile_id')
      ->join('p', 'LEFT JOIN civicrm_keyring_profile p ON p.id = t.profile_id')
      ->execute();
    while ($rows->fetch()) {
      $row = $rows->toArray();
      $direct = Value::strOrNull($row['direct']);
      $name = Value::strOrNull($row['name']);
      self::assertNotSame($name === NULL, $direct === NULL);
      $assignments[(int) $row['id']] = [$name, ProfileRows::decode($direct ?? $row['shared'])];
    }
    return $assignments;
  }

}
