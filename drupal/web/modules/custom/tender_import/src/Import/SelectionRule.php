<?php

declare(strict_types=1);

namespace Drupal\tender_import\Import;

use Drupal\tender_import\Normalizer\NormalizedNotice;

/**
 * Decides which fetched notices are kept (decision D-02, change request CR-01).
 *
 * The API query already limits notices to the BOAMP IT descriptors. A notice
 * is then kept when one of its CPV codes is in division 72 (IT services), or
 * when it has no CPV code at all (most MAPA notices). A notice whose CPV
 * codes are all outside division 72 is dropped.
 */
final class SelectionRule {

  public const CPV_DIVISION = '72';

  /**
   * Whether the notice is kept.
   */
  public function accepts(NormalizedNotice $notice): bool {
    if ($notice->cpvCodes === []) {
      return TRUE;
    }
    foreach ($notice->cpvCodes as $code) {
      if (str_starts_with($code, self::CPV_DIVISION)) {
        return TRUE;
      }
    }
    return FALSE;
  }

}
