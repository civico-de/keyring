<?php

declare(strict_types = 1);

namespace Civi\Api4\Action\KeyringProfile;

use Civi\Api4\Generic\AbstractAction;
use Civi\Api4\Generic\Result;
use Civi\Api4\KeyringToken;
use Civi\Keyring\Expiry;
use Civi\Keyring\Permission\ProfileDomain;
use Civi\Keyring\Value;

/**
 * @method $this setProfileId(int $profileId)
 */
final class GetUsage extends AbstractAction {

  /**
   * @var int
   * @required
   */
  protected ?int $profileId = NULL;

  public function _run(Result $result): void {
    ProfileDomain::requireProfile((int) $this->profileId);
    // Administrators need the full impact, including tokens for contacts hidden by contact ACLs.
    $counts = KeyringToken::get(FALSE)
      ->addSelect('state', 'COUNT(id) AS total')
      ->addWhere('profile_id', '=', $this->profileId)
      ->addGroupBy('state')
      ->execute()
      ->column('total', 'state');
    $totals = array_map(Value::int(...), $counts);
    $result[] = ['active' => $totals[Expiry::STATE_ACTIVE] ?? 0, 'total' => array_sum($totals)];
  }

}
