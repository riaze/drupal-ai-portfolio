<?php

declare(strict_types=1);

namespace Drupal\tender_import\Normalizer;

/**
 * Reads the whitelisted values that only exist inside `donnees`.
 *
 * One implementation per notice format. Implementations read named paths
 * only; they never copy a subtree, so contact blocks are never touched.
 */
interface NoticeFormatInterface {

  /**
   * Returns the eight-digit CPV codes of the notice.
   *
   * @param array<mixed> $body
   *   The decoded notice below its format root key.
   *
   * @return list<string>
   *   CPV codes, possibly with duplicates.
   */
  public function cpvCodes(array $body): array;

  /**
   * Returns the raw description text, or NULL.
   *
   * @param array<mixed> $body
   *   The decoded notice below its format root key.
   */
  public function description(array $body): ?string;

  /**
   * Returns the estimated value in euros as a numeric string, or NULL.
   *
   * @param array<mixed> $body
   *   The decoded notice below its format root key.
   */
  public function estimatedValue(array $body): ?string;

  /**
   * Returns a deadline when the top-level field is empty, or NULL.
   *
   * @param array<mixed> $body
   *   The decoded notice below its format root key.
   *
   * @return string|null
   *   A date-time string in French local time, without a time zone.
   */
  public function deadline(array $body): ?string;

}
