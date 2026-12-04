<?php

declare(strict_types=1);

namespace Drupal\tender_import\Import;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\NodeInterface;
use Drupal\tender_core\TenderFields;
use Drupal\tender_import\Normalizer\NormalizedNotice;

/**
 * Creates or updates the Tender node of a notice, keyed by notice ID.
 *
 * Idempotent: an unchanged notice (same content hash) is not saved again, so
 * a re-run creates no duplicate and costs no write. A changed notice goes
 * back to AI status "pending" so it is enriched again (FR-09).
 */
final class TenderWriter implements TenderWriterInterface {

  public const CREATED = 'created';
  public const UPDATED = 'updated';
  public const UNCHANGED = 'unchanged';

  /**
   * Term IDs already resolved in this request, keyed by "vid:key".
   *
   * @var array<string, int>
   */
  private array $termIds = [];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function write(NormalizedNotice $notice): string {
    $hash = $notice->contentHash();
    $node = $this->load($notice->noticeId);
    if ($node && $node->get(TenderFields::CONTENT_HASH)->value === $hash) {
      return self::UNCHANGED;
    }

    $result = $node ? self::UPDATED : self::CREATED;
    // The language comes from the tender content-language settings (site
    // default, French): not hard-coded here.
    $node ??= $this->entityTypeManager->getStorage('node')->create([
      'type' => TenderFields::BUNDLE,
      'status' => NodeInterface::PUBLISHED,
    ]);
    assert($node instanceof NodeInterface);

    $node->setTitle($notice->title);
    $node->set(TenderFields::NOTICE_ID, $notice->noticeId);
    $node->set(TenderFields::DESCRIPTION, $notice->description === NULL ? NULL : [
      'value' => $notice->description,
      'format' => 'plain_text',
    ]);
    $node->set(TenderFields::BUYER_ORG, $notice->buyerOrg);
    $node->set(TenderFields::CPV, $this->terms(TenderFields::VOCABULARY_CPV, TenderFields::CPV_CODE, $notice->cpvCodes, static fn (string $code): string => $code));
    $node->set(TenderFields::DEPARTMENT, $this->terms(TenderFields::VOCABULARY_DEPARTMENT, TenderFields::DEPARTMENT_CODE, $notice->departmentCodes, DepartmentNames::label(...)));
    $node->set(TenderFields::NOTICE_TYPE, $this->terms(TenderFields::VOCABULARY_NOTICE_TYPE, NULL, [$notice->noticeType], static fn (string $name): string => $name));
    $node->set(TenderFields::PUBLICATION_DATE, $notice->publicationDate);
    $node->set(TenderFields::DEADLINE, $notice->deadline);
    $node->set(TenderFields::ESTIMATED_VALUE, $notice->estimatedValue);
    $node->set(TenderFields::SOURCE_URL, ['uri' => $notice->sourceUrl]);
    $node->set(TenderFields::CONTENT_HASH, $hash);
    $node->set(TenderFields::AI_STATUS, TenderFields::AI_STATUS_PENDING);
    $node->save();

    return $result;
  }

  /**
   * Loads the tender of a notice ID.
   */
  private function load(string $noticeId): ?NodeInterface {
    $storage = $this->entityTypeManager->getStorage('node');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', TenderFields::BUNDLE)
      ->condition(TenderFields::NOTICE_ID, $noticeId)
      ->range(0, 1)
      ->execute();
    $node = $ids ? $storage->load(reset($ids)) : NULL;
    return $node instanceof NodeInterface ? $node : NULL;
  }

  /**
   * Returns term references, creating missing terms.
   *
   * @param string $vid
   *   The vocabulary.
   * @param string|null $codeField
   *   The code field to match on, or NULL to match on the term name.
   * @param list<string> $keys
   *   Codes (or names when there is no code field).
   * @param callable(string): string $label
   *   Builds the term name of a new term from its key.
   *
   * @return list<array{target_id: int}>
   *   Field values.
   */
  private function terms(string $vid, ?string $codeField, array $keys, callable $label): array {
    $values = [];
    foreach ($keys as $key) {
      $values[] = ['target_id' => $this->termIds["$vid:$key"] ??= $this->termId($vid, $codeField, $key, $label($key))];
    }
    return $values;
  }

  /**
   * Finds or creates one term.
   */
  private function termId(string $vid, ?string $codeField, string $key, string $name): int {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('vid', $vid)
      ->condition($codeField ?? 'name', $key)
      ->range(0, 1)
      ->execute();
    if ($ids) {
      return (int) reset($ids);
    }
    $values = ['vid' => $vid, 'name' => $name];
    if ($codeField !== NULL) {
      $values[$codeField] = $key;
    }
    $term = $storage->create($values);
    $term->save();
    return (int) $term->id();
  }

}
