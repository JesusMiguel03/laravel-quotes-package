<?php

namespace Jesusdefreitas\QuotesPackage\Contracts;

use Jesusdefreitas\QuotesPackage\DataTransferObjects\QuoteData;

interface QuoteRepositoryInterface
{
  /**
   * Get quote by ID using binary search on cache.
   *
   * @throws \Jesusdefreitas\QuotesPackage\Exceptions\RateLimitExceededException
   */
  public function getById(int $id): QuoteData;

  /**
   * Get random quote from API.
   *
   * @throws \Jesusdefreitas\QuotesPackage\Exceptions\RateLimitExceededException
   */
  public function getRandom(): QuoteData;

  /**
   * Get all cached quotes.
   *
   * @return array<int, array{id: int, quote: string, author: string}>
   */
  public function all(): array;

  /**
   * Get paginated quotes.
   */
  public function paginate(int $page = 1, int $perPage = 10): array;
}