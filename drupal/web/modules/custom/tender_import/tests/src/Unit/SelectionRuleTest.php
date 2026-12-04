<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_import\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\tender_import\Import\SelectionRule;
use Drupal\tender_import\Normalizer\NormalizedNotice;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Decision D-02: which notices are kept.
 */
#[CoversClass(SelectionRule::class)]
#[Group('tender_import')]
final class SelectionRuleTest extends UnitTestCase {

  /**
   * CPV codes and the expected decision.
   *
   * @return array<string, array{list<string>, bool}>
   *   CPV codes and whether the notice is kept.
   */
  public static function cases(): array {
    return [
      'main CPV in division 72' => [['72000000'], TRUE],
      '72 only in an additional or lot CPV' => [['48000000', '72260000'], TRUE],
      'no CPV at all (MAPA)' => [[], TRUE],
      'CPV 48 only (software packages)' => [['48440000'], FALSE],
      'CPV 50 only (IT maintenance)' => [['50312000'], FALSE],
      'division 07 is not 72' => [['07200000'], FALSE],
    ];
  }

  /**
   * The rule keeps CPV 72 and CPV-less notices, drops the rest.
   *
   * @param list<string> $cpvCodes
   *   CPV codes of the notice.
   * @param bool $kept
   *   Expected decision.
   */
  #[DataProvider('cases')]
  public function testAccepts(array $cpvCodes, bool $kept): void {
    $notice = new NormalizedNotice('26-1', 'Titre', 'https://www.boamp.fr/', 'Avis de marché', cpvCodes: $cpvCodes);
    $this->assertSame($kept, (new SelectionRule())->accepts($notice));
  }

}
