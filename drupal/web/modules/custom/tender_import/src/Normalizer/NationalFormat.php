<?php

declare(strict_types=1);

namespace Drupal\tender_import\Normalizer;

/**
 * French national notice schemas: `FNSimple`, `MAPA` and `DIVERS`.
 *
 * The body holds an `organisme` block (contacts, never read) and one section
 * named after the notice kind: `initial`, `rectificatif` or `attribution`.
 */
final class NationalFormat implements NoticeFormatInterface {

  /**
   * Description paths inside the section, most specific first.
   */
  private const DESCRIPTION_PATHS = [
    ['natureMarche', 'description'],
    ['description', 'objet'],
    ['caracteristiques', 'principales'],
    ['descriptionReduite', 'objet'],
    ['description', 'descriptionMarche', 'objet'],
  ];

  /**
   * Deadline paths inside the section.
   */
  private const DEADLINE_PATHS = [
    ['procedure', 'dateReceptionOffres'],
    ['delais', 'receptOffres'],
    ['delais', 'receptCandidatures'],
  ];

  /**
   * {@inheritdoc}
   */
  public function cpvCodes(array $body): array {
    $codes = [];
    $this->collectCpv($this->section($body), FALSE, $codes);
    return $codes;
  }

  /**
   * {@inheritdoc}
   */
  public function description(array $body): ?string {
    $section = $this->section($body);
    $parts = [];
    foreach (self::DESCRIPTION_PATHS as $path) {
      $value = $this->get($section, $path);
      if (is_string($value) && trim($value) !== '') {
        $parts[] = trim($value);
      }
    }
    foreach ($this->list($this->get($section, ['lots', 'lot'])) as $lot) {
      if (is_array($lot) && is_string($lot['description'] ?? NULL) && trim($lot['description']) !== '') {
        $parts[] = trim($lot['description']);
      }
    }
    $parts = array_values(array_unique($parts));
    return $parts ? implode("\n\n", $parts) : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function estimatedValue(array $body): ?string {
    $section = $this->section($body);
    foreach ([['natureMarche', 'valeurEstimee'], ['autresInformations', 'valeurTotaleEstimee']] as $path) {
      $value = $this->value($this->get($section, $path));
      if ($value !== NULL) {
        return $value;
      }
    }
    // No overall value: the sum of the lot estimates, when every lot has one.
    $total = 0.0;
    $lots = $this->list($this->get($section, ['lots', 'lot']));
    foreach ($lots as $lot) {
      $value = is_array($lot) ? $this->value($lot['estimationValeur'] ?? NULL) : NULL;
      if ($value === NULL) {
        return NULL;
      }
      $total += (float) $value;
    }
    return $lots ? number_format($total, 2, '.', '') : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function deadline(array $body): ?string {
    $section = $this->section($body);
    foreach (self::DEADLINE_PATHS as $path) {
      $value = $this->get($section, $path);
      if (is_string($value) && $value !== '') {
        return $value;
      }
    }
    return NULL;
  }

  /**
   * Returns the notice section (initial, rectificatif, attribution...).
   *
   * @param array<mixed> $body
   *   The body below the format root.
   *
   * @return array<mixed>
   *   The first section that is not the `organisme` contact block.
   */
  private function section(array $body): array {
    foreach ($body as $key => $value) {
      if ($key !== 'organisme' && is_array($value)) {
        return $value;
      }
    }
    return [];
  }

  /**
   * Collects eight-digit codes found inside `CPV` or `codeCPV` blocks.
   *
   * @param mixed $node
   *   The subtree to search.
   * @param bool $inCpv
   *   Whether the subtree is inside a CPV block.
   * @param list<string> $codes
   *   The codes found so far.
   */
  private function collectCpv(mixed $node, bool $inCpv, array &$codes): void {
    if (is_array($node)) {
      foreach ($node as $key => $child) {
        $this->collectCpv($child, $inCpv || $key === 'CPV' || $key === 'codeCPV', $codes);
      }
    }
    elseif ($inCpv && is_string($node) && preg_match('/^\d{8}$/', trim($node))) {
      $codes[] = trim($node);
    }
  }

  /**
   * Reads an amount element: a value, or the upper bound of a range.
   *
   * @param mixed $element
   *   An element with `valeur` or `fourchette`, and an optional `@devise`.
   */
  private function value(mixed $element): ?string {
    if (!is_array($element) || ($element['@devise'] ?? 'EUR') !== 'EUR') {
      return NULL;
    }
    $value = $element['valeur'] ?? $element['fourchette']['valeurHaute'] ?? NULL;
    return is_string($value) && is_numeric($value) ? $value : NULL;
  }

  /**
   * Reads a nested key path.
   *
   * @param array<mixed> $data
   *   The data to read.
   * @param list<string> $path
   *   The keys, outermost first.
   */
  private function get(array $data, array $path): mixed {
    foreach ($path as $key) {
      if (!is_array($data) || !array_key_exists($key, $data)) {
        return NULL;
      }
      $data = $data[$key];
    }
    return $data;
  }

  /**
   * Wraps a single element in a list; the JSON conversion drops lists of one.
   *
   * @return list<mixed>
   *   The elements.
   */
  private function list(mixed $element): array {
    if (!is_array($element) || $element === []) {
      return [];
    }
    return array_is_list($element) ? $element : [$element];
  }

}
