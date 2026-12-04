<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_import\Kernel;

use Drupal\tender_import\Import\ImportIssueRepository;
use Drupal\tender_import\Import\TenderWriterInterface;
use Drupal\tender_import\Normalizer\NormalizedNotice;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Failed writes are retried, then flagged; a later success clears the flag.
 */
#[Group('tender_import')]
#[RunTestsInSeparateProcesses]
final class QueueRetryTest extends ImportKernelTestBase {

  /**
   * A write that always fails is tried three times, then flagged.
   */
  public function testFailingWriteIsRetriedThenFlagged(): void {
    $this->container->set('tender_import.writer', new class implements TenderWriterInterface {

      /**
       * {@inheritdoc}
       */
      public function write(NormalizedNotice $notice): string {
        throw new \RuntimeException('Database unavailable.');
      }

    });
    $this->fakeApi([self::fixture('fnsimple_notice'), self::fixture('eforms_notice_cpv72')]);

    $report = $this->runner()->processQueue($this->runner()->run(90));

    $this->assertSame(2, $report->queued);
    $this->assertSame(4, $report->retried, 'Two notices, two retries each.');
    $this->assertSame(2, $report->failed);
    $this->assertSame(0, $this->runner()->queueSize(), 'Flagged items leave the queue.');
    $this->assertSame([ImportIssueRepository::WRITE_FAILED => 2], $this->container->get('tender_import.issues')->countByReason());
  }

  /**
   * A notice flagged earlier is unflagged once it imports.
   */
  public function testSuccessClearsFlag(): void {
    $issues = $this->container->get('tender_import.issues');
    $issues->record('26-110560', ImportIssueRepository::WRITE_FAILED);
    $this->fakeApi([self::fixture('fnsimple_notice')]);

    $report = $this->runner()->processQueue($this->runner()->run(90));

    $this->assertSame(1, $report->created);
    $this->assertSame([], $issues->countByReason());
  }

  /**
   * The queue worker plugin delegates to the runner and never throws.
   */
  public function testQueueWorkerPlugin(): void {
    $this->fakeApi([self::fixture('fnsimple_notice')]);
    $this->runner()->run(90);

    $worker = $this->container->get('plugin.manager.queue_worker')->createInstance('tender_import_notice');
    $queue = $this->container->get('queue')->get('tender_import_notice');
    $item = $queue->claimItem();
    $this->assertIsObject($item);
    $worker->processItem($item->data ?? NULL);
    $queue->deleteItem($item);
    $worker->processItem(['notice' => 'malformed']);

    $this->assertSame(1, $this->tenderCount());
    $this->assertSame([ImportIssueRepository::WRITE_FAILED => 1], $this->container->get('tender_import.issues')->countByReason());
  }

}
