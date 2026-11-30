<?php

declare(strict_types=1);

namespace Drupal\tender_core\Hook;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\FieldConfigInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\tender_core\TenderFields;

/**
 * Hook implementations for the tender data model.
 */
final class TenderCoreHooks {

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

}
