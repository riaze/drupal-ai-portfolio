<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_import\Kernel;

use Drupal\Core\Database\Statement\FetchAs;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * LEG-02: personal data in the source never reaches any table.
 *
 * The fixtures carry placeholder contact names, emails and phone numbers
 * where the real notices had them. After a full import, no table (nodes,
 * terms, queue, logs, issues, key-value, cache) may contain them.
 */
#[Group('tender_import')]
#[RunTestsInSeparateProcesses]
final class ImportNoPersonalDataTest extends ImportKernelTestBase {

  /**
   * Nothing personal in the queue, then nothing personal anywhere.
   */
  public function testNoPersonalDataInAnyTable(): void {
    $records = array_values(self::allFixtures());
    $records[] = ['donnees' => '{"MAPA": '] + self::fixture('mapa_notice_no_cpv');
    $source = json_encode($records, JSON_UNESCAPED_UNICODE) ?: '';
    foreach (self::$personalPlaceholders as $placeholder) {
      $this->assertStringContainsString($placeholder, $source, "The fixtures contain $placeholder, so the check is meaningful.");
    }
    $this->fakeApi($records);

    $report = $this->runner()->run(90);
    $this->assertGreaterThan(0, $report->queued);
    $this->assertNoPersonalData('after queuing');

    $this->runner()->processQueue($report);
    $this->assertGreaterThan(0, $report->created);
    $this->assertNoPersonalData('after writing');
  }

  /**
   * Fails when any row of any table contains a placeholder.
   */
  private function assertNoPersonalData(string $stage): void {
    $database = $this->container->get('database');
    $tables = $database->schema()->findTables('%');
    $this->assertContains('queue', $tables);
    $this->assertContains('watchdog', $tables);
    $this->assertContains('node__field_description', $tables);

    foreach ($tables as $table) {
      $rows = $database->select($table, 't')->fields('t')->execute()->fetchAll(FetchAs::Associative);
      $dump = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '';
      foreach (self::$personalPlaceholders as $placeholder) {
        $this->assertStringNotContainsString($placeholder, $dump, "Table $table contains \"$placeholder\" $stage.");
      }
    }
  }

}
