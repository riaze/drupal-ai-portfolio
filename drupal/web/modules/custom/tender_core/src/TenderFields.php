<?php

declare(strict_types=1);

namespace Drupal\tender_core;

/**
 * Machine names of the tender data model.
 *
 * Other modules use these constants instead of string literals, so a rename
 * fails loudly in PHPStan instead of silently at runtime. The configuration
 * itself lives in config/sync.
 */
final class TenderFields {

  /**
   * The tender node bundle.
   */
  public const BUNDLE = 'tender';

  /**
   * Vocabularies referenced by tenders.
   */
  public const VOCABULARY_CPV = 'cpv';
  public const VOCABULARY_DEPARTMENT = 'department';
  public const VOCABULARY_NOTICE_TYPE = 'notice_type';

  /**
   * Code fields on the taxonomy terms.
   */
  public const CPV_CODE = 'field_cpv_code';
  public const DEPARTMENT_CODE = 'field_department_code';

  /**
   * BOAMP fields (whitelisted at import, never personal data).
   */
  public const TITLE = 'title';
  public const NOTICE_ID = 'field_notice_id';
  public const DESCRIPTION = 'field_description';
  public const BUYER_ORG = 'field_buyer_org';
  public const CPV = 'field_cpv';
  public const DEPARTMENT = 'field_department';
  public const NOTICE_TYPE = 'field_notice_type';
  public const PUBLICATION_DATE = 'field_publication_date';
  public const DEADLINE = 'field_deadline';
  public const ESTIMATED_VALUE = 'field_estimated_value';
  public const SOURCE_URL = 'field_source_url';

  /**
   * Computed field: hash of the source content, the AI cache key.
   */
  public const CONTENT_HASH = 'field_content_hash';

  /**
   * AI enrichment fields.
   */
  public const AI_STATUS = 'field_ai_status';
  public const AI_SUMMARY = 'field_ai_summary';
  public const AI_TECHNOLOGIES = 'field_ai_technologies';
  public const AI_DRUPAL_RELEVANT = 'field_ai_drupal_relevant';
  public const AI_MODEL = 'field_ai_model';
  public const AI_RUN_AT = 'field_ai_run_at';

  /**
   * Values of the AI status field.
   */
  public const AI_STATUS_PENDING = 'pending';
  public const AI_STATUS_DONE = 'done';
  public const AI_STATUS_FAILED = 'failed';

  /**
   * Fit score fields (plain PHP, Phase 4).
   */
  public const FIT_SCORE = 'field_fit_score';
  public const FIT_REASON = 'field_fit_reason';

}
