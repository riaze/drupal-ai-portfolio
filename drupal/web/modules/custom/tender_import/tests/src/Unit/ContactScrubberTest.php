<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_import\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\tender_import\Normalizer\ContactScrubber;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Contact details are removed from free text; other numbers are kept.
 */
#[CoversClass(ContactScrubber::class)]
#[Group('tender_import')]
final class ContactScrubberTest extends UnitTestCase {

  /**
   * Input text and expected output.
   *
   * @return array<string, array{string, string}>
   *   Text before and after scrubbing.
   */
  public static function cases(): array {
    $r = ContactScrubber::REPLACEMENT;
    return [
      'email' => ['Écrire à marches@ville-exemple.fr.', "Écrire à $r."],
      'accented email' => ['Contact : élodie.martin@mairie.fr', "Contact : $r"],
      'phone with spaces' => ['Tél. 01 23 45 67 89', "Tél. $r"],
      'phone with dots' => ['Tél. 04.56.78.90.12', "Tél. $r"],
      'phone without separators' => ['Tél. 0612345678', "Tél. $r"],
      'phone +33' => ['Tél. +33 6 12 34 56 78', "Tél. $r"],
      'phone 0033' => ['Tél. 0033 1 23 45 67 89', "Tél. $r"],
      'phone +33 (0)' => ['Tél. +33 (0)1 23 45 67 89', "Tél. $r"],
      'foreign phone' => ['Tél. +32 2 123 45 67', "Tél. $r"],
      'amount kept' => ['Montant : 1 250 000 euros HT', 'Montant : 1 250 000 euros HT'],
      'SIRET kept' => ['SIRET 21330063500017', 'SIRET 21330063500017'],
      'CPV kept' => ['CPV 72000000-5', 'CPV 72000000-5'],
      'date kept' => ['Remise le 04/12/2026 à 12:00', 'Remise le 04/12/2026 à 12:00'],
      'URL kept' => ['Voir https://www.boamp.fr/avis/26-110560', 'Voir https://www.boamp.fr/avis/26-110560'],
    ];
  }

  /**
   * Scrubbing removes contact details and leaves other text untouched.
   */
  #[DataProvider('cases')]
  public function testScrub(string $input, string $expected): void {
    $this->assertSame($expected, ContactScrubber::scrub($input));
  }

}
