<?php

declare(strict_types=1);

namespace Drupal\tenderpilot\Hook;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Language\LanguageManager;
use Drupal\node\NodeInterface;

/**
 * Hook implementations for the TenderPilot theme.
 */
final class TenderPilotThemeHooks {

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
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
    if (!$node instanceof NodeInterface || $variables['view_mode'] !== 'teaser') {
      return;
    }
    $variables['description'] = $node->hasField('body') && !$node->get('body')->isEmpty()
      ? $node->get('body')->summary
      : NULL;
    $variables['heading_level'] = $variables['elements']['#tenderpilot_heading_level'] ?? 2;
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
