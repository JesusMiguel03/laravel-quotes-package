<?php

namespace Jesusdefreitas\QuotesPackage\Http\Middleware;

use Saloon\Http\PendingRequest;
use Jesusdefreitas\QuotesPackage\Exceptions\RateLimitExceededException;
use Illuminate\Support\Facades\Cache;

class RateLimitMiddleware
{
  private int $requestLimit;
  private int $timeWindow;
  private string $cacheKey;

  public function __construct()
  {
    $this->requestLimit = config('quotes.rate_limit.request_limit', 1);
    $this->timeWindow = config('quotes.rate_limit.time_window', 60);
    $this->cacheKey = config('quotes.cache.rate_limit_key', 'quotes:rate_limit');
  }

  /**
   * Handle the request
   */
  public function __invoke(PendingRequest $pendingRequest): void
  {
    $this->checkRateLimit();
  }

  /**
   * Check if rate limit is exceeded
   *
   * @throws RateLimitExceededException
   */
  private function checkRateLimit(): void
  {
    $currentWindow = $this->getCurrentWindow();
    $key = "{$this->cacheKey}:{$currentWindow}";
    $cacheStore = Cache::store(config('quotes.cache.driver', 'array'));

    $hits = $cacheStore->get($key, 0);

    if ($hits >= $this->requestLimit) {
      $retryAfter = $this->timeWindow - (time() % $this->timeWindow);
      throw new RateLimitExceededException($retryAfter);
    }

    // Increment counter
    if (!$cacheStore->add($key, 1, $this->timeWindow)) {
      $cacheStore->increment($key);
    }
  }

  private function getCurrentWindow(): int
  {
    return (int) (time() / $this->timeWindow);
  }
}