<?php

declare(strict_types = 1);

namespace Civi\Keyring\Upgrade;

use Civi\Keyring\Value;

/**
 * Map the legacy profile names inside one domain to their permanent IDs.
 */
final class DomainImport {

  /** @var array<string, array{id: int, permissions: list<string>}> */
  private array $configured = [];

  public function __construct(
    private int $domain,
  ) {}

  /**
   * @param array<string, list<string>> $profiles
   */
  public function configure(array $profiles): void {
    foreach ($profiles as $name => $permissions) {
      $permissions = ProfileRows::explicit($permissions);
      $this->configured[$name] = [
        'id' => $this->configuredId($name, $permissions),
        'permissions' => $permissions,
      ];
    }
  }

  /**
   * Preserve case-sensitive legacy names even on case-insensitive database collations.
   *
   * @param list<string> $permissions
   */
  private function configuredId(string $name, array $permissions): int {
    $usedIds = array_column($this->configured, 'id');
    $candidate = $name;
    for ($i = 1; $row = ProfileRows::find($this->domain, $candidate); $i++) {
      $id = Value::int($row['id']);
      if (
        $row['name'] === $candidate
        && !in_array($id, $usedIds, TRUE)
        && ProfileRows::decode(Value::strOrNull($row['permissions'])) === $permissions
      ) {
        return $id;
      }
      $suffix = ' (' . $i . ')';
      $candidate = mb_substr($name, 0, 64 - strlen($suffix)) . $suffix;
    }
    return ProfileRows::insert($this->domain, $candidate, $permissions);
  }

  /**
   * @param list<string> $permissions
   */
  public function matchingProfile(?string $name, array $permissions): ?int {
    $profile = $this->configured[$name ?? ''] ?? NULL;
    return $profile !== NULL && $permissions === $profile['permissions'] ? $profile['id'] : NULL;
  }

}
