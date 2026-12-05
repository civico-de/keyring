<?php

declare(strict_types = 1);

namespace Civi\Keyring;

use Civi\Api4\Contact;
use Civi\Api4\Domain;
use Civi\Api4\KeyringDenial;
use Civi\Api4\KeyringProfile;
use Civi\Api4\KeyringToken;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;
use PHPUnit\Framework\TestCase;

/**
 * @group headless
 */
final class ProfileDomainHeadlessTest extends TestCase implements HeadlessInterface, TransactionalInterface {

  private int $homeDomain;

  private int $otherDomain;

  private int $contactId;

  private int $profileId;

  public function setUpHeadless(): \Civi\Test\CiviEnvBuilder {
    return ck_headless()->apply();
  }

  protected function setUp(): void {
    parent::setUp();
    $this->homeDomain = \CRM_Core_BAO_Domain::getDomainID();
    $this->otherDomain = (int) Domain::create(FALSE)
      ->addValue('name', 'Second Keyring domain')
      ->addValue('version', \CRM_Utils_System::version())
      ->execute()
      ->single()['id'];
    $this->profileId = (int) KeyringProfile::create(FALSE)
      ->addValue('name', 'Domain profile')
      ->execute()
      ->single()['id'];
    $this->contactId = (int) Contact::create(FALSE)
      ->addValue('contact_type', 'Individual')
      ->addValue('last_name', 'Domain fixture')
      ->execute()
      ->single()['id'];
    \CRM_Core_Session::singleton()->set('userID', $this->contactId);
    \CRM_Core_Config::singleton()->userPermissionClass->permissions = [
      'access CiviCRM',
      'view all contacts',
      Permissions::ADMINISTER,
    ];
  }

  protected function tearDown(): void {
    \CRM_Core_Config::domainID($this->homeDomain);
    \CRM_Core_Config::singleton()->userPermissionClass->permissions = NULL;
    \CRM_Core_Session::singleton()->set('userID', NULL);
    parent::tearDown();
  }

  public function testNewDomainHasOneEmptyProfile(): void {
    $profiles = KeyringProfile::get(FALSE)
      ->addSelect('permissions')
      ->addWhere('domain_id', '=', $this->otherDomain)
      ->addWhere('name', '=', 'empty');
    self::assertSame([], $profiles->execute()->single()['permissions']);
    DomainProfiles::seed($this->otherDomain);
    self::assertSame([], $profiles->execute()->single()['permissions']);
  }

  public function testDomainScopesProfileAndTokenReadsAndAuthentication(): void {
    $token = KeyringToken::create(TRUE)
      ->setProfileId($this->profileId)
      ->setContactId($this->contactId)
      ->setLabel('Domain fixture')
      ->execute()
      ->single();
    DenialRecorder::record($token['id'], 'view all contacts', 'civicrm/contact/view');
    DenialRecorder::flush();
    self::assertNotNull(TokenService::lookup($token['token']));
    self::assertCount(1, KeyringDenial::get(TRUE)->addWhere('token_id', '=', $token['id'])->execute());
    self::assertCount(1, KeyringProfile::get(TRUE)->addWhere('id', '=', $this->profileId)->execute());
    self::assertCount(1, KeyringToken::get(TRUE)->addWhere('id', '=', $token['id'])->execute());

    \CRM_Core_Config::domainID($this->otherDomain);
    self::assertNull(TokenService::lookup($token['token']));
    self::assertCount(0, KeyringDenial::get(TRUE)->addWhere('token_id', '=', $token['id'])->execute());
    self::assertCount(0, KeyringProfile::get(TRUE)->addWhere('id', '=', $this->profileId)->execute());
    self::assertCount(0, KeyringToken::get(TRUE)->addWhere('id', '=', $token['id'])->execute());
    $this->expectException(\CRM_Core_Exception::class);
    KeyringProfile::getUsage(TRUE)->setProfileId($this->profileId)->execute();
  }

  public function testDirectPermissionsRemainInTheIssuingDomain(): void {
    $token = KeyringToken::create(TRUE)
      ->setPermissions([])
      ->setContactId($this->contactId)
      ->setLabel('Direct scope fixture')
      ->execute()
      ->single();
    self::assertSame([], TokenService::lookup($token['token'])['scope']);
    \CRM_Core_Config::domainID($this->otherDomain);
    self::assertNull(TokenService::lookup($token['token']));
    self::assertCount(0, KeyringToken::get(TRUE)->addWhere('id', '=', $token['id'])->execute());
    $this->expectException(\CRM_Core_Exception::class);
    KeyringToken::update(TRUE)->addWhere('id', '=', $token['id'])->addValue('permissions', [])->execute();
  }

  public function testDirectTokenDomainIsFixedAtIssue(): void {
    $token = KeyringToken::create(TRUE)
      ->setPermissions([])
      ->setContactId($this->contactId)
      ->setLabel('Direct scope fixture')
      ->execute()
      ->single();
    $this->expectException(\CRM_Core_Exception::class);
    KeyringToken::update(TRUE)->addWhere('id', '=', $token['id'])->addValue('domain_id', $this->otherDomain)->execute();
  }

  public function testPermissionPickerPreservesLocalUnregisteredPermissions(): void {
    KeyringProfile::update(FALSE)
      ->addWhere('id', '=', $this->profileId)
      ->addValue('permissions', ['retired fixture permission'])
      ->execute();

    $options = ScopeProfiles::options();
    self::assertArrayHasKey('access CiviCRM', $options);
    self::assertSame('retired fixture permission', $options['retired fixture permission']);
    self::assertArrayNotHasKey(Permissions::NEVER_IN_SCOPE, $options);
    self::assertArrayNotHasKey(Permissions::ALWAYS_IN_SCOPE, $options);

    \CRM_Core_Config::domainID($this->otherDomain);
    self::assertArrayNotHasKey('retired fixture permission', ScopeProfiles::options());
  }

  public function testCannotIssueUsingAnotherDomainsProfile(): void {
    \CRM_Core_Config::domainID($this->otherDomain);
    $this->expectException(\CRM_Core_Exception::class);
    KeyringToken::create(TRUE)
      ->setProfileId($this->profileId)
      ->setContactId($this->contactId)
      ->setLabel('Domain fixture')
      ->execute();
  }

  public function testCannotMoveExistingTokenIntoAnotherDomain(): void {
    $token = KeyringToken::create(TRUE)
      ->setProfileId($this->profileId)
      ->setContactId($this->contactId)
      ->setLabel('Domain fixture')
      ->execute()
      ->single();
    $foreign = KeyringProfile::create(FALSE)
      ->addValue('domain_id', $this->otherDomain)
      ->addValue('name', 'Domain profile')
      ->addValue('permissions', [])
      ->execute()
      ->single();
    $this->expectException(\CRM_Core_Exception::class);
    KeyringToken::update(TRUE)->addWhere('id', '=', $token['id'])->addValue('profile_id', $foreign['id'])->execute();
  }

}
