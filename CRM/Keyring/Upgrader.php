<?php

declare(strict_types = 1);

use Civi\Api4\Domain;
use Civi\Keyring\ScopeProfiles;
use Civi\Keyring\Upgrade\LegacyProfiles;
use Civi\Keyring\Upgrade\ProfileRows;
use Civi\Keyring\Upgrade\TokenSearch;
use Civi\Keyring\Value;
use CRM_Keyring_ExtensionUtil as E;

final class CRM_Keyring_Upgrader extends CRM_Extension_Upgrader_Base {

  public function install(): void {
    $this->syncLogging('civicrm_keyring_profile');
    foreach (Domain::get(FALSE)->addSelect('id')->execute()->column('id') as $id) {
      ProfileRows::seed(Value::int($id));
    }
  }

  public function upgrade_1000(): bool {
    return E::schema()->createEntityTable('upgrade/schema/1000-KeyringProfile.entityType.php');
  }

  public function upgrade_1001(): bool {
    $schema = E::schema();
    $field = [
      'sql_type' => 'int unsigned',
      'entity_reference' => ['entity' => 'KeyringProfile', 'key' => 'id', 'on_delete' => 'RESTRICT'],
    ];
    $schema->alterSchemaField('KeyringToken', 'profile_id', $field);
    $domain = [
      'sql_type' => 'int unsigned',
      'entity_reference' => ['entity' => 'Domain', 'key' => 'id', 'on_delete' => 'CASCADE'],
    ];
    if (!$schema->schemaFieldExists('KeyringToken', 'domain_id')) {
      $schema->alterSchemaField('KeyringToken', 'domain_id', $domain);
    }
    if (!$schema->schemaFieldExists('KeyringToken', 'permissions')) {
      $schema->alterSchemaField('KeyringToken', 'permissions', ['sql_type' => 'text']);
    }
    $this->syncLogging('civicrm_keyring_profile');
    $this->syncLogging('civicrm_keyring_token');
    $this->backfillTokens();
    $schema->alterSchemaField('KeyringToken', 'domain_id', $domain + ['required' => TRUE]);
    $schema->dropSchemaField('KeyringToken', 'scope');
    $schema->dropSchemaField('KeyringToken', 'scope_profile');
    $this->syncLogging('civicrm_keyring_token');
    TokenSearch::migrate();
    CRM_Utils_SQL_Delete::from('civicrm_setting')->where('name = @name', ['name' => ScopeProfiles::SETTING])->execute();
    return TRUE;
  }

  public function upgrade_1002(): bool {
    $schema = E::schema();
    if (!$schema->schemaFieldExists('KeyringToken', 'report_deadline')) {
      $schema->alterSchemaField('KeyringToken', 'report_deadline', ['sql_type' => 'int unsigned']);
    }
    $schema->alterSchemaField('KeyringToken', 'mode', [
      'sql_type' => 'varchar(16)',
      'required' => TRUE,
      'default' => 'enforce',
    ]);
    $this->syncLogging('civicrm_keyring_token');
    return TRUE;
  }

  private function backfillTokens(): void {
    if (!E::schema()->schemaFieldExists('KeyringToken', 'scope')) {
      LegacyProfiles::assignProfileDomains();
      return;
    }
    $mapping = defined('KEYRING_UPGRADE_TOKEN_DOMAINS') ? constant('KEYRING_UPGRADE_TOKEN_DOMAINS') : [];
    CRM_Core_Transaction::create()->run(static function () use ($mapping): void {
      LegacyProfiles::import(Value::arr($mapping));
    });
  }

  private function syncLogging(string $table): void {
    if (Civi::settings()->get('logging')) {
      (new CRM_Logging_Schema())->fixSchemaDifferencesFor($table, [], TRUE);
      /** @var \Civi\Core\SqlTriggers $triggers */
      $triggers = Civi::service('sql_triggers');
      $triggers->rebuild($table, TRUE);
    }
  }

}
