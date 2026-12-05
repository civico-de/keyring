<?php

declare(strict_types = 1);

use CRM_Keyring_ExtensionUtil as E;

/**
 * Site-wide settings. Everything per-token lives on the KeyringToken row.
 */
return [
  'keyring_show_contact_tab' => [
    'name' => 'keyring_show_contact_tab',
    'settings_pages' => ['keyring' => ['weight' => 20]],
    'type' => 'Boolean',
    'default' => !defined('CIVICRM_UF') || CIVICRM_UF !== 'Standalone',
    'html_type' => 'checkbox',
    'title' => E::ts('Show API tokens on contact records'),
    'description' => E::ts('Show the API tokens tab on individual contacts to users who can manage their tokens.'),
    'is_domain' => 1,
    'is_contact' => 0,
  ],
];
