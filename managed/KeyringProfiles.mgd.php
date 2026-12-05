<?php

declare(strict_types = 1);

use CRM_Keyring_ExtensionUtil as E;

return [
  [
    'name' => 'SavedSearch_KeyringProfiles',
    'entity' => 'SavedSearch',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'KeyringProfiles',
        'label' => E::ts('Permission profiles'),
        'api_entity' => 'KeyringProfile',
        'api_params' => [
          'version' => 4,
          'select' => ['id', 'name', 'permissions:label'],
          'orderBy' => ['name' => 'ASC'],
        ],
      ],
      'match' => ['name'],
    ],
  ],
  [
    'name' => 'SearchDisplay_KeyringProfiles_Table',
    'entity' => 'SearchDisplay',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'KeyringProfiles_Table',
        'label' => E::ts('Permission profiles'),
        'saved_search_id.name' => 'KeyringProfiles',
        'type' => 'table',
        'acl_bypass' => FALSE,
        'settings' => [
          'actions' => FALSE,
          'limit' => 50,
          'pager' => ['show_count' => TRUE],
          'sort' => [['name', 'ASC']],
          'toolbar' => [
            [
              'path' => 'civicrm/admin/keyring/profile',
              'text' => E::ts('Add profile'),
              'style' => 'primary',
              'icon' => 'fa-plus',
            ],
          ],
          'columns' => [
            ['type' => 'field', 'key' => 'name', 'label' => E::ts('Name'), 'sortable' => TRUE],
            ['type' => 'field', 'key' => 'permissions:label', 'label' => E::ts('Permissions')],
            [
              'type' => 'buttons',
              'label' => E::ts('Actions'),
              'links' => [
                [
                  'path' => 'civicrm/admin/keyring/profile#?KeyringProfile1=[id]',
                  'icon' => 'fa-pencil',
                  'text' => E::ts('Edit'),
                  'style' => 'default',
                ],
                [
                  'task' => 'delete',
                  'entity' => 'KeyringProfile',
                  'icon' => 'fa-trash',
                  'text' => E::ts('Delete'),
                  'style' => 'danger',
                ],
              ],
            ],
          ],
        ],
      ],
      'match' => ['name', 'saved_search_id'],
    ],
  ],
];
