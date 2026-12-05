<?php

declare(strict_types = 1);

namespace Civi\Keyring\Permission;

use Civi\Core\Event\PreEvent;
use Civi\Keyring\Expiry;
use Civi\Keyring\Value;

final class ReportDeadline {

  /**
   * Once a credential has entered report mode its deadline can only move earlier.
   *
   * @param array<string, mixed> $incoming
   * @param array<string, mixed> $stored
   */
  public static function apply(PreEvent $event, array $incoming, array $stored): void {
    if (array_key_exists('report_deadline', $incoming)) {
      throw new \CRM_Core_Exception('Keyring sets the diagnostic deadline automatically.');
    }
    if (!isset($incoming['mode']) && !array_key_exists('expires_at', $incoming)) {
      return;
    }
    $stored += ['mode' => NULL, 'expires_at' => NULL, 'report_deadline' => NULL];
    $incoming += ['mode' => NULL, 'expires_at' => NULL];
    $old = Value::strOrNull($stored['report_deadline']);
    $entering = $incoming['mode'] === 'report' && $stored['mode'] !== 'report';
    if ($old === NULL && !$entering) {
      return;
    }
    $deadline = $old === NULL
      ? self::earlier(\CRM_Utils_Time::time() + 86_400, $stored['expires_at'])
      : Value::int($old);
    if (!Expiry::isSameInstant(Value::text($incoming['expires_at']), Value::text($stored['expires_at']))) {
      $deadline = self::earlier($deadline, $incoming['expires_at']);
    }
    $event->params['report_deadline'] = $deadline;
    $event->params['expires_at'] = date('Y-m-d H:i:s', $deadline);
  }

  private static function earlier(int $deadline, mixed $expiry): int {
    $value = Value::strOrNull($expiry);
    if ($value === NULL) {
      return $deadline;
    }
    $timestamp = strtotime($value);
    if ($timestamp === FALSE) {
      throw new \CRM_Core_Exception('Keyring: invalid token expiry.');
    }
    return min($deadline, $timestamp);
  }

}
