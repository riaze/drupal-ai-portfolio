<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_core\Kernel;

use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\field\FieldConfigInterface;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\tender_core\TenderFields;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Checks the tender bundle and its fields against the Phase 1 brief.
 */
#[Group('tender_core')]
#[RunTestsInSeparateProcesses]
final class TenderModelTest extends TenderKernelTestBase {

  private const UNLIMITED = FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED;

  /**
   * Expected configurable fields: name => [type, cardinality, required].
   *
   * @var array<string, array{string, int, bool}>
   */
  private const FIELDS = [
    TenderFields::NOTICE_ID => ['string', 1, TRUE],
    TenderFields::DESCRIPTION => ['text_long', 1, FALSE],
    TenderFields::BUYER_ORG => ['string', 1, FALSE],
    TenderFields::CPV => ['entity_reference', self::UNLIMITED, FALSE],
    TenderFields::DEPARTMENT => ['entity_reference', self::UNLIMITED, FALSE],
    TenderFields::NOTICE_TYPE => ['entity_reference', 1, FALSE],
    TenderFields::PUBLICATION_DATE => ['datetime', 1, FALSE],
    TenderFields::DEADLINE => ['datetime', 1, FALSE],
    TenderFields::ESTIMATED_VALUE => ['decimal', 1, FALSE],
    TenderFields::SOURCE_URL => ['link', 1, TRUE],
    TenderFields::CONTENT_HASH => ['string', 1, FALSE],
    TenderFields::AI_STATUS => ['list_string', 1, TRUE],
    TenderFields::AI_SUMMARY => ['text_long', 1, FALSE],
    TenderFields::AI_TECHNOLOGIES => ['string', self::UNLIMITED, FALSE],
    TenderFields::AI_DRUPAL_RELEVANT => ['boolean', 1, FALSE],
    TenderFields::AI_MODEL => ['string', 1, FALSE],
    TenderFields::AI_RUN_AT => ['datetime', 1, FALSE],
    TenderFields::FIT_SCORE => ['integer', 1, FALSE],
    TenderFields::FIT_REASON => ['string', 1, FALSE],
  ];

  /**
   * The bundle exists with its French label and front page off by default.
   */
  public function testBundle(): void {
    $type = NodeType::load(TenderFields::BUNDLE);
    $this->assertNotNull($type);
    $this->assertSame("Appel d'offres", $type->label());

    $node = $this->createTender('26-000001');
    $this->assertFalse((bool) $node->isPromoted());
    $this->assertTrue($node->isPublished());
  }

  /**
   * Every field exists with the right type, cardinality and requirement.
   */
  public function testFields(): void {
    $definitions = $this->container->get('entity_field.manager')
      ->getFieldDefinitions('node', TenderFields::BUNDLE);
    $configurable = array_filter($definitions, static fn ($d) => $d instanceof FieldConfigInterface);
    $this->assertEqualsCanonicalizing(array_keys(self::FIELDS), array_keys($configurable), 'The tender has exactly the fields of the brief.');

    foreach (self::FIELDS as $name => [$type, $cardinality, $required]) {
      $field = $definitions[$name];
      $this->assertSame($type, $field->getType(), "$name type");
      $this->assertSame($cardinality, $field->getFieldStorageDefinition()->getCardinality(), "$name cardinality");
      $this->assertSame($required, $field->isRequired(), "$name required");
      $this->assertFalse($field->isTranslatable(), "$name is not translatable");
    }
  }

  /**
   * Field settings that later phases rely on.
   */
  public function testFieldSettings(): void {
    $definitions = $this->container->get('entity_field.manager')
      ->getFieldDefinitions('node', TenderFields::BUNDLE);

    $references = [
      TenderFields::CPV => TenderFields::VOCABULARY_CPV,
      TenderFields::DEPARTMENT => TenderFields::VOCABULARY_DEPARTMENT,
      TenderFields::NOTICE_TYPE => TenderFields::VOCABULARY_NOTICE_TYPE,
    ];
    foreach ($references as $name => $vid) {
      $settings = $definitions[$name]->getSettings();
      $this->assertSame('taxonomy_term', $settings['target_type'], "$name targets terms");
      $this->assertSame([$vid => $vid], $settings['handler_settings']['target_bundles'], "$name targets $vid");
    }

    $max_lengths = [
      TenderFields::NOTICE_ID => 64,
      TenderFields::BUYER_ORG => 255,
      TenderFields::CONTENT_HASH => 64,
      TenderFields::AI_TECHNOLOGIES => 64,
      TenderFields::AI_MODEL => 128,
      TenderFields::FIT_REASON => 255,
    ];
    foreach ($max_lengths as $name => $length) {
      $this->assertSame($length, $definitions[$name]->getSetting('max_length'), "$name max length");
    }

    $this->assertSame('date', $definitions[TenderFields::PUBLICATION_DATE]->getSetting('datetime_type'));
    $this->assertSame('datetime', $definitions[TenderFields::DEADLINE]->getSetting('datetime_type'));
    $this->assertSame('datetime', $definitions[TenderFields::AI_RUN_AT]->getSetting('datetime_type'));
    $this->assertSame(14, (int) $definitions[TenderFields::ESTIMATED_VALUE]->getSetting('precision'));
    $this->assertSame(2, (int) $definitions[TenderFields::ESTIMATED_VALUE]->getSetting('scale'));
    $this->assertSame(0, (int) $definitions[TenderFields::FIT_SCORE]->getSetting('min'));
    $this->assertSame(100, (int) $definitions[TenderFields::FIT_SCORE]->getSetting('max'));
    $this->assertSame(16, (int) $definitions[TenderFields::SOURCE_URL]->getSetting('link_type'), 'Source URL is external only.');
    foreach ([TenderFields::DESCRIPTION, TenderFields::AI_SUMMARY] as $name) {
      $this->assertSame(['plain_text'], $definitions[$name]->getSetting('allowed_formats'), "$name is plain text");
    }
    $this->assertSame(
      [TenderFields::AI_STATUS_PENDING, TenderFields::AI_STATUS_DONE, TenderFields::AI_STATUS_FAILED],
      array_keys($definitions[TenderFields::AI_STATUS]->getSetting('allowed_values')),
    );
  }

  /**
   * A new tender waits for AI enrichment.
   */
  public function testAiStatusDefaultsToPending(): void {
    $node = $this->createTender('26-000002');
    $this->assertSame(TenderFields::AI_STATUS_PENDING, $node->get(TenderFields::AI_STATUS)->value);
  }

  /**
   * The vocabularies exist and the code fields are on the right ones.
   */
  public function testVocabularies(): void {
    foreach ([TenderFields::VOCABULARY_CPV, TenderFields::VOCABULARY_DEPARTMENT, TenderFields::VOCABULARY_NOTICE_TYPE] as $vid) {
      $this->assertNotNull(Vocabulary::load($vid), "Vocabulary $vid exists");
    }
    $field_manager = $this->container->get('entity_field.manager');
    $this->assertArrayHasKey(TenderFields::CPV_CODE, $field_manager->getFieldDefinitions('taxonomy_term', TenderFields::VOCABULARY_CPV));
    $this->assertArrayHasKey(TenderFields::DEPARTMENT_CODE, $field_manager->getFieldDefinitions('taxonomy_term', TenderFields::VOCABULARY_DEPARTMENT));
  }

}
