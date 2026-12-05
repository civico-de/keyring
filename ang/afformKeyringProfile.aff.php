<?php

declare(strict_types = 1);

use CRM_Keyring_ExtensionUtil as E;

return [
  'type' => 'form',
  'title' => E::ts('Permission profile'),
  'icon' => 'fa-key',
  'server_route' => 'civicrm/admin/keyring/profile',
  'permission' => ['administer keyring tokens'],
  'redirect' => 'civicrm/admin/keyring/profiles',
];
