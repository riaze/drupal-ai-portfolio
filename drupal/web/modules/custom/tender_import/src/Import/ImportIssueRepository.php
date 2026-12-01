<?php

declare(strict_types=1);

namespace Drupal\tender_import\Import;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Database\Connection;

/**
 * Flags notices that could not be imported (FR-04).
 *
 * Stores the notice ID and a reason code only: no notice content, so no
 * personal data can end up in this table (LEG-02).
 */
final class ImportIssueRepository {

  public const TABLE = 'tender_import_issue';

  /**
   * Reason for a notice whose write failed after every retry.
   */
  public const WRITE_FAILED = 'write_failed';

  /**
   * Placeholder ID for records without a usable notice ID.
   */
  public const UNKNOWN_ID = '(unknown)';

  public function __construct(
    private readonly Connection $database,
    private readonly TimeInterface $time,
  ) {}

  /**
   * Records a failure, or bumps the count of a known one.
   */
  public function record(?string $noticeId, string $reason): void {
    $now = $this->time->getRequestTime();
    // key() must come after insertFields(), which replaces the insert values.
    $this->database->merge(self::TABLE)
      ->insertFields([
        'reason' => $reason,
        'first_seen' => $now,
        'last_seen' => $now,
        'count' => 1,
      ])
      ->updateFields([
        'reason' => $reason,
        'last_seen' => $now,
      ])
      ->expression('count', '[count] + 1')
      ->key('notice_id', mb_substr($noticeId ?? self::UNKNOWN_ID, 0, 64))
      ->execute();
  }

  /**
   * Clears the flag of a notice that has now been imported.
   */
  public function clear(string $noticeId): void {
    $this->database->delete(self::TABLE)
      ->condition('notice_id', $noticeId)
      ->execute();
  }

  /**
   * Returns the number of flagged notices per reason code.
   *
   * @return array<string, int>
   *   Counts keyed by reason.
   */
  public function countByReason(): array {
    $query = $this->database->select(self::TABLE, 'i');
    $query->addField('i', 'reason');
    $query->addExpression('COUNT(*)', 'total');
    $query->groupBy('i.reason');
    return array_map('intval', $query->execute()->fetchAllKeyed());
  }

}
