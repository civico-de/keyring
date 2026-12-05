<?php

declare(strict_types = 1);

namespace Civi\Keyring\Tests\Unit;

use Civi\Keyring\KeyringException;
use Civi\Keyring\ScopeProfiles;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Civi\Keyring\ScopeProfiles
 */
final class ScopeProfilesTest extends TestCase {

  public function testProfileNameIsTrimmed(): void {
    self::assertSame('lookup', ScopeProfiles::name(' lookup '));
  }

  public function testNameFitsTheColumn(): void {
    $name = str_repeat('n', ScopeProfiles::MAX_NAME_LENGTH);
    self::assertSame($name, ScopeProfiles::name($name));
    $this->expectException(KeyringException::class);
    ScopeProfiles::name($name . 'n');
  }

  public function testBlankNameIsRejected(): void {
    $this->expectException(KeyringException::class);
    ScopeProfiles::name('   ');
  }

  public function testPermissionsAreTrimmedAndDeduplicated(): void {
    self::assertSame(
      ['view all contacts'],
      ScopeProfiles::explicitPermissions([' view all contacts ', 'view all contacts']),
    );
  }

  public function testPermissionNamesMustBeStrings(): void {
    $this->expectException(KeyringException::class);
    ScopeProfiles::explicitPermissions([NULL]);
  }

  public function testPermissionNamesCannotBeBlank(): void {
    $this->expectException(KeyringException::class);
    ScopeProfiles::explicitPermissions(['  ']);
  }

}
