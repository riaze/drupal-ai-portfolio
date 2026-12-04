<?php

declare(strict_types=1);

namespace Drupal\tender_core;

/**
 * Days left before a tender deadline, counted in calendar days.
 *
 * Days are counted in the site time zone, so a deadline today at 17:00 is
 * "today" for the whole day. Rendered badges carry CACHE_TAG, which cron
 * invalidates once per day (see TenderCoreHooks::cron()).
 */
final class Deadline {

  public const CACHE_TAG = 'tender_deadlines';

  public const CLOSED = 'closed';
  public const SOON = 'soon';
  public const OPEN = 'open';

  /**
   * A deadline at most this many days away is "soon".
   */
  public const SOON_DAYS = 7;

  /**
   * Calendar days from $now to $deadline: 0 today, negative when past.
   */
  public static function daysLeft(\DateTimeInterface $deadline, \DateTimeInterface $now, \DateTimeZone $timezone): int {
    $day = static fn (\DateTimeInterface $date): \DateTimeImmutable => \DateTimeImmutable::createFromInterface($date)
      ->setTimezone($timezone)
      ->setTime(0, 0);
    return (int) $day($now)->diff($day($deadline))->format('%r%a');
  }

  /**
   * Returns CLOSED, SOON or OPEN for a number of days left.
   */
  public static function state(int $daysLeft): string {
    return match (TRUE) {
      $daysLeft < 0 => self::CLOSED,
      $daysLeft <= self::SOON_DAYS => self::SOON,
      default => self::OPEN,
    };
  }

}
