<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_core\Kernel;

use Drupal\Core\Config\FileStorage;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\tender_core\TenderFields;

/**
 * Installs the tender data model from the exported config/sync files.
 *
 * Loading the real export (not a copy in the module) means these tests fail
 * as soon as config/sync drifts from the model they describe.
 */
abstract class TenderKernelTestBase extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'filter',
    'text',
    'node',
    'taxonomy',
    'datetime',
    'link',
    'options',
    'tender_core',
  ];

  /**
   * Config prefixes to import, in dependency order.
   */
  private const CONFIG_PREFIXES = [
    'taxonomy.vocabulary.',
    'node.type.' . TenderFields::BUNDLE,
    'field.storage.taxonomy_term.',
    'field.storage.node.field_',
    'field.field.taxonomy_term.',
    'field.field.node.' . TenderFields::BUNDLE . '.',
    'core.base_field_override.node.' . TenderFields::BUNDLE . '.',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['filter', 'node']);
    $this->importTenderConfig();
  }

  /**
   * Creates the tender config entities from drupal/config/sync.
   */
  private function importTenderConfig(): void {
    $sync = new FileStorage(DRUPAL_ROOT . '/../config/sync');
    $config_manager = $this->container->get('config.manager');
    $entity_type_manager = $this->container->get('entity_type.manager');

    foreach (self::CONFIG_PREFIXES as $prefix) {
      $names = $sync->listAll($prefix);
      $this->assertNotEmpty($names, "config/sync contains $prefix* files.");
      foreach ($names as $name) {
        $entity_type_id = $config_manager->getEntityTypeIdByName($name);
        $this->assertNotNull($entity_type_id, "$name is a config entity.");
        $record = $sync->read($name);
        $this->assertIsArray($record);
        /** @var \Drupal\Core\Config\Entity\ConfigEntityStorageInterface $storage */
        $storage = $entity_type_manager->getStorage($entity_type_id);
        $storage->createFromStorageRecord($record)->save();
      }
    }
  }

  /**
   * Creates an unsaved tender with the required fields filled in.
   *
   * @param string $notice_id
   *   The BOAMP notice ID.
   */
  protected function createTender(string $notice_id): NodeInterface {
    return Node::create([
      'type' => TenderFields::BUNDLE,
      'title' => "Refonte d'un site Drupal",
      TenderFields::NOTICE_ID => $notice_id,
      TenderFields::SOURCE_URL => ['uri' => 'https://www.boamp.fr/pages/avis/?q=idweb:' . $notice_id],
    ]);
  }

}
