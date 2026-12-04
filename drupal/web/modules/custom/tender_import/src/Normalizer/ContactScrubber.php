<?php

declare(strict_types=1);

namespace Drupal\tender_import\Normalizer;

/**
 * Removes email addresses and phone numbers from notice free text (LEG-02).
 *
 * Buyers sometimes write contact details into titles and descriptions. Names
 * inside free text cannot be detected reliably; that residual risk is
 * recorded as R-04 in the spec.
 */
final class ContactScrubber {

  public const REPLACEMENT = '[coordonnée supprimée]';

  private const EMAIL = '/[\p{L}\p{N}._%+-]+@[\p{L}\p{N}-]+(?:\.[\p{L}\p{N}-]+)+/u';

  /**
   * Phone numbers: French and international formats.
   *
   * French: 01 23 45 67 89, 01.23.45.67.89, 0123456789, +33 1 23 45 67 89,
   * 0033 1 ... and +33 (0)1 ...; other countries: numbers starting with "+".
   */
  private const PHONE = '/(?:(?:\+|00)33[\s.-]?(?:\(0\)[\s.-]?)?|\b0)[1-9](?:[\s.-]?\d{2}){4}\b|\+\d{1,3}(?:[\s.-]?\d{1,4}){3,6}\b/u';

  /**
   * Returns the text with contact details replaced.
   */
  public static function scrub(string $text): string {
    return (string) preg_replace([self::EMAIL, self::PHONE], self::REPLACEMENT, $text);
  }

}
