<?php

declare(strict_types=1);

namespace Drupal\tender_import\Hook;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\State\StateInterface;
use Drupal\tender_import\Boamp\BoampApiException;
use Drupal\tender_import\Import\ImportRunner;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Hook implementations for the BOAMP import.
 */
final class TenderImportHooks {

  public const STATE_LAST_RUN = 'tender_import.last_cron_fetch';

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly StateInterface $state,
    private readonly TimeInterface $time,
    #[Autowire(service: 'tender_import.runner')]
    private readonly ImportRunner $runner,
    #[Autowire(service: 'logger.channel.tender_import')]
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Implements hook_cron().
   *
   * Queues new notices at most once per interval; the queue worker writes
   * them during this and later cron runs.
   */
  #[Hook('cron')]
  public function cron(): void {
    $config = $this->configFactory->get('tender_import.settings');
    if (!$config->get('cron_enabled')) {
      return;
    }
    $now = $this->time->getRequestTime();
    $last = (int) $this->state->get(self::STATE_LAST_RUN, 0);
    if ($now - $last < (int) $config->get('cron_interval')) {
      return;
    }
    // Mark the attempt first: a failing API is not hammered on every cron.
    $this->state->set(self::STATE_LAST_RUN, $now);
    try {
      $this->runner->run((int) $config->get('days'));
    }
    catch (BoampApiException $e) {
      $this->logger->error('Cron fetch failed: @message', ['@message' => $e->getMessage()]);
    }
  }

}
