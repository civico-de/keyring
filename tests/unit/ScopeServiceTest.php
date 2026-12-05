<?php

declare(strict_types = 1);

namespace Civi\Keyring\Tests\Unit;

use Civi\Keyring\Permissions;
use Civi\Keyring\ScopeService;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Civi\Keyring\ScopeService
 */
final class ScopeServiceTest extends TestCase {

  public function testGuardPermissionIsAlwaysAdded(): void {
    self::assertContains(Permissions::ALWAYS_IN_SCOPE, ScopeService::normalize([]));
    self::assertContains(Permissions::ALWAYS_IN_SCOPE, ScopeService::normalize(['access CiviCRM']));
  }

  public function testWildcardPermissionIsStripped(): void {
    $scope = ScopeService::normalize(['access CiviCRM', Permissions::NEVER_IN_SCOPE]);
    self::assertNotContains(Permissions::NEVER_IN_SCOPE, $scope);
    self::assertContains('access CiviCRM', $scope);
  }

  public function testScopeIsDeduplicatedTrimmedAndSorted(): void {
    $scope = ScopeService::normalize(['  b perm ', 'a perm', 'b perm', '', '   ']);
    self::assertSame(['a perm', Permissions::ALWAYS_IN_SCOPE, 'b perm'], $scope);
  }

  public function testNumericPermissionNamesRemainStrings(): void {
    self::assertSame(['42', Permissions::ALWAYS_IN_SCOPE], ScopeService::normalize(['42', ' 42 ']));
  }

  public function testLookupTableIsKeyedByPermission(): void {
    $table = ScopeService::lookupTable(['access CiviCRM']);
    self::assertTrue($table['access CiviCRM']);
    self::assertTrue($table[Permissions::ALWAYS_IN_SCOPE]);
    self::assertArrayNotHasKey('view all contacts', $table);
  }

}
