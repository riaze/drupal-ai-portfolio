<?php

declare(strict_types=1);

namespace Drupal\tender_import\Normalizer;

/**
 * EU eForms notices (UBL, `donnees` root `EFORMS`), mostly the JOUE family.
 *
 * The body holds one document (ContractNotice, ContractAwardNotice, ...).
 */
final class EformsFormat implements NoticeFormatInterface {

  /**
   * {@inheritdoc}
   */
  public function cpvCodes(array $body): array {
    $codes = [];
    $this->collectCpv($this->document($body), $codes);
    return $codes;
  }

  /**
   * {@inheritdoc}
   */
  public function description(array $body): ?string {
    $project = $this->document($body)['cac:ProcurementProject'] ?? [];
    return is_array($project) ? $this->text($project['cbc:Description'] ?? NULL) : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function estimatedValue(array $body): ?string {
    $document = $this->document($body);
    $project = $document['cac:ProcurementProject'] ?? [];
    if (is_array($project) && ($value = $this->amount($project)) !== NULL) {
      return $value;
    }
    // No project-level value: the sum of the lot values, when every lot has
    // one in euros.
    $total = 0.0;
    $lots = $this->list($document['cac:ProcurementProjectLot'] ?? []);
    foreach ($lots as $lot) {
      $value = is_array($lot) && is_array($lot['cac:ProcurementProject'] ?? NULL) ? $this->amount($lot['cac:ProcurementProject']) : NULL;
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
    return NULL;
  }

  /**
   * Returns the single notice document below the root.
   *
   * @param array<mixed> $body
   *   The body below `EFORMS`.
   *
   * @return array<mixed>
   *   The document, or an empty array.
   */
  private function document(array $body): array {
    $document = reset($body);
    return is_array($document) ? $document : [];
  }

  /**
   * Collects every code of a classification whose list name is "cpv".
   *
   * @param array<mixed> $node
   *   The subtree to search.
   * @param list<string> $codes
   *   The codes found so far.
   */
  private function collectCpv(array $node, array &$codes): void {
    if (($node['@listName'] ?? NULL) === 'cpv' && is_string($node['#text'] ?? NULL)) {
      $codes[] = trim($node['#text']);
    }
    foreach ($node as $child) {
      if (is_array($child)) {
        $this->collectCpv($child, $codes);
      }
    }
  }

  /**
   * Returns the estimated amount of a procurement project in euros.
   *
   * @param array<mixed> $project
   *   A cac:ProcurementProject element.
   */
  private function amount(array $project): ?string {
    $amount = $project['cac:RequestedTenderTotal']['cbc:EstimatedOverallContractAmount'] ?? NULL;
    if (!is_array($amount) || ($amount['@currencyID'] ?? 'EUR') !== 'EUR') {
      return NULL;
    }
    $value = $amount['#text'] ?? NULL;
    return is_string($value) && is_numeric($value) ? $value : NULL;
  }

  /**
   * Returns the text of a possibly multilingual element, French first.
   *
   * @param mixed $element
   *   A string, a {"@languageID", "#text"} map or a list of those.
   */
  private function text(mixed $element): ?string {
    if (is_string($element)) {
      return $element;
    }
    $variants = $this->list($element);
    foreach ($variants as $variant) {
      if (is_array($variant) && ($variant['@languageID'] ?? NULL) === 'FRA' && is_string($variant['#text'] ?? NULL)) {
        return $variant['#text'];
      }
    }
    $first = $variants[0] ?? NULL;
    return is_array($first) && is_string($first['#text'] ?? NULL) ? $first['#text'] : NULL;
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
