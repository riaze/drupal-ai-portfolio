<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_import\Kernel;

use Drupal\taxonomy\TermInterface;
use Drupal\tender_core\TenderFields;
use Drupal\tender_import\Import\ImportIssueRepository;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Import through the queue: create, re-run, update, flag (FR-01 to FR-04).
 */
#[Group('tender_import')]
#[RunTestsInSeparateProcesses]
final class TenderWriterTest extends ImportKernelTestBase {

  /**
   * The fixtures become tenders with the right field values.
   */
  public function testImportCreatesTenders(): void {
    $this->fakeApi(array_values(self::allFixtures()));
    $report = $this->runner()->run(90);

    $this->assertSame(7, $report->fetched);
    $this->assertSame(1, $report->dropped, 'The CPV 48 notice is dropped (D-02).');
    $this->assertSame(6, $report->kept);
    $this->assertSame(6, $report->queued);
    $this->assertSame(0, $this->tenderCount(), 'Nothing is written before the queue runs.');

    $this->runner()->processQueue($report);
    $this->assertSame(6, $report->created);
    $this->assertSame(6, $this->tenderCount());
    $this->assertNull($this->tender('26-107802'), 'Dropped notice not imported.');

    $tender = $this->tender('26-110560');
    $this->assertNotNull($tender);
    $this->assertSame('Souscription de services de télétransmission « Actes » - Relance', $tender->getTitle());
    // Compared as a number: SQLite drops trailing zeros, MariaDB keeps them.
    $this->assertEquals(200000.0, (float) $tender->get(TenderFields::ESTIMATED_VALUE)->value);
    $this->assertSame('2026-11-13', $tender->get(TenderFields::PUBLICATION_DATE)->value);
    $this->assertSame('2026-12-04T12:00:00', $tender->get(TenderFields::DEADLINE)->value);
    $this->assertSame('https://www.boamp.fr/pages/avis/?q=idweb:26-110560', $tender->get(TenderFields::SOURCE_URL)->uri);
    $this->assertSame('plain_text', $tender->get(TenderFields::DESCRIPTION)->format);
    $this->assertSame(TenderFields::AI_STATUS_PENDING, $tender->get(TenderFields::AI_STATUS)->value);
    $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) $tender->get(TenderFields::CONTENT_HASH)->value);
    $this->assertFalse((bool) $tender->isPromoted());

    $cpv = $tender->get(TenderFields::CPV)->entity;
    $this->assertInstanceOf(TermInterface::class, $cpv);
    $this->assertSame('72318000', $cpv->get(TenderFields::CPV_CODE)->value);
    $department = $tender->get(TenderFields::DEPARTMENT)->entity;
    $this->assertInstanceOf(TermInterface::class, $department);
    $this->assertSame('Manche (50)', $department->label());
    $this->assertSame('50', $department->get(TenderFields::DEPARTMENT_CODE)->value);
    $this->assertSame('Avis de marché', $this->noticeType('26-110560'));
    $this->assertSame("Avis d'attribution", $this->noticeType('26-96683'));
    $this->assertSame('Rectificatif', $this->noticeType('26-87335'));
  }

  /**
   * Returns the notice type label of a tender.
   */
  private function noticeType(string $noticeId): ?string {
    $type = $this->tender($noticeId)?->get(TenderFields::NOTICE_TYPE)->entity;
    return $type instanceof TermInterface ? $type->label() : NULL;
  }

  /**
   * A second run creates no duplicate and saves nothing.
   */
  public function testRerunCreatesNoDuplicate(): void {
    $records = array_values(self::allFixtures());
    $this->fakeApi($records, $records);
    $this->runner()->processQueue($this->runner()->run(90));
    $changed = $this->tender('26-90725')?->getChangedTime();

    $report = $this->runner()->processQueue($this->runner()->run(90));

    $this->assertSame(0, $report->created);
    $this->assertSame(0, $report->updated);
    $this->assertSame(6, $report->unchanged);
    $this->assertSame(6, $this->tenderCount());
    $this->assertSame($changed, $this->tender('26-90725')?->getChangedTime());
  }

  /**
   * A changed notice is updated in place and goes back to AI "pending".
   */
  public function testChangedNoticeIsUpdated(): void {
    $record = self::fixture('fnsimple_notice');
    $changedRecord = ['objet' => $record['objet'] . ' (date limite reportée)'] + $record;
    $this->fakeApi([$record], [$changedRecord]);
    $this->runner()->processQueue($this->runner()->run(90));
    $tender = $this->tender('26-110560');
    $this->assertNotNull($tender);
    $hash = $tender->get(TenderFields::CONTENT_HASH)->value;
    $tender->set(TenderFields::AI_STATUS, TenderFields::AI_STATUS_DONE)->save();

    $report = $this->runner()->processQueue($this->runner()->run(90));

    $this->assertSame(1, $report->updated);
    $this->assertSame(1, $this->tenderCount());
    $tender = $this->tender('26-110560');
    $this->assertStringEndsWith('(date limite reportée)', (string) $tender?->getTitle());
    $this->assertNotSame($hash, $tender?->get(TenderFields::CONTENT_HASH)->value);
    $this->assertSame(TenderFields::AI_STATUS_PENDING, $tender?->get(TenderFields::AI_STATUS)->value);
  }

  /**
   * Unparseable notices are flagged and do not stop the run (FR-04).
   */
  public function testBadNoticesAreFlagged(): void {
    $broken = ['donnees' => '{"FNSimple": '] + self::fixture('fnsimple_notice');
    $noId = self::fixture('mapa_notice_no_cpv');
    unset($noId['idweb']);
    $this->fakeApi([$broken, $noId, self::fixture('eforms_notice_cpv72')]);

    $report = $this->runner()->processQueue($this->runner()->run(90));

    $this->assertSame(2, $report->unparseable);
    $this->assertSame(1, $report->created, 'The valid notice is still imported.');
    $this->assertSame(
      ['invalid_json' => 1, 'missing_required' => 1],
      $this->container->get('tender_import.issues')->countByReason(),
    );
    $flagged = $this->container->get('database')->select(ImportIssueRepository::TABLE, 'i')
      ->fields('i', ['notice_id'])->execute()->fetchCol();
    sort($flagged);
    $this->assertSame([ImportIssueRepository::UNKNOWN_ID, '26-110560'], $flagged);
  }

  /**
   * A dry run fetches and counts but writes and flags nothing.
   */
  public function testDryRun(): void {
    $broken = ['donnees' => 'not json'] + self::fixture('fnsimple_notice');
    $this->fakeApi([$broken, self::fixture('eforms_notice_cpv72')]);
    $report = $this->runner()->run(90, NULL, TRUE);

    $this->assertSame(2, $report->fetched);
    $this->assertSame(1, $report->kept);
    $this->assertSame(0, $report->queued);
    $this->assertSame(0, $this->runner()->queueSize());
    $this->assertSame([], $this->container->get('tender_import.issues')->countByReason());
  }

}
