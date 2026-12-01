<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_import\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\Tests\tender_import\Traits\FixtureTrait;
use Drupal\tender_import\Normalizer\ContactScrubber;
use Drupal\tender_import\Normalizer\NoticeNormalizer;
use Drupal\tender_import\Normalizer\UnparseableNoticeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Normalizes real (sanitized) BOAMP records of every format (FR-03, FR-04).
 */
#[CoversClass(NoticeNormalizer::class)]
#[Group('tender_import')]
final class NoticeNormalizerTest extends UnitTestCase {

  use FixtureTrait;

  /**
   * Expected output per fixture (subset of NormalizedNotice properties).
   *
   * @return array<string, array{string, array<string, mixed>}>
   *   Fixture name and expected values.
   */
  public static function fixtureProvider(): array {
    return [
      'eForms notice, CPV 72' => ['eforms_notice_cpv72', [
        'noticeId' => '26-90725',
        'noticeType' => 'Avis de marché',
        'buyerOrg' => 'CDEF 93',
        'description' => 'Voir le cahier des charges',
        'cpvCodes' => ['72500000', '79933000'],
        'departmentCodes' => ['91', '92', '93', '94'],
        'publicationDate' => '2026-09-20',
        'deadline' => '2026-10-21T10:00:00',
        // The source says 0.00: no estimate.
        'estimatedValue' => NULL,
      ],
      ],
      'eForms notice, CPV 48 only' => ['eforms_notice_cpv48', [
        'noticeId' => '26-107802',
        'cpvCodes' => ['48440000'],
        'departmentCodes' => ['14', '50', '61'],
        // Description identical to the title is dropped.
        'description' => NULL,
      ],
      ],
      'eForms rectification' => ['eforms_rectification', [
        'noticeId' => '26-87335',
        'noticeType' => 'Rectificatif',
        'cpvCodes' => ['72267000'],
      ],
      ],
      'eForms award result' => ['eforms_award', [
        'noticeId' => '26-96683',
        'noticeType' => "Avis d'attribution",
        'buyerOrg' => 'GIE AG2R',
        'cpvCodes' => ['72000000'],
        'deadline' => NULL,
        'estimatedValue' => NULL,
      ],
      ],
      'FNSimple notice, value range' => ['fnsimple_notice', [
        'noticeId' => '26-110560',
        'noticeType' => 'Avis de marché',
        'cpvCodes' => ['72318000'],
        'departmentCodes' => ['50'],
        'deadline' => '2026-12-04T12:00:00',
        // Upper bound of the range.
        'estimatedValue' => '200000.00',
      ],
      ],
      'MAPA notice without CPV' => ['mapa_notice_no_cpv', [
        'noticeId' => '26-85375',
        'cpvCodes' => [],
        'publicationDate' => '2026-09-02',
        // No top-level deadline: delais/receptCandidatures, 12:00 Paris time.
        'deadline' => '2026-10-08T10:00:00',
      ],
      ],
      'DIVERS rectification' => ['divers_notice', [
        'noticeId' => '26-108863',
        'noticeType' => 'Rectificatif',
        'cpvCodes' => ['72262000'],
      ],
      ],
    ];
  }

  /**
   * Each format yields the expected whitelisted values.
   *
   * @param string $fixture
   *   The fixture name.
   * @param array<string, mixed> $expected
   *   Expected property values.
   */
  #[DataProvider('fixtureProvider')]
  public function testFixture(string $fixture, array $expected): void {
    $notice = (new NoticeNormalizer())->normalize(self::fixture($fixture));
    $actual = $notice->toArray();
    foreach ($expected as $property => $value) {
      $this->assertSame($value, $actual[$property], "$fixture: $property");
    }
    $this->assertNotSame('', $notice->title);
    $this->assertStringStartsWith('https://www.boamp.fr/', $notice->sourceUrl);
    $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $notice->contentHash());
  }

  /**
   * The normalized output of every fixture holds no personal data (LEG-02).
   */
  public function testNoPersonalDataInOutput(): void {
    $normalizer = new NoticeNormalizer();
    foreach (self::allFixtures() as $name => $record) {
      $this->assertStringContainsString('Jeanne Exemple', json_encode($record, JSON_UNESCAPED_UNICODE) ?: '', "$name has placeholders, so the check is meaningful.");
      $output = json_encode($normalizer->normalize($record)->toArray(), JSON_UNESCAPED_UNICODE) ?: '';
      foreach (self::$personalPlaceholders as $placeholder) {
        $this->assertStringNotContainsString($placeholder, $output, "$name output contains $placeholder");
      }
    }
  }

  /**
   * Emails and phone numbers in titles and descriptions are scrubbed.
   */
  public function testScrubsFreeText(): void {
    $record = self::fixture('fnsimple_notice');
    $record['objet'] = 'Refonte du site, renseignements au 01 23 45 67 89';
    $donnees = json_decode($record['donnees'], TRUE);
    $donnees['FNSimple']['initial']['natureMarche']['description'] = 'Questions : jean.dupont@ville-exemple.fr ou +33 6 12 34 56 78.';
    $record['donnees'] = json_encode($donnees);

    $notice = (new NoticeNormalizer())->normalize($record);
    $this->assertSame('Refonte du site, renseignements au ' . ContactScrubber::REPLACEMENT, $notice->title);
    $this->assertSame('Questions : ' . ContactScrubber::REPLACEMENT . ' ou ' . ContactScrubber::REPLACEMENT . '.', $notice->description);
  }

  /**
   * Broken records are flagged with a reason, never with their content.
   *
   * @param callable(array<string, mixed>): array<string, mixed> $break
   *   Breaks a valid record.
   * @param string $reason
   *   Expected reason code.
   * @param string|null $noticeId
   *   Expected notice ID on the exception.
   */
  #[DataProvider('brokenProvider')]
  public function testBrokenRecord(callable $break, string $reason, ?string $noticeId): void {
    try {
      (new NoticeNormalizer())->normalize($break(self::fixture('mapa_notice_no_cpv')));
      $this->fail('No exception thrown.');
    }
    catch (UnparseableNoticeException $e) {
      $this->assertSame($reason, $e->reason);
      $this->assertSame($noticeId, $e->noticeId);
      $this->assertStringNotContainsString('billetterie', $e->getMessage(), 'No notice content in the message.');
    }
  }

  /**
   * Broken variants of a valid record.
   *
   * @return array<string, array{callable, string, string|null}>
   *   Breaker, reason and notice ID.
   */
  public static function brokenProvider(): array {
    return [
      'invalid JSON' => [
        static fn (array $r): array => ['donnees' => '{"MAPA": {"initial": '] + $r,
        UnparseableNoticeException::INVALID_JSON,
        '26-85375',
      ],
      'donnees missing' => [
        static function (array $r): array {
          unset($r['donnees']);
          return $r;
        },
        UnparseableNoticeException::INVALID_JSON,
        '26-85375',
      ],
      'unknown format' => [
        static fn (array $r): array => ['donnees' => '{"AUTRE": {"x": 1}}'] + $r,
        UnparseableNoticeException::UNKNOWN_FORMAT,
        '26-85375',
      ],
      'missing notice ID' => [
        static function (array $r): array {
          unset($r['idweb']);
          return $r;
        },
        UnparseableNoticeException::MISSING_REQUIRED,
        NULL,
      ],
      'missing title' => [
        static fn (array $r): array => ['objet' => '  '] + $r,
        UnparseableNoticeException::MISSING_REQUIRED,
        '26-85375',
      ],
    ];
  }

  /**
   * A changed field changes the content hash; nothing else does.
   */
  public function testContentHash(): void {
    $normalizer = new NoticeNormalizer();
    $record = self::fixture('fnsimple_notice');
    $hash = $normalizer->normalize($record)->contentHash();
    $this->assertSame($hash, $normalizer->normalize($record)->contentHash());

    $record['objet'] .= ' (modifié)';
    $this->assertNotSame($hash, $normalizer->normalize($record)->contentHash());
  }

}
