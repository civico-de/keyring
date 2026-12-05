<?php

declare(strict_types = 1);

use Civi\Api4\Domain;
use Civi\Keyring\DomainProfiles;
use Civi\Keyring\Value;
use CRM_Keyring_ExtensionUtil as E;

final class CRM_Keyring_Upgrader extends CRM_Extension_Upgrader_Base {

  public function install(): void {
    $this->syncLogging('civicrm_keyring_profile');
    foreach (Domain::get(FALSE)->addSelect('id')->execute()->column('id') as $id) {
      DomainProfiles::seed(Value::int($id));
    }
  }

  public function upgrade_1002(): bool {
    $schema = E::schema();
    if (!$schema->schemaFieldExists('KeyringToken', 'permissions')) {
      throw new CRM_Core_Exception('Keyring requires a fresh installation for the permission profile schema.');
    }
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

  private function syncLogging(string $table): void {
    if (Civi::settings()->get('logging')) {
      (new CRM_Logging_Schema())->fixSchemaDifferencesFor($table, [], TRUE);
      /** @var \Civi\Core\SqlTriggers $triggers */
      $triggers = Civi::service('sql_triggers');
      $triggers->rebuild($table, TRUE);
    }
  }

}
