<?php

declare(strict_types=1);

namespace Drupal\tender_import\Normalizer;

/**
 * A BOAMP record that cannot become a NormalizedNotice.
 *
 * Carries a reason code and the notice ID only, never notice content, so it
 * is safe to log and to store (LEG-02).
 */
final class UnparseableNoticeException extends \RuntimeException {

  public const INVALID_JSON = 'invalid_json';
  public const UNKNOWN_FORMAT = 'unknown_format';
  public const MISSING_REQUIRED = 'missing_required';

  /**
   * Constructs an UnparseableNoticeException.
   *
   * @param string $reason
   *   One of the reason constants.
   * @param string|null $noticeId
   *   The notice ID when it is known.
   */
  public function __construct(
    public readonly string $reason,
    public readonly ?string $noticeId = NULL,
  ) {
    parent::__construct(sprintf('Notice %s is unparseable: %s.', $noticeId ?? '(no ID)', $reason));
  }

}
