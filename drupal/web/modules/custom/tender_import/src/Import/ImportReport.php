<?php

declare(strict_types=1);

namespace Drupal\tender_import\Import;

/**
 * Counters of one import run.
 */
final class ImportReport {

  /**
   * Records received from the API.
   */
  public int $fetched = 0;

  /**
   * Notices accepted by the selection rule.
   */
  public int $kept = 0;

  /**
   * Notices rejected by the selection rule.
   */
  public int $dropped = 0;

  /**
   * Records flagged as unparseable.
   */
  public int $unparseable = 0;

  /**
   * Notices added to the queue.
   */
  public int $queued = 0;

  /**
   * Tenders created.
   */
  public int $created = 0;

  /**
   * Tenders updated because their content changed.
   */
  public int $updated = 0;

  /**
   * Notices identical to their tender; nothing saved.
   */
  public int $unchanged = 0;

  /**
   * Failed writes queued again.
   */
  public int $retried = 0;

  /**
   * Notices flagged after the last failed attempt.
   */
  public int $failed = 0;

  /**
   * Adds one writer or processing result.
   */
  public function count(string $result): void {
    match ($result) {
      TenderWriter::CREATED => $this->created++,
      TenderWriter::UPDATED => $this->updated++,
      TenderWriter::UNCHANGED => $this->unchanged++,
      ImportRunner::RETRIED => $this->retried++,
      ImportRunner::FAILED => $this->failed++,
      default => NULL,
    };
  }

  /**
   * Returns the counters keyed by name.
   *
   * @return array<string, int>
   *   The counters.
   */
  public function toArray(): array {
    return get_object_vars($this);
  }

}
