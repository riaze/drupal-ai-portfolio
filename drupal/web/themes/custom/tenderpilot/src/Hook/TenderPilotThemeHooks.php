<?php

declare(strict_types=1);

namespace Drupal\tenderpilot\Hook;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Language\LanguageManager;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItem;
use Drupal\node\NodeInterface;
use Drupal\tender_core\Deadline;
use Drupal\tender_core\TenderFields;

/**
 * Hook implementations for the TenderPilot theme.
 */
final class TenderPilotThemeHooks {

  use StringTranslationTrait;

  /**
   * Views whose output depends on today's date.
   */
  private const DATED_VIEWS = ['tenders'];

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly TimeInterface $time,
  ) {}

  /**
   * Implements hook_preprocess_HOOK() for html.html.twig.
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(array &$variables): void {
    if (!empty($variables['is_front'])) {
      $variables['attributes']['class'][] = 'path-frontpage';
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for page.html.twig.
   */
  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    $config = $this->configFactory->get('system.site');
    $variables['site_name'] = $config->get('name');
    $variables['copyright_year'] = date('Y');
    $variables['#cache']['tags'] = Cache::mergeTags($variables['#cache']['tags'] ?? [], $config->getCacheTags());
    $variables['#cache']['contexts'] = Cache::mergeContexts($variables['#cache']['contexts'] ?? [], ['languages:language_interface']);
  }

  /**
   * Implements hook_preprocess_HOOK() for links--language-block.html.twig.
   *
   * Each language is named in its own language ("Français", "English") and
   * carries lang/hreflang attributes so screen readers pronounce it correctly.
   */
  #[Hook('preprocess_links__language_block')]
  public function preprocessLanguageLinks(array &$variables): void {
    $names = LanguageManager::getStandardLanguageList();
    foreach ($variables['links'] as $langcode => &$link) {
      if (!isset($link['link']) || !is_string($langcode)) {
        continue;
      }
      $link['link']['#title'] = $names[$langcode][1] ?? $langcode;
      $link['link']['#options']['attributes']['lang'] = $langcode;
      $link['link']['#options']['attributes']['hreflang'] = $langcode;
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for node templates.
   */
  #[Hook('preprocess_node')]
  public function preprocessNode(array &$variables): void {
    $node = $variables['node'] ?? NULL;
    if (!$node instanceof NodeInterface) {
      return;
    }
    if ($node->bundle() === TenderFields::BUNDLE) {
      $this->addDeadline($variables, $node);
    }
    if ($variables['view_mode'] !== 'teaser') {
      return;
    }
    $variables['description'] = $node->hasField('body') && !$node->get('body')->isEmpty()
      ? $node->get('body')->summary
      : NULL;
    $variables['heading_level'] = $variables['elements']['#tenderpilot_heading_level'] ?? 2;
  }

  /**
   * Adds the deadline badge of a tender: state, days left and label.
   *
   * The badge changes with the date, so it carries the deadline cache tag
   * that cron invalidates once per day.
   *
   * @param array<string, mixed> $variables
   *   The node template variables.
   * @param \Drupal\node\NodeInterface $node
   *   The tender.
   */
  private function addDeadline(array &$variables, NodeInterface $node): void {
    $variables['#cache']['tags'] = Cache::mergeTags($variables['#cache']['tags'] ?? [], [Deadline::CACHE_TAG]);
    $item = $node->get(TenderFields::DEADLINE)->first();
    $date = $item instanceof DateTimeItem ? $item->get('date')->getValue() : NULL;
    if (!$date instanceof DrupalDateTime) {
      return;
    }
    $timezone = (string) $this->configFactory->get('system.date')->get('timezone.default') ?: 'UTC';
    $now = new \DateTimeImmutable('@' . $this->time->getRequestTime());
    $days = Deadline::daysLeft($date->getPhpDateTime(), $now, new \DateTimeZone($timezone));
    $state = Deadline::state($days);
    $variables['deadline'] = [
      'state' => $state,
      'days' => $days,
      'label' => match (TRUE) {
        $state === Deadline::CLOSED => $this->t('Closed'),
        $days === 0 => $this->t('Closes today'),
        default => $this->formatPlural($days, '1 day left', '@count days left'),
      },
    ];
  }

  /**
   * Implements hook_preprocess_HOOK() for views-view.html.twig.
   *
   * A listing filtered on today's date must also expire with the day, even
   * when it has no rows to carry the tag.
   */
  #[Hook('preprocess_views_view')]
  public function preprocessViewsView(array &$variables): void {
    if (in_array($variables['view']->id(), self::DATED_VIEWS, TRUE)) {
      $variables['#cache']['tags'] = Cache::mergeTags($variables['#cache']['tags'] ?? [], [Deadline::CACHE_TAG]);
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for views-view-unformatted.html.twig.
   *
   * Cards are <h2> on listing pages and <h3> inside front page sections, whose
   * block title is the <h2>. The level is part of the render cache keys.
   */
  #[Hook('preprocess_views_view_unformatted')]
  public function preprocessViewsUnformatted(array &$variables): void {
    $level = $variables['view']->display_handler->getPluginId() === 'block' ? 3 : 2;
    foreach ($variables['rows'] as &$row) {
      if (isset($row['content']['#node'])) {
        $row['content']['#tenderpilot_heading_level'] = $level;
        $row['content']['#cache']['keys'][] = 'h' . $level;
      }
    }
  }

}
