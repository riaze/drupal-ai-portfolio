<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_core\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\tender_core\Deadline;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the deadline day count and badge state.
 */
#[CoversClass(Deadline::class)]
#[Group('tender_core')]
final class DeadlineTest extends UnitTestCase {

  /**
   * Days are calendar days in the site time zone, not 24-hour periods.
   */
  #[DataProvider('daysProvider')]
  public function testDaysLeft(string $deadline, string $now, int $expected): void {
    $utc = new \DateTimeZone('UTC');
    $days = Deadline::daysLeft(
      new \DateTimeImmutable($deadline, $utc),
      new \DateTimeImmutable($now, $utc),
      new \DateTimeZone('Europe/Paris'),
    );
    $this->assertSame($expected, $days);
  }

  /**
   * Deadline and "now" in UTC, expected days left.
   *
   * @return array<string, array{string, string, int}>
   *   Test cases.
   */
  public static function daysProvider(): array {
    return [
      'later today' => ['2026-12-04 16:00', '2026-12-04 08:00', 0],
      'earlier today, already passed' => ['2026-12-04 08:00', '2026-12-04 16:00', 0],
      'tomorrow, under 24 hours' => ['2026-12-05 08:00', '2026-12-04 20:00', 1],
      // 23:30 UTC on 5 December is 00:30 on 6 December in Paris.
      'Paris date, not UTC date' => ['2026-12-05 23:30', '2026-12-04 12:00', 2],
      'yesterday' => ['2026-12-03 16:00', '2026-12-04 08:00', -1],
      'across the DST change' => ['2027-04-01 10:00', '2027-03-20 10:00', 12],
    ];
  }

  /**
   * The badge state follows the days left.
   */
  public function testState(): void {
    $this->assertSame(Deadline::CLOSED, Deadline::state(-1));
    $this->assertSame(Deadline::SOON, Deadline::state(0));
    $this->assertSame(Deadline::SOON, Deadline::state(Deadline::SOON_DAYS));
    $this->assertSame(Deadline::OPEN, Deadline::state(Deadline::SOON_DAYS + 1));
  }

}
