<?php

declare(strict_types = 1);

return [
  'name' => 'KeyringProfile',
  'table' => 'civicrm_keyring_profile',
  'class' => 'CRM_Keyring_DAO_KeyringProfile',
  'getInfo' => fn () => [
    'title' => 'Keyring permission profile',
    'title_plural' => 'Keyring permission profiles',
    'description' => 'Named lists of CiviCRM permissions shared by API tokens.',
    'label_field' => 'name',
    'log' => FALSE,
  ],
  'getFields' => fn () => [
    'id' => [
      'title' => 'ID',
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'domain_id' => [
      'title' => 'Domain',
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'required' => TRUE,
      'default_callback' => ['CRM_Core_BAO_Domain', 'getDomainID'],
      'entity_reference' => [
        'entity' => 'Domain',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
    'name' => [
      'title' => 'Name',
      'sql_type' => 'varchar(64)',
      'input_attrs' => ['maxlength' => 64],
      'input_type' => 'Text',
      'required' => TRUE,
    ],
    'permissions' => [
      'title' => 'Permissions',
      'sql_type' => 'text',
      'input_type' => 'Select',
      'required' => TRUE,
      'serialize' => CRM_Core_DAO::SERIALIZE_JSON,
      'pseudoconstant' => [
        'callback' => ['Civi\Keyring\ScopeProfiles', 'options'],
      ],
    ],
  ],
  'getIndices' => fn () => [
    'UI_domain_name' => [
      'fields' => ['domain_id' => TRUE, 'name' => TRUE],
      'unique' => TRUE,
    ],
  ],
  'getPaths' => fn () => [],
];
