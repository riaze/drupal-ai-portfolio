<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_import\Traits;

/**
 * Loads sanitized BOAMP records from tests/fixtures.
 *
 * Fixtures are real open-data records (Licence Ouverte 2.0) in which every
 * personal value was replaced by the placeholders below before commit.
 */
trait FixtureTrait {

  /**
   * Placeholder values put in place of personal data in the fixtures.
   *
   * @var list<string>
   */
  protected static array $personalPlaceholders = [
    'Jeanne Exemple',
    'example.invalid',
    '+33 1 00 00 00 00',
  ];

  /**
   * Returns one fixture record.
   *
   * @return array<string, mixed>
   *   The API record.
   */
  protected static function fixture(string $name): array {
    $path = dirname(__DIR__, 2) . "/fixtures/$name.json";
    $record = json_decode((string) file_get_contents($path), TRUE, 512, JSON_THROW_ON_ERROR);
    assert(is_array($record));
    return $record;
  }

  /**
   * Returns every fixture record, keyed by fixture name.
   *
   * @return array<string, array<string, mixed>>
   *   The API records.
   */
  protected static function allFixtures(): array {
    $records = [];
    foreach (glob(dirname(__DIR__, 2) . '/fixtures/*.json') ?: [] as $path) {
      $name = basename($path, '.json');
      $records[$name] = self::fixture($name);
    }
    ksort($records);
    return $records;
  }

}
