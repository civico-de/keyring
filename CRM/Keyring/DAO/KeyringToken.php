<?php

class CRM_Keyring_DAO_KeyringToken extends CRM_Keyring_DAO_Base {

  /** @var string */
  public static $_tableName = 'civicrm_keyring_token';

  /**
   * Serialize changes to the mode or expiry against the deadline read in the pre hook.
   *
   * @param array<string, mixed> $record
   */
  public static function writeRecord(array $record): CRM_Core_DAO {
    if (empty($record['id']) || (!isset($record['mode']) && !array_key_exists('expires_at', $record))) {
      return parent::writeRecord($record);
    }
    $tx = new CRM_Core_Transaction(TRUE);
    try {
      // PEAR DB defers BEGIN until a write or SAVEPOINT. Start the SQL transaction before SELECT FOR UPDATE.
      CRM_Core_Transaction::create(TRUE)->commit();
      $row = parent::writeRecord($record);
      $tx->commit();
      return $row;
    }
    catch (Throwable $e) {
      $tx->rollback()->commit();
      throw $e;
    }
  }

  /**
   * @return array<string, string>
   */
  public static function getModes(): array {
    return [
      'enforce' => ts('Enforce'),
      'report' => ts('Report only'),
    ];
  }

}
