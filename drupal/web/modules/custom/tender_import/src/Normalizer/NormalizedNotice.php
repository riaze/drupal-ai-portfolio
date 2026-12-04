<?php

declare(strict_types=1);

namespace Drupal\tender_import\Normalizer;

/**
 * The whitelisted content of one BOAMP notice (FR-03).
 *
 * This is the only shape notice data takes once it leaves the API client:
 * queue items, the writer and the content hash all use it. It has no
 * property for contacts, award winners or any other personal data, so there
 * is nowhere to put them (LEG-02).
 */
final class NormalizedNotice {

  /**
   * Constructs a NormalizedNotice.
   *
   * @param string $noticeId
   *   BOAMP notice ID (idweb).
   * @param string $title
   *   Notice title, contact details scrubbed.
   * @param string $sourceUrl
   *   URL of the notice on boamp.fr.
   * @param string $noticeType
   *   French notice type label, e.g. "Avis de marché".
   * @param string|null $buyerOrg
   *   Name of the buying organisation.
   * @param string|null $description
   *   Plain-text description, contact details scrubbed.
   * @param list<string> $cpvCodes
   *   Eight-digit CPV codes, sorted and unique.
   * @param list<string> $departmentCodes
   *   Department codes, e.g. "77", "2A", "974".
   * @param string|null $publicationDate
   *   Publication date, Y-m-d.
   * @param string|null $deadline
   *   Response deadline, UTC, Y-m-d\TH:i:s.
   * @param string|null $estimatedValue
   *   Estimated value in euros, two decimals, e.g. "184500.00".
   */
  public function __construct(
    public readonly string $noticeId,
    public readonly string $title,
    public readonly string $sourceUrl,
    public readonly string $noticeType,
    public readonly ?string $buyerOrg = NULL,
    public readonly ?string $description = NULL,
    public readonly array $cpvCodes = [],
    public readonly array $departmentCodes = [],
    public readonly ?string $publicationDate = NULL,
    public readonly ?string $deadline = NULL,
    public readonly ?string $estimatedValue = NULL,
  ) {}

  /**
   * Returns the notice as a plain array, for queue items.
   *
   * @return array<string, mixed>
   *   The notice properties keyed by name.
   */
  public function toArray(): array {
    return get_object_vars($this);
  }

  /**
   * Rebuilds a notice from toArray() output.
   *
   * @param array<string, mixed> $data
   *   The notice properties keyed by name.
   */
  public static function fromArray(array $data): self {
    return new self(
      noticeId: (string) $data['noticeId'],
      title: (string) $data['title'],
      sourceUrl: (string) $data['sourceUrl'],
      noticeType: (string) $data['noticeType'],
      buyerOrg: $data['buyerOrg'] ?? NULL,
      description: $data['description'] ?? NULL,
      cpvCodes: array_values($data['cpvCodes'] ?? []),
      departmentCodes: array_values($data['departmentCodes'] ?? []),
      publicationDate: $data['publicationDate'] ?? NULL,
      deadline: $data['deadline'] ?? NULL,
      estimatedValue: $data['estimatedValue'] ?? NULL,
    );
  }

  /**
   * SHA-256 of the notice content: the AI cache key (FR-09).
   */
  public function contentHash(): string {
    return hash('sha256', json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
  }

}
