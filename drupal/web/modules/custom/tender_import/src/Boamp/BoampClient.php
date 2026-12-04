<?php

declare(strict_types=1);

namespace Drupal\tender_import\Boamp;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Reads notices from the BOAMP open-data API (DILA, Licence Ouverte 2.0).
 *
 * Public Opendatasoft endpoint, no key. Requests are paged and spaced out to
 * respect the service (LEG-06); nothing identifying the site owner is sent.
 */
final class BoampClient {

  public const USER_AGENT = 'TenderPilot/1.0 (open-data reuse)';

  /**
   * Opendatasoft refuses offset + limit above this value.
   */
  private const MAX_WINDOW = 10000;

  public function __construct(
    private readonly ClientInterface $httpClient,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly TimeInterface $time,
  ) {}

  /**
   * Yields raw records published in the last $days days.
   *
   * @param int $days
   *   Publication window in days.
   * @param int|null $max
   *   Maximum number of records, or NULL for the configured maximum.
   *
   * @return \Generator<int, array<string, mixed>>
   *   API records, in notice ID order.
   *
   * @throws \Drupal\tender_import\Boamp\BoampApiException
   */
  public function fetch(int $days, ?int $max = NULL): \Generator {
    $config = $this->configFactory->get('tender_import.settings');
    $pageSize = max(1, min(100, (int) $config->get('page_size')));
    $max = min($max ?? (int) $config->get('max_notices'), self::MAX_WINDOW);
    $delay = max(0, (int) $config->get('request_delay_ms'));

    $offset = 0;
    while ($offset < $max) {
      if ($offset > 0 && $delay > 0) {
        usleep($delay * 1000);
      }
      $page = $this->request($this->query($days, min($pageSize, $max - $offset), $offset));
      $results = $page['results'] ?? NULL;
      if (!is_array($results) || $results === []) {
        return;
      }
      foreach ($results as $record) {
        if (is_array($record)) {
          yield $record;
        }
      }
      $offset += count($results);
      if ($offset >= (int) ($page['total_count'] ?? 0)) {
        return;
      }
    }
  }

  /**
   * Builds the query string of one page.
   *
   * @return array<string, string|int>
   *   Query parameters.
   */
  public function query(int $days, int $limit, int $offset): array {
    $codes = array_filter(
      (array) $this->configFactory->get('tender_import.settings')->get('descriptor_codes'),
      static fn ($code): bool => is_string($code) && preg_match('/^\d+$/', $code) === 1,
    );
    $since = date('Y-m-d', $this->time->getRequestTime() - max(1, $days) * 86400);
    $where = sprintf("dateparution >= date'%s'", $since);
    if ($codes) {
      $where .= sprintf(" and descripteur_code in ('%s')", implode("','", $codes));
    }
    return [
      'where' => $where,
      'order_by' => 'idweb',
      'limit' => $limit,
      'offset' => $offset,
    ];
  }

  /**
   * Sends one request and decodes the JSON answer.
   *
   * @param array<string, string|int> $query
   *   Query parameters.
   *
   * @return array<string, mixed>
   *   The decoded page.
   */
  private function request(array $query): array {
    $config = $this->configFactory->get('tender_import.settings');
    try {
      $response = $this->httpClient->request('GET', (string) $config->get('api_url'), [
        'query' => $query,
        'timeout' => max(1, (int) $config->get('timeout')),
        'headers' => ['User-Agent' => self::USER_AGENT, 'Accept' => 'application/json'],
      ]);
      $page = json_decode((string) $response->getBody(), TRUE, 512, JSON_THROW_ON_ERROR);
    }
    catch (GuzzleException | \JsonException $e) {
      throw new BoampApiException('BOAMP API request failed: ' . $e->getMessage(), 0, $e);
    }
    if (!is_array($page)) {
      throw new BoampApiException('BOAMP API returned an unexpected answer.');
    }
    return $page;
  }

}
