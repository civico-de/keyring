<?php

declare(strict_types = 1);

namespace Civi\Keyring;

use Civi\Core\Event\PostEvent;
use Civi\Core\Service\AutoSubscriber;
use Civi\Keyring\Upgrade\ProfileRows;

final class DomainProfiles extends AutoSubscriber {

  /**
   * @return array<string, string>
   */
  public static function getSubscribedEvents(): array {
    return ['hook_civicrm_post::Domain' => 'onDomain'];
  }

  public static function onDomain(PostEvent $event): void {
    if ($event->action === 'create' && $event->id) {
      ProfileRows::seed($event->id);
    }
  }

}
