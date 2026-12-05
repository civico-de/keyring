<?php

declare(strict_types = 1);

namespace Civi\Keyring;

use Civi\Core\Event\PostEvent;
use Civi\Core\Service\AutoSubscriber;

final class DomainProfiles extends AutoSubscriber {

  /**
   * @return array<string, string>
   */
  public static function getSubscribedEvents(): array {
    return ['hook_civicrm_post::Domain' => 'onDomain'];
  }

  public static function onDomain(PostEvent $event): void {
    if ($event->action === 'create' && $event->id) {
      self::seed($event->id);
    }
  }

  public static function seed(int $domain): void {
    // During installation the table exists before APIv4 registers the profile entity.
    $existing = \CRM_Utils_SQL_Select::from('civicrm_keyring_profile')
      ->select('id')
      ->where('domain_id = #domain AND name = @name', ['domain' => $domain, 'name' => 'empty'])
      ->execute();
    if (!$existing->fetch()) {
      \CRM_Utils_SQL_Insert::into('civicrm_keyring_profile')->row([
        'domain_id' => $domain,
        'name' => 'empty',
        'permissions' => '[]',
      ])->execute();
    }
  }

}
