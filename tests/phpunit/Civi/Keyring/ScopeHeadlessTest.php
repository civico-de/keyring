<?php

declare(strict_types = 1);

namespace Civi\Keyring;

use Civi\Api4\ACL;
use Civi\Api4\Contact;
use Civi\Api4\Group;
use Civi\Api4\GroupContact;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;
use PHPUnit\Framework\TestCase;

/**
 * What a token-authenticated request may do: its scope, and only what the contact holds.
 *
 * @group headless
 */
final class ScopeHeadlessTest extends TestCase implements HeadlessInterface, TransactionalInterface {

  public function setUpHeadless(): \Civi\Test\CiviEnvBuilder {
    return ck_headless()->apply();
  }

  protected function tearDown(): void {
    TokenContext::reset();
    \CRM_Core_Config::singleton()->userPermissionClass->permissions = NULL;
    parent::tearDown();
  }

  public function testAPermissionTheContactHoldsAndTheScopeNamesIsGranted(): void {
    $this->holdWithScope(['edit all contacts'], ['edit all contacts']);
    self::assertTrue(\CRM_Core_Permission::check('edit all contacts'));
  }

  public function testTheScopeNeverGrantsWhatTheContactLacks(): void {
    $this->holdWithScope(['access CiviCRM'], ['access CiviCRM', 'edit all contacts']);
    self::assertFalse(\CRM_Core_Permission::check('edit all contacts'));
  }

  public function testASuperuserTokenCarriesItsScope(): void {
    $this->holdWithScope(['all CiviCRM permissions and ACLs'], ['access CiviCRM', 'view all contacts']);
    self::assertTrue(\CRM_Core_Permission::check('access CiviCRM'));
    self::assertTrue(\CRM_Core_Permission::check('view all contacts'));
    // The guard permission authx asks before login is always in scope.
    self::assertTrue(\CRM_Core_Permission::check(Permissions::ALWAYS_IN_SCOPE));
  }

  public function testASuperuserTokenStillStopsAtItsScope(): void {
    $this->holdWithScope(['all CiviCRM permissions and ACLs'], ['access CiviCRM']);
    self::assertFalse(\CRM_Core_Permission::check('edit all contacts'));
    self::assertFalse(\CRM_Core_Permission::check('all CiviCRM permissions and ACLs'));
  }

  public function testAPermissionHeldThroughAMetaPermissionIsGrantedButNotTheMetaPermission(): void {
    // Core: `edit all contacts` implies `view all contacts`.
    $this->holdWithScope(['edit all contacts'], ['view all contacts']);
    self::assertTrue(\CRM_Core_Permission::check('view all contacts'));
    self::assertFalse(\CRM_Core_Permission::check('edit all contacts'));
  }

  public function testContactGroupAclStillLimitsTokenReads(): void {
    $makeContact = static fn (string $label): int => (int) Contact::create(FALSE)
      ->addValue('contact_type', 'Individual')
      ->addValue('last_name', $label)
      ->execute()
      ->single()['id'];
    $owner = $makeContact('Token owner');
    $inside = $makeContact('Inside ACL group');
    $outside = $makeContact('Outside ACL group');
    $group = Group::create(FALSE)->addValue('title', 'Keyring ACL group')->execute()->single()['id'];
    GroupContact::create(FALSE)->addValue('group_id', $group)->addValue('contact_id', $inside)->execute();
    ACL::create(FALSE)
      ->setValues([
        'name' => 'View Keyring ACL group',
        'operation' => 'View',
        'entity_table' => 'civicrm_acl_role',
        'entity_id' => 0,
        'object_table' => 'civicrm_group',
        'object_id' => $group,
      ])
      ->execute();
    $session = \CRM_Core_Session::singleton();
    $previous = $session->get('userID');
    $session->set('userID', $owner);
    try {
      $held = ['access CiviCRM'];
      \CRM_Core_Config::singleton()->userPermissionClass->permissions = $held;
      $visible = static fn (): array => array_map(
        'intval',
        Contact::get(TRUE)
          ->addSelect('id')
          ->addWhere('id', 'IN', [$inside, $outside])
          ->execute()
          ->column('id'),
      );
      self::assertSame([$inside], $visible());
      foreach ([TokenContext::MODE_ENFORCE, TokenContext::MODE_REPORT] as $mode) {
        $this->holdWithScope($held, ['access CiviCRM', 'view all contacts'], $mode);
        self::assertFalse(\CRM_Core_Permission::check('view all contacts'));
        self::assertSame([$inside], $visible());
      }
    }
    finally {
      $session->set('userID', $previous);
      DenialRecorder::reset();
    }
  }

  public function testReportModeNarrowsNothing(): void {
    $this->holdWithScope(['all CiviCRM permissions and ACLs'], ['access CiviCRM'], TokenContext::MODE_REPORT);
    self::assertTrue(\CRM_Core_Permission::check('edit all contacts'));
  }

  /**
   * @param list<string> $held
   * @param list<string> $scope
   */
  private function holdWithScope(array $held, array $scope, string $mode = TokenContext::MODE_ENFORCE): void {
    \CRM_Core_Config::singleton()->userPermissionClass->permissions = $held;
    TokenContext::activate(1, ScopeService::lookupTable($scope), $mode);
  }

}
