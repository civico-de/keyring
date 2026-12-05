<?php

declare(strict_types = 1);

namespace Civi\Keyring;

use Civi\Core\Event\GenericHookEvent;
use Civi\Core\Service\AutoSubscriber;

final class ContactTab extends AutoSubscriber {

  public const SETTING = 'keyring_show_contact_tab';

  /**
   * @return array<string, array{string, int}>
   */
  public static function getSubscribedEvents(): array {
    // Filter the tab after Afform has placed it on the contact summary.
    return ['hook_civicrm_tabset' => ['onTabset', -100]];
  }

  public static function onTabset(GenericHookEvent $event): void {
    [$name, $tabs, $context] = $event->getHookValues();
    if ($name !== 'civicrm/contact/view') {
      return;
    }
    $tabs = Value::arr($tabs);
    if (!isset($tabs['afkeyring_contact_tokens'])) {
      return;
    }
    $context = Value::row($context);
    $owner = (int) \CRM_Core_Session::getLoggedInContactID();
    $isOwn = $owner > 0 && $owner === (int) Value::text($context['contact_id'] ?? NULL);
    if (!\Civi::settings()->get(self::SETTING) || !$isOwn && !\CRM_Core_Permission::check(Permissions::ADMINISTER)) {
      unset($tabs['afkeyring_contact_tokens']);
      $event->__set('tabs', $tabs);
    }
  }

}
