<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_core\Kernel;

use Drupal\tender_core\TenderFields;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * LEG-02 guard: no tender or tender taxonomy field can hold personal data.
 */
#[Group('tender_core')]
#[RunTestsInSeparateProcesses]
final class NoPersonalDataTest extends TenderKernelTestBase {

  /**
   * Fragments that point to a person's contact details.
   */
  private const FORBIDDEN = ['contact', 'email', 'mail', 'phone', 'tel', 'person', 'nom_contact'];

  /**
   * No field on the tender bundle or its vocabularies is personal data.
   */
  public function testNoPersonalField(): void {
    $field_manager = $this->container->get('entity_field.manager');
    $bundles = [
      'node' => [TenderFields::BUNDLE],
      'taxonomy_term' => [
        TenderFields::VOCABULARY_CPV,
        TenderFields::VOCABULARY_DEPARTMENT,
        TenderFields::VOCABULARY_NOTICE_TYPE,
      ],
    ];
    $checked = 0;
    foreach ($bundles as $entity_type_id => $bundle_ids) {
      foreach ($bundle_ids as $bundle) {
        foreach (array_keys($field_manager->getFieldDefinitions($entity_type_id, $bundle)) as $name) {
          $this->assertSame([], $this->personalFragments($name), "$entity_type_id.$bundle.$name looks like personal data (LEG-02).");
          $checked++;
        }
      }
    }
    // 19 configurable tender fields plus base fields: proves the loop ran.
    $this->assertGreaterThan(19, $checked);
  }

  /**
   * The guard itself catches the names it is meant to catch.
   */
  public function testGuardDetectsPersonalFields(): void {
    $personal = [
      'field_contact_name',
      'field_buyer_email',
      'field_phone',
      'field_tel',
      'field_person',
      'field_nom_contact',
    ];
    foreach ($personal as $name) {
      $this->assertNotSame([], $this->personalFragments($name), "$name is detected.");
    }
  }

  /**
   * Returns the forbidden fragments found in a field name.
   *
   * @return list<string>
   *   The matching fragments, empty when the name is safe.
   */
  private function personalFragments(string $name): array {
    return array_values(array_filter(self::FORBIDDEN, static fn (string $fragment) => str_contains($name, $fragment)));
  }

}
