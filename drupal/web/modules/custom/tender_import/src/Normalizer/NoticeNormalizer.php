<?php

declare(strict_types=1);

namespace Drupal\tender_import\Normalizer;

/**
 * Turns one BOAMP API record into a NormalizedNotice (FR-03, FR-04).
 *
 * Whitelist by construction: each output value is read from one named field
 * or path. Notice text is untrusted data; it is only copied, never
 * interpreted.
 */
final class NoticeNormalizer {

  /**
   * Root keys of `donnees`, mapped to the format that reads them.
   */
  private const FORMATS = [
    'EFORMS' => EformsFormat::class,
    'FNSimple' => NationalFormat::class,
    'MAPA' => NationalFormat::class,
    'DIVERS' => NationalFormat::class,
  ];

  private const TITLE_MAX = 255;
  private const BUYER_MAX = 255;
  private const DESCRIPTION_MAX = 20000;

  /**
   * Largest value a decimal(14,2) field can hold.
   */
  private const VALUE_MAX = 999999999999.99;

  /**
   * Notice type labels (taxonomy `notice_type` term names).
   */
  public const TYPE_NOTICE = 'Avis de marché';
  public const TYPE_RECTIFICATION = 'Rectificatif';
  public const TYPE_AWARD = "Avis d'attribution";
  public const TYPE_OTHER = 'Autre avis';

  /**
   * Format strategies, keyed by class name.
   *
   * @var array<class-string<\Drupal\tender_import\Normalizer\NoticeFormatInterface>, \Drupal\tender_import\Normalizer\NoticeFormatInterface>
   */
  private array $formats = [];

  /**
   * Normalizes one record from the BOAMP records endpoint.
   *
   * @param array<string, mixed> $record
   *   One item of the API `results` list.
   *
   * @throws \Drupal\tender_import\Normalizer\UnparseableNoticeException
   */
  public function normalize(array $record): NormalizedNotice {
    $noticeId = $this->string($record['idweb'] ?? NULL);
    if ($noticeId === NULL || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $noticeId)) {
      throw new UnparseableNoticeException(UnparseableNoticeException::MISSING_REQUIRED);
    }

    $raw = $record['donnees'] ?? NULL;
    if (!is_string($raw)) {
      throw new UnparseableNoticeException(UnparseableNoticeException::INVALID_JSON, $noticeId);
    }
    try {
      $data = json_decode($raw, TRUE, 512, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException) {
      throw new UnparseableNoticeException(UnparseableNoticeException::INVALID_JSON, $noticeId);
    }
    $root = is_array($data) ? array_key_first($data) : NULL;
    if (!is_string($root) || !isset(self::FORMATS[$root]) || !is_array($data[$root])) {
      throw new UnparseableNoticeException(UnparseableNoticeException::UNKNOWN_FORMAT, $noticeId);
    }
    $format = $this->format(self::FORMATS[$root]);
    $body = $data[$root];

    $title = $this->clean($record['objet'] ?? NULL, self::TITLE_MAX);
    if ($title === NULL) {
      throw new UnparseableNoticeException(UnparseableNoticeException::MISSING_REQUIRED, $noticeId);
    }

    $description = $this->clean($format->description($body), self::DESCRIPTION_MAX);
    if ($description === $title) {
      $description = NULL;
    }

    $cpvCodes = array_values(array_unique(array_filter(
      $format->cpvCodes($body),
      static fn (string $code): bool => (bool) preg_match('/^\d{8}$/', $code),
    )));
    sort($cpvCodes);

    return new NormalizedNotice(
      noticeId: $noticeId,
      title: $title,
      sourceUrl: $this->sourceUrl($record['url_avis'] ?? NULL, $noticeId),
      noticeType: $this->noticeType($record),
      buyerOrg: $this->clean($record['nomacheteur'] ?? NULL, self::BUYER_MAX),
      description: $description,
      cpvCodes: $cpvCodes,
      departmentCodes: $this->departments($record['code_departement'] ?? NULL),
      publicationDate: $this->date($record['dateparution'] ?? NULL),
      deadline: $this->dateTime($record['datelimitereponse'] ?? NULL) ?? $this->dateTime($format->deadline($body)),
      estimatedValue: $this->money($format->estimatedValue($body)),
    );
  }

  /**
   * Returns the shared instance of a format strategy.
   *
   * @param class-string<\Drupal\tender_import\Normalizer\NoticeFormatInterface> $class
   *   The format class.
   */
  private function format(string $class): NoticeFormatInterface {
    return $this->formats[$class] ??= new $class();
  }

  /**
   * Maps BOAMP state and nature to a notice type label (D-03, D-04).
   *
   * @param array<string, mixed> $record
   *   The API record.
   */
  private function noticeType(array $record): string {
    $state = $this->string($record['etat'] ?? NULL);
    $nature = $this->string($record['nature_libelle'] ?? NULL);
    return match (TRUE) {
      $state === 'RECTIFICATIF' || $nature === 'Rectificatif' => self::TYPE_RECTIFICATION,
      $nature === 'Résultat de marché' => self::TYPE_AWARD,
      $nature === 'Avis de marché' => self::TYPE_NOTICE,
      $nature !== NULL => mb_substr($nature, 0, 255),
      default => self::TYPE_OTHER,
    };
  }

  /**
   * Keeps the BOAMP URL, or rebuilds it from the notice ID.
   */
  private function sourceUrl(mixed $url, string $noticeId): string {
    if (is_string($url) && str_starts_with($url, 'https://www.boamp.fr/') && filter_var($url, FILTER_VALIDATE_URL)) {
      return $url;
    }
    return 'https://www.boamp.fr/pages/avis/?q=idweb:' . $noticeId;
  }

  /**
   * Returns valid department codes: two digits, 2A/2B, or overseas (97x).
   *
   * @return list<string>
   *   The codes, sorted and unique.
   */
  private function departments(mixed $codes): array {
    $valid = [];
    foreach (is_array($codes) ? $codes : [$codes] as $code) {
      $code = strtoupper(trim((string) (is_scalar($code) ? $code : '')));
      if (preg_match('/^\d$/', $code)) {
        $code = '0' . $code;
      }
      if (preg_match('/^(\d{2}|2A|2B|97\d)$/', $code)) {
        $valid[$code] = $code;
      }
    }
    sort($valid);
    return $valid;
  }

  /**
   * Returns a Y-m-d date, or NULL.
   */
  private function date(mixed $value): ?string {
    $value = $this->string($value);
    if ($value === NULL) {
      return NULL;
    }
    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10));
    return $date ? $date->format('Y-m-d') : NULL;
  }

  /**
   * Returns a UTC date-time in storage format, or NULL.
   *
   * Values without a time zone are French local time (Europe/Paris).
   */
  private function dateTime(mixed $value): ?string {
    $value = $this->string($value);
    if ($value === NULL) {
      return NULL;
    }
    try {
      $date = new \DateTimeImmutable($value, new \DateTimeZone('Europe/Paris'));
    }
    catch (\Exception) {
      return NULL;
    }
    return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s');
  }

  /**
   * Returns an amount with two decimals, or NULL when out of range.
   *
   * Buyers enter 0 when they give no estimate, so 0 means "unknown".
   */
  private function money(?string $value): ?string {
    if ($value === NULL || !is_numeric($value)) {
      return NULL;
    }
    $amount = (float) $value;
    return $amount > 0 && $amount <= self::VALUE_MAX ? number_format($amount, 2, '.', '') : NULL;
  }

  /**
   * Trims, scrubs contact details and truncates free text.
   */
  private function clean(mixed $value, int $max): ?string {
    $value = $this->string($value);
    if ($value === NULL) {
      return NULL;
    }
    $value = trim(ContactScrubber::scrub($value));
    return $value === '' ? NULL : mb_substr($value, 0, $max);
  }

  /**
   * Returns a non-empty string, or NULL.
   */
  private function string(mixed $value): ?string {
    return is_string($value) && trim($value) !== '' ? trim($value) : NULL;
  }

}
