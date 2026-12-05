<?php

declare(strict_types = 1);

namespace Civi\Keyring;

use Civi\Api4\Action\SearchDisplay\Run;
use Civi\Api4\Generic\Result;
use Civi\API\Event\RespondEvent;
use Civi\Core\Service\AutoSubscriber;
use CRM_Keyring_ExtensionUtil as E;

/**
 * Adds token links when SearchKit loads Standalone's account displays by name.
 */
final class AccountLinks extends AutoSubscriber {

  private const SCREENS = [
    'My_Account' => [
      'column' => 'buttons',
      'path' => 'civicrm/my-account/api-tokens',
      'permission' => [[Permissions::MANAGE_OWN, Permissions::ADMINISTER]],
    ],
    'Users' => [
      'column' => 'menu',
      'path' => 'civicrm/admin/keyring/user-tokens',
      'permission' => Permissions::ADMINISTER,
    ],
  ];

  /**
   * @return array<string, string>
   */
  public static function getSubscribedEvents(): array {
    return ['civi.api.respond' => 'onRespond'];
  }

  public static function onRespond(RespondEvent $event): void {
    $request = $event->getApiRequest();
    $result = $event->getResponse();
    if (!$request instanceof Run || !$result instanceof Result) {
      return;
    }
    $search = Value::row($request->getSavedSearch());
    $name = Value::text($search['name'] ?? NULL);
    $display = Value::row($request->getDisplay());
    if (!isset(self::SCREENS[$name]) || $name !== ($display['name'] ?? NULL)) {
      return;
    }
    $screen = self::SCREENS[$name];
    if (!\CRM_Core_Permission::check($screen['permission'])) {
      return;
    }
    $settings = Value::arrayField($display, 'settings');
    $columns = Value::arrayField($settings, 'columns');
    $column = array_search($screen['column'], array_column($columns, 'type'), TRUE);
    if ($column === FALSE) {
      return;
    }
    $url = (string) \Civi::url($screen['path']);
    foreach ($result as $index => $row) {
      $row = Value::row($row);
      $cells = Value::arrayField($row, 'columns');
      $cell = Value::arrayField($cells, $column);
      $data = Value::arrayField($row, 'data');
      if (!is_array($cell['links'] ?? NULL) || !isset($data['contact_id'])) {
        continue;
      }
      $cell['links'][] = [
        'url' => $name === 'My_Account' ? $url : $url . '#?cid=' . Value::int($data['contact_id']),
        'text' => E::ts('API tokens'),
        'icon' => 'fa-key',
        'style' => 'default',
      ];
      $cells[$column] = $cell;
      $row['columns'] = $cells;
      $result[$index] = $row;
    }
  }

}
