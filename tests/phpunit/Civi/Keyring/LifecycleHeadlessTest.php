<?php

declare(strict_types = 1);

namespace Civi\Keyring;

use Civi\Api4\Afform;
use Civi\Api4\Navigation;
use Civi\Api4\SavedSearch;
use Civi\Api4\SearchDisplay;
use Civi\Test\HeadlessInterface;
use PHPUnit\Framework\TestCase;

/**
 * Install, disable, enable, uninstall, reinstall — and what the extension is
 * expected to have contributed while installed.
 *
 * Deliberately NOT transactional: the extension manager runs DDL.
 *
 * @group headless
 */
final class LifecycleHeadlessTest extends TestCase implements HeadlessInterface {

  public function setUpHeadless(): \Civi\Test\CiviEnvBuilder {
    return ck_headless()->apply();
  }

  public function testTablesAndConfigurationExistAfterInstall(): void {
    self::assertTrue(\CRM_Core_DAO::checkTableExists('civicrm_keyring_token'));
    self::assertTrue(\CRM_Core_DAO::checkTableExists('civicrm_keyring_denial'));

    self::assertTrue(\CRM_Core_DAO::checkTableExists('civicrm_keyring_profile'));
    self::assertSame(
      1,
      \Civi\Api4\KeyringProfile::get(FALSE)
        ->addWhere('domain_id', '=', 'current_domain')
        ->addWhere('name', '=', 'empty')
        ->execute()
        ->count(),
    );

    $permissions = \CRM_Core_Permission::basicPermissions(TRUE);
    self::assertArrayHasKey(Permissions::MANAGE_OWN, $permissions);
    self::assertArrayHasKey(Permissions::ADMINISTER, $permissions);
  }

  public function testManagedConfigurationIsReconciled(): void {
    self::assertSame(1, SavedSearch::get(FALSE)->addWhere('name', '=', 'KeyringTokens')->execute()->count());
    self::assertSame(1, SavedSearch::get(FALSE)->addWhere('name', '=', 'KeyringDenials')->execute()->count());
    self::assertSame(
      1,
      SearchDisplay::get(FALSE)->addWhere('name', '=', 'KeyringTokens_Table')->execute()->count(),
    );
    self::assertSame(
      1,
      Navigation::get(FALSE)->addWhere('name', '=', 'keyring_admin')->execute()->count(),
    );
  }

  public function testAccountTokenPages(): void {
    $pages = Afform::get(FALSE)
      ->addSelect('name', 'server_route', 'permission', 'placement')
      ->addWhere('name', 'IN', ['afkeyringMyTokens', 'afkeyringUserTokens', 'afkeyringContactTokens'])
      ->execute()
      ->indexBy('name');
    self::assertCount(3, $pages);
    self::assertSame(CIVICRM_UF !== 'Standalone', (bool) \Civi::settings()->get(ContactTab::SETTING));
    self::assertContains('contact_summary_tab', $pages['afkeyringContactTokens']['placement']);
    self::assertSame('civicrm/my-account/api-tokens', $pages['afkeyringMyTokens']['server_route']);
    self::assertContains(Permissions::MANAGE_OWN, $pages['afkeyringMyTokens']['permission']);
    self::assertSame('civicrm/admin/keyring/user-tokens', $pages['afkeyringUserTokens']['server_route']);
    self::assertSame([Permissions::ADMINISTER], $pages['afkeyringUserTokens']['permission']);
    self::assertNotContains('contact_summary_tab', (array) $pages['afkeyringMyTokens']['placement']);
  }

  public function testDisableEnableUninstallReinstall(): void {
    $manager = \CRM_Extension_System::singleton()->getManager();

    $manager->disable(['keyring']);
    self::assertSame($manager::STATUS_DISABLED, $manager->getStatus('keyring'));

    $manager->enable(['keyring']);
    self::assertSame($manager::STATUS_INSTALLED, $manager->getStatus('keyring'));
    self::assertTrue(\CRM_Core_DAO::checkTableExists('civicrm_keyring_token'));

    $manager->disable(['keyring']);
    $manager->uninstall(['keyring']);
    self::assertSame($manager::STATUS_UNINSTALLED, $manager->getStatus('keyring'));
    self::assertFalse(\CRM_Core_DAO::checkTableExists('civicrm_keyring_token'));
    self::assertFalse(\CRM_Core_DAO::checkTableExists('civicrm_keyring_denial'));

    $manager->install(['keyring']);
    self::assertSame($manager::STATUS_INSTALLED, $manager->getStatus('keyring'));
    self::assertTrue(\CRM_Core_DAO::checkTableExists('civicrm_keyring_token'));
    self::assertTrue(\CRM_Core_DAO::checkTableExists('civicrm_keyring_denial'));
  }

}
