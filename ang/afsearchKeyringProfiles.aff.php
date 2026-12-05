<?php

declare(strict_types = 1);

use CRM_Keyring_ExtensionUtil as E;

return [
  'type' => 'search',
  'title' => E::ts('Permission profiles'),
  'icon' => 'fa-key',
  'server_route' => 'civicrm/admin/keyring/profiles',
  'permission' => ['administer keyring tokens'],
];
