<?php

declare(strict_types=1);

namespace Drupal\tender_core\Hook;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\FieldConfigInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\State\StateInterface;
use Drupal\tender_core\Deadline;
use Drupal\tender_core\TenderFields;

/**
 * Hook implementations for the tender data model.
 */
final class TenderCoreHooks {

  public const STATE_DEADLINE_DAY = 'tender_core.deadline_day';

  public function __construct(
    private readonly StateInterface $state,
    private readonly TimeInterface $time,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly CacheTagsInvalidatorInterface $cacheTagsInvalidator,
  ) {}

  /**
   * Implements hook_entity_bundle_field_info_alter().
   *
   * The BOAMP notice ID is the idempotent import key: two tenders must never
   * share it. Configuration cannot declare this, so core's UniqueField
   * constraint is added here.
   *
   * @param \Drupal\Core\Field\FieldDefinitionInterface[] $fields
   *   The bundle field definitions, keyed by field name.
   * @param \Drupal\Core\Entity\EntityTypeInterface $entity_type
   *   The entity type.
   * @param string $bundle
   *   The bundle.
   */
  #[Hook('entity_bundle_field_info_alter')]
  public function entityBundleFieldInfoAlter(array &$fields, EntityTypeInterface $entity_type, string $bundle): void {
    if ($entity_type->id() !== 'node' || $bundle !== TenderFields::BUNDLE) {
      return;
    }
    $notice_id = $fields[TenderFields::NOTICE_ID] ?? NULL;
    if ($notice_id instanceof FieldConfigInterface) {
      $notice_id->addConstraint('UniqueField');
    }
  }

  /**
   * Implements hook_cron().
   *
   * Deadline badges and the "open tenders" listing depend on today's date.
   * The internal page cache ignores max-age, so their cache tag is
   * invalidated on the first cron run of each day instead.
   */
  #[Hook('cron')]
  public function cron(): void {
    $timezone = (string) $this->configFactory->get('system.date')->get('timezone.default') ?: 'UTC';
    $today = (new \DateTimeImmutable('@' . $this->time->getRequestTime()))
      ->setTimezone(new \DateTimeZone($timezone))
      ->format('Y-m-d');
    if ($this->state->get(self::STATE_DEADLINE_DAY) === $today) {
      return;
    }
    $this->state->set(self::STATE_DEADLINE_DAY, $today);
    $this->cacheTagsInvalidator->invalidateTags([Deadline::CACHE_TAG]);
  }

}
