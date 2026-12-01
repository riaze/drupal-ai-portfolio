<?php

declare(strict_types=1);

namespace Drupal\tender_import\Drush\Commands;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\tender_import\Boamp\BoampApiException;
use Drupal\tender_import\Import\ImportIssueRepository;
use Drupal\tender_import\Import\ImportRunner;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Drush commands for the BOAMP import.
 */
final class TenderImportCommands extends DrushCommands {

  use AutowireTrait;

  public function __construct(
    #[Autowire(service: 'tender_import.runner')]
    private readonly ImportRunner $runner,
    #[Autowire(service: 'tender_import.issues')]
    private readonly ImportIssueRepository $issues,
    #[Autowire(service: 'config.factory')]
    private readonly ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct();
  }

  /**
   * Imports recent BOAMP IT notices into Tender nodes.
   *
   * @param array{days: int|string|null, limit: int|string|null, dry-run: bool, process: bool} $options
   *   Command options.
   */
  #[CLI\Command(name: 'tender:import', aliases: ['tim'])]
  #[CLI\Option(name: 'days', description: 'Publication window in days (default: config, 90).')]
  #[CLI\Option(name: 'limit', description: 'Maximum notices to fetch (default: config, 1000).')]
  #[CLI\Option(name: 'dry-run', description: 'Fetch and normalize only; write nothing.')]
  #[CLI\Option(name: 'process', description: 'Write the queued notices now instead of waiting for cron.')]
  #[CLI\Usage(name: 'drush tender:import --process', description: 'Import the last 90 days and write the tenders now.')]
  #[CLI\Usage(name: 'drush tender:import --dry-run --days=7', description: 'Show what one week would import.')]
  public function import(array $options = ['days' => NULL, 'limit' => NULL, 'dry-run' => FALSE, 'process' => FALSE]): int {
    $days = (int) ($options['days'] ?? $this->configFactory->get('tender_import.settings')->get('days'));
    $limit = $options['limit'] === NULL ? NULL : (int) $options['limit'];
    $dryRun = (bool) $options['dry-run'];

    try {
      $report = $this->runner->run($days, $limit, $dryRun);
    }
    catch (BoampApiException $e) {
      $this->logger()->error($e->getMessage());
      return self::EXIT_FAILURE;
    }
    if ($options['process'] && !$dryRun) {
      $this->runner->processQueue($report);
    }

    $this->io()->table(['Compteur', 'Valeur'], array_map(
      static fn (string $name, int $value): array => [$name, $value],
      array_keys($report->toArray()),
      $report->toArray(),
    ));
    if (!$dryRun) {
      $this->io()->text(sprintf('Notices still queued: %d', $this->runner->queueSize()));
      foreach ($this->issues->countByReason() as $reason => $count) {
        $this->io()->text(sprintf('Flagged (%s): %d', $reason, $count));
      }
    }
    return self::EXIT_SUCCESS;
  }

}
