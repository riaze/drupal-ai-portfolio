<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_import\Kernel;

use Drupal\Tests\tender_core\Kernel\TenderKernelTestBase;
use Drupal\Tests\tender_import\Traits\FixtureTrait;
use Drupal\node\NodeInterface;
use Drupal\tender_core\TenderFields;
use Drupal\tender_import\Import\ImportRunner;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

/**
 * Tender model from config/sync, plus the import module and a fake API.
 */
abstract class ImportKernelTestBase extends TenderKernelTestBase {

  use FixtureTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['dblog', 'tender_import'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('dblog', ['watchdog']);
    $this->installSchema('tender_import', ['tender_import_issue']);
    $this->installConfig(['tender_import']);
    $this->config('tender_import.settings')->set('request_delay_ms', 0)->save();
  }

  /**
   * Makes the BOAMP client answer each run with one page of records.
   *
   * Must be called before the runner service is first used.
   *
   * @param list<array<string, mixed>> ...$runs
   *   The API records of each successive run.
   */
  protected function fakeApi(array ...$runs): void {
    $responses = [];
    foreach ($runs as $records) {
      $body = json_encode(['total_count' => count($records), 'results' => $records], JSON_THROW_ON_ERROR);
      $responses[] = new Response(200, [], $body);
    }
    $handler = HandlerStack::create(new MockHandler($responses));
    $this->container->set('http_client', new Client(['handler' => $handler]));
  }

  /**
   * Returns the import runner.
   */
  protected function runner(): ImportRunner {
    return $this->container->get('tender_import.runner');
  }

  /**
   * Loads the tender of a notice ID.
   */
  protected function tender(string $noticeId): ?NodeInterface {
    $storage = $this->container->get('entity_type.manager')->getStorage('node');
    $storage->resetCache();
    $nodes = $storage->loadByProperties([TenderFields::NOTICE_ID => $noticeId]);
    $node = reset($nodes);
    return $node instanceof NodeInterface ? $node : NULL;
  }

  /**
   * Counts tender nodes.
   */
  protected function tenderCount(): int {
    return (int) $this->container->get('entity_type.manager')->getStorage('node')->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', TenderFields::BUNDLE)
      ->count()
      ->execute();
  }

}
