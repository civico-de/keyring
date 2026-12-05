<?php

declare(strict_types = 1);

namespace Civi\Keyring\Upgrade;

use Civi\Api4\Managed;
use Civi\Api4\SavedSearch;
use Civi\Api4\SearchDisplay;
use Civi\Keyring\Value;

/**
 * Repair the profile columns in locally edited copies of the packaged token list.
 */
final class TokenSearch {

  public static function migrate(): void {
    $items = Managed::get(FALSE)
      ->addSelect('entity_id', 'name')
      ->addWhere('module', '=', 'keyring')
      ->addWhere('name', 'IN', ['SavedSearch_KeyringTokens', 'SearchDisplay_KeyringTokens_Table'])
      ->addWhere('entity_modified_date', 'IS NOT NULL')
      ->execute();
    foreach ($items as $item) {
      $row = Value::row($item);
      $id = Value::int($row['entity_id']);
      if ($row['name'] === 'SavedSearch_KeyringTokens') {
        self::migrateSearch($id);
        continue;
      }
      self::migrateDisplay($id);
    }
  }

  private static function migrateSearch(int $id): void {
    $search = SavedSearch::get(FALSE)->addSelect('api_params')->addWhere('id', '=', $id)->execute()->first();
    $params = Value::arrayField(Value::row($search), 'api_params');
    $select = Value::arrayField($params, 'select');
    $matched = array_keys($select, 'scope_profile', TRUE);
    if ($matched) {
      $params['select'] = array_replace($select, array_fill_keys($matched, 'profile_id.name'));
      SavedSearch::update(FALSE)->addWhere('id', '=', $id)->addValue('api_params', $params)->execute();
    }
  }

  private static function migrateDisplay(int $id): void {
    $display = SearchDisplay::get(FALSE)->addSelect('settings')->addWhere('id', '=', $id)->execute()->first();
    $settings = Value::arrayField(Value::row($display), 'settings');
    $original = Value::arrayField($settings, 'columns');
    $columns = $original;
    foreach ($columns as $index => $column) {
      if (!is_array($column) || ($column['key'] ?? NULL) !== 'scope_profile') {
        continue;
      }
      $column['key'] = 'profile_id.name';
      $columns[$index] = $column;
    }
    if ($columns !== $original) {
      $settings['columns'] = $columns;
      SearchDisplay::update(FALSE)->addWhere('id', '=', $id)->addValue('settings', $settings)->execute();
    }
  }

}
