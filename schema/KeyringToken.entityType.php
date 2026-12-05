<?php

declare(strict_types = 1);

$scopeFields = static fn () => [
  'profile_id' => [
    'title' => 'Permission profile',
    'sql_type' => 'int unsigned',
    'input_type' => 'EntityRef',
    'entity_reference' => [
      'entity' => 'KeyringProfile',
      'key' => 'id',
      'on_delete' => 'RESTRICT',
    ],
  ],
  'permissions' => [
    'title' => 'Permissions',
    'sql_type' => 'text',
    'input_type' => 'Select',
    'serialize' => CRM_Core_DAO::SERIALIZE_JSON,
    'pseudoconstant' => [
      'callback' => ['Civi\Keyring\ScopeProfiles', 'options'],
    ],
  ],
];

/**
 * A scoped, revocable API token belonging to one contact. The plaintext is
 * never stored; only its unsalted SHA-256 digest and a display prefix.
 */
return [
  'name' => 'KeyringToken',
  'table' => 'civicrm_keyring_token',
  'class' => 'CRM_Keyring_DAO_KeyringToken',
  'getInfo' => fn () => [
    'title' => 'Keyring Token',
    'title_plural' => 'Keyring Tokens',
    'description' => 'Scoped, revocable API tokens acting as a contact.',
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
      'readonly' => TRUE,
      'default_callback' => ['CRM_Core_BAO_Domain', 'getDomainID'],
      'entity_reference' => [
        'entity' => 'Domain',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
    'contact_id' => [
      'title' => 'Contact',
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'required' => TRUE,
      'description' => 'The person the token acts as.',
      'entity_reference' => [
        'entity' => 'Contact',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
    'label' => [
      'title' => 'Label',
      'sql_type' => 'varchar(128)',
      'input_type' => 'Text',
      'required' => TRUE,
      'description' => 'What this token is for, e.g. the device it lives on.',
    ],
    'token_hash' => [
      'title' => 'Token hash',
      'sql_type' => 'char(64)',
      'input_type' => 'Text',
      'required' => TRUE,
      'description' => 'Unsalted SHA-256 of the plaintext token.',
      // The digest is the credential's only stored form; nothing outside the
      // authentication path may read it back.
      'permission' => ['*always deny*'],
    ],
    'token_prefix' => [
      'title' => 'Prefix',
      'sql_type' => 'varchar(16)',
      'input_type' => 'Text',
      'required' => TRUE,
      'readonly' => TRUE,
      'description' => 'First characters of the token, for display and audit.',
    ],
    ...$scopeFields(),
    'mode' => [
      'title' => 'Mode',
      'sql_type' => 'varchar(16)',
      'input_type' => 'Select',
      'required' => TRUE,
      'default' => 'enforce',
      'pseudoconstant' => [
        'callback' => ['CRM_Keyring_DAO_KeyringToken', 'getModes'],
      ],
    ],
    'expires_at' => [
      'title' => 'Expires',
      'sql_type' => 'datetime',
      'input_type' => 'Date',
      'description' => 'Effective expiry in site time. A manual date ends at 23:59:59. An earlier diagnostic deadline takes precedence.',
    ],
    'report_deadline' => [
      'title' => 'Diagnostic deadline',
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'readonly' => TRUE,
      'description' => 'Unix time at which this diagnostic credential expires.',
    ],
    'last_used_at' => [
      'title' => 'Last used',
      'sql_type' => 'datetime',
      'input_type' => 'Date',
      'readonly' => TRUE,
      'description' => 'Updated at most once per hour.',
    ],
    'revoked_at' => [
      'title' => 'Revoked',
      'sql_type' => 'datetime',
      'input_type' => 'Date',
      'readonly' => TRUE,
    ],
    'created_id' => [
      'title' => 'Issued by',
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'readonly' => TRUE,
      'entity_reference' => [
        'entity' => 'Contact',
        'key' => 'id',
        'on_delete' => 'SET NULL',
      ],
    ],
    'created_date' => [
      'title' => 'Created',
      'sql_type' => 'timestamp',
      'input_type' => 'Date',
      'required' => TRUE,
      'readonly' => TRUE,
      'default' => 'CURRENT_TIMESTAMP',
    ],
  ],
  'getIndices' => fn () => [
    'UI_token_hash' => [
      'fields' => ['token_hash' => TRUE],
      'unique' => TRUE,
    ],
    'index_contact' => [
      'fields' => ['contact_id' => TRUE],
    ],
  ],
  'getPaths' => fn () => [],
];
