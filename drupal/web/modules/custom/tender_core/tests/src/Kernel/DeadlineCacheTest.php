<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_core\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\tender_core\Deadline;
use Drupal\tender_core\Hook\TenderCoreHooks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Cron invalidates the deadline cache tag once per day.
 */
#[CoversClass(TenderCoreHooks::class)]
#[Group('tender_core')]
final class DeadlineCacheTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'tender_core'];

  /**
   * The first cron run of a day invalidates the tag; later runs do not.
   */
  public function testCronInvalidatesOncePerDay(): void {
    $cache = $this->container->get('cache.default');
    $cron = fn () => $this->container->get('module_handler')->invoke('tender_core', 'cron');

    $cache->set('badge', 'J-3', tags: [Deadline::CACHE_TAG]);
    $cron();
    $this->assertFalse($cache->get('badge'), 'The first run of the day invalidates the tag.');

    $cache->set('badge', 'J-3', tags: [Deadline::CACHE_TAG]);
    $cron();
    $this->assertNotFalse($cache->get('badge'), 'A second run on the same day keeps the cache.');

    $this->container->get('state')->set(TenderCoreHooks::STATE_DEADLINE_DAY, '2000-01-01');
    $cron();
    $this->assertFalse($cache->get('badge'), 'A new day invalidates the tag again.');
  }

}
