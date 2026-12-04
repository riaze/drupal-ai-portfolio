<?php

declare(strict_types=1);

namespace Drupal\tender_import\Import;

use Drupal\tender_import\Normalizer\NormalizedNotice;

/**
 * Writes a normalized notice to its Tender node.
 */
interface TenderWriterInterface {

  /**
   * Writes the notice and returns a TenderWriter result constant.
   *
   * @return string
   *   TenderWriter::CREATED, TenderWriter::UPDATED or TenderWriter::UNCHANGED.
   */
  public function write(NormalizedNotice $notice): string;

}
