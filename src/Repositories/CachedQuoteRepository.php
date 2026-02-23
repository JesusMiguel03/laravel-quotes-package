<?php

namespace Jesusdefreitas\QuotesPackage\Repositories;

use Jesusdefreitas\QuotesPackage\Contracts\QuoteRepositoryInterface;
use Jesusdefreitas\QuotesPackage\DataTransferObjects\QuoteData;
use Jesusdefreitas\QuotesPackage\Services\QuoteCacheManager;
use Jesusdefreitas\QuotesPackage\Services\QuoteService;

class CachedQuoteRepository implements QuoteRepositoryInterface
{
  public function __construct(
    private QuoteService $apiService,
    private QuoteCacheManager $cacheManager
  ) {
  }

  /**
   * Get quote by ID. Uses binary search on cache, fetches from API if not found.
   *
   * @throws \Jesusdefreitas\QuotesPackage\Exceptions\RateLimitExceededException
   */
  public function getById(int $id): QuoteData
  {
    $cached = $this->cacheManager->find($id);

    if ($cached) {
      return $cached;
    }

    $quote = $this->apiService->fetchById($id);

    $this->cacheManager->store($quote);

    return $quote;
  }

  public function getRandom(): QuoteData
  {
    return $this->apiService->fetchRandom();
  }

  public function all(): array
  {
    return $this->cacheManager->all();
  }

  public function paginate(int $page = 1, int $perPage = 10): array
  {
    $quotes = $this->cacheManager->all();

    if (empty($quotes)) {
      $this->populateCacheFromApi();
      $quotes = $this->cacheManager->all();
    }

    $total = count($quotes);

    $offset = ($page - 1) * $perPage;
    $items = array_slice($quotes, $offset, $perPage);

    return [
      'data' => array_map(fn($q) => QuoteData::fromResponse($q), $items),
      'current_page' => $page,
      'per_page' => $perPage,
      'total' => $total,
      'last_page' => (int) ceil($total / $perPage),
    ];
  }

  private function populateCacheFromApi(): void
  {
    for ($i = 0; $i < 10; $i++) {
      try {
        $quote = $this->apiService->fetchRandom();
        if (!$this->cacheManager->has($quote->id)) {
          $this->cacheManager->store($quote);
        }
      } catch (\Jesusdefreitas\QuotesPackage\Exceptions\RateLimitExceededException $e) {
        break;
      }
    }
  }
}