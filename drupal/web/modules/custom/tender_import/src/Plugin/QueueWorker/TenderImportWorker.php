<?php

declare(strict_types=1);

namespace Drupal\tender_import\Plugin\QueueWorker;

use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\tender_import\Import\ImportRunner;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Writes queued BOAMP notices to Tender nodes on cron.
 */
#[QueueWorker(
  id: ImportRunner::QUEUE,
  title: new TranslatableMarkup('Import des avis BOAMP'),
  cron: ['time' => 60],
)]
final class TenderImportWorker extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  /**
   * The import runner.
   *
   * Protected and not readonly: the parent's DependencySerializationTrait
   * must be able to restore it.
   */
  protected ImportRunner $runner;

  /**
   * Constructs a TenderImportWorker.
   *
   * @param array<string, mixed> $configuration
   *   The plugin configuration.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin definition.
   * @param \Drupal\tender_import\Import\ImportRunner $runner
   *   The import runner.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    ImportRunner $runner,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->runner = $runner;
  }

  /**
   * {@inheritdoc}
   *
   * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
   *   The service container.
   * @param array<string, mixed> $configuration
   *   The plugin configuration.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin definition.
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('tender_import.runner'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function processItem($data): void {
    // Retries and flagging happen inside the runner; it never throws.
    $this->runner->processItem($data);
  }

}
