<?php

declare(strict_types=1);

namespace Drupal\tender_import\Import;

use Drupal\Core\Queue\QueueFactory;
use Drupal\Core\Queue\QueueInterface;
use Drupal\tender_import\Boamp\BoampClient;
use Drupal\tender_import\Normalizer\NormalizedNotice;
use Drupal\tender_import\Normalizer\NoticeNormalizer;
use Drupal\tender_import\Normalizer\UnparseableNoticeException;
use Psr\Log\LoggerInterface;

/**
 * Runs the import: fetch, normalize, select, enqueue; then write (FR-02).
 *
 * Notices are normalized before they are queued, so the queue table only
 * ever holds whitelisted fields (LEG-02). Logs carry notice IDs and reason
 * codes only.
 */
final class ImportRunner {

  public const QUEUE = 'tender_import_notice';

  /**
   * A failed write that was queued again.
   */
  public const RETRIED = 'retried';

  /**
   * A write that failed on every attempt and was flagged.
   */
  public const FAILED = 'failed';

  /**
   * Attempts per notice before it is flagged as an import issue.
   */
  public const MAX_ATTEMPTS = 3;

  public function __construct(
    private readonly BoampClient $client,
    private readonly NoticeNormalizer $normalizer,
    private readonly SelectionRule $selectionRule,
    private readonly TenderWriterInterface $writer,
    private readonly ImportIssueRepository $issues,
    private readonly QueueFactory $queueFactory,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Fetches notices and queues the kept ones.
   *
   * @param int $days
   *   Publication window in days.
   * @param int|null $limit
   *   Maximum notices to fetch, or NULL for the configured maximum.
   * @param bool $dryRun
   *   Fetch and normalize only; queue and flag nothing.
   *
   * @throws \Drupal\tender_import\Boamp\BoampApiException
   */
  public function run(int $days, ?int $limit = NULL, bool $dryRun = FALSE): ImportReport {
    $report = new ImportReport();
    foreach ($this->client->fetch($days, $limit) as $record) {
      $report->fetched++;
      try {
        $notice = $this->normalizer->normalize($record);
      }
      catch (UnparseableNoticeException $e) {
        $report->unparseable++;
        if (!$dryRun) {
          $this->issues->record($e->noticeId, $e->reason);
        }
        $this->logger->warning('Notice @id flagged: @reason.', [
          '@id' => $e->noticeId ?? ImportIssueRepository::UNKNOWN_ID,
          '@reason' => $e->reason,
        ]);
        continue;
      }
      if (!$this->selectionRule->accepts($notice)) {
        $report->dropped++;
        continue;
      }
      $report->kept++;
      if (!$dryRun) {
        $this->queue()->createItem(['notice' => $notice->toArray(), 'attempt' => 1]);
        $report->queued++;
      }
    }
    $this->logger->info('Import run: @counts.', ['@counts' => $this->summary($report)]);
    return $report;
  }

  /**
   * Processes every queued notice now (Drush --process).
   */
  public function processQueue(?ImportReport $report = NULL): ImportReport {
    $report ??= new ImportReport();
    $queue = $this->queue();
    // claimItem() returns FALSE when the queue is empty.
    while (is_object($item = $queue->claimItem())) {
      $report->count($this->processItem($item->data ?? NULL));
      $queue->deleteItem($item);
    }
    return $report;
  }

  /**
   * Writes one queued notice; a failure is retried, then flagged.
   *
   * Never throws, so one bad notice never stops the run.
   *
   * @param mixed $data
   *   A queue item created by run().
   *
   * @return string
   *   A TenderWriter result, or RETRIED / FAILED.
   */
  public function processItem(mixed $data): string {
    $notice = is_array($data) && is_array($data['notice'] ?? NULL) ? $data['notice'] : NULL;
    $attempt = is_array($data) ? (int) ($data['attempt'] ?? 1) : 1;
    $noticeId = is_string($notice['noticeId'] ?? NULL) ? $notice['noticeId'] : NULL;
    try {
      if ($notice === NULL || $noticeId === NULL) {
        throw new \InvalidArgumentException('Malformed queue item.');
      }
      $result = $this->writer->write(NormalizedNotice::fromArray($notice));
      $this->issues->clear($noticeId);
      return $result;
    }
    catch (\Throwable $e) {
      if ($notice !== NULL && $attempt < self::MAX_ATTEMPTS) {
        $this->queue()->createItem(['notice' => $notice, 'attempt' => $attempt + 1]);
        $this->logger->warning('Notice @id write failed (attempt @n), queued again: @class.', [
          '@id' => $noticeId,
          '@n' => $attempt,
          '@class' => $e::class,
        ]);
        return self::RETRIED;
      }
      $this->issues->record($noticeId, ImportIssueRepository::WRITE_FAILED);
      $this->logger->error('Notice @id flagged after @n attempts: @class.', [
        '@id' => $noticeId ?? ImportIssueRepository::UNKNOWN_ID,
        '@n' => $attempt,
        '@class' => $e::class,
      ]);
      return self::FAILED;
    }
  }

  /**
   * Returns the number of notices waiting in the queue.
   */
  public function queueSize(): int {
    return $this->queue()->numberOfItems();
  }

  /**
   * Returns the import queue.
   */
  private function queue(): QueueInterface {
    $queue = $this->queueFactory->get(self::QUEUE, TRUE);
    $queue->createQueue();
    return $queue;
  }

  /**
   * Formats the counters for a log line.
   */
  private function summary(ImportReport $report): string {
    $parts = [];
    foreach ($report->toArray() as $name => $value) {
      $parts[] = "$name $value";
    }
    return implode(', ', $parts);
  }

}
