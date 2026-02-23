<?php

namespace Jesusdefreitas\QuotesPackage\Services;

use Illuminate\Support\Facades\Cache;
use Jesusdefreitas\QuotesPackage\DataTransferObjects\QuoteData;
use Jesusdefreitas\QuotesPackage\Support\BinarySearch;

class QuoteCacheManager
{
  private string $cacheKey;
  private string $cacheDriver;

  public function __construct()
  {
    $this->cacheKey = config('quotes.cache.key');
    $this->cacheDriver = config('quotes.cache.driver');
  }

  /**
   * Get all cached quotes as array.
   *
   * @return array<int, array{id: int, quote: string, author: string}>
   */
  public function all(): array
  {
    return Cache::store($this->cacheDriver)->get($this->cacheKey, []);
  }

  /**
   * Find quote by ID using binary search.
   */
  public function find(int $id): ?QuoteData
  {
    $quotes = $this->all();
    $result = BinarySearch::search($quotes, $id);

    return $result ? QuoteData::fromResponse($result) : null;
  }

  /**
   * Store quote in cache, maintaining sorted order.
   */
  public function store(QuoteData $quote): void
  {
    $quotes = $this->all();
    $quotes = BinarySearch::insertSorted($quotes, $quote->toArray());

    Cache::store($this->cacheDriver)->put($this->cacheKey, $quotes);
  }

  /**
   * Check if quote ID exists in cache.
   */
  public function has(int $id): bool
  {
    return $this->find($id) !== null;
  }

  /**
   * Get count of cached quotes.
   */
  public function count(): int
  {
    return count($this->all());
  }

  /**
   * Clear all cached quotes.
   */
  public function clear(): void
  {
    Cache::store($this->cacheDriver)->forget($this->cacheKey);
  }
}