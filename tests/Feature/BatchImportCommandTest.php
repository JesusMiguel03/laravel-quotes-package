<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Jesusdefreitas\QuotesPackage\DataTransferObjects\QuoteData;
use Jesusdefreitas\QuotesPackage\Exceptions\RateLimitExceededException;
use Jesusdefreitas\QuotesPackage\Providers\QuoteServiceProvider;
use Jesusdefreitas\QuotesPackage\Services\QuoteCacheManager;
use Jesusdefreitas\QuotesPackage\Services\QuoteService;
use Mockery as m;

uses(RefreshDatabase::class);

beforeEach(function () {
  $this->app->register(QuoteServiceProvider::class);
  
  $this->quoteService = m::mock(QuoteService::class);
  $this->cacheManager = m::mock(QuoteCacheManager::class);

  app()->instance(QuoteService::class, $this->quoteService);
  app()->instance(QuoteCacheManager::class, $this->cacheManager);
});

afterEach(function () {
  m::close();
});

it('imports unique quotes successfully', function () {
  // Create proper QuoteData DTOs instead of stdClass
  $quote1 = new QuoteData(id: 1, quote: 'Quote 1', author: 'Author 1');
  $quote2 = new QuoteData(id: 2, quote: 'Quote 2', author: 'Author 2');

  $this->quoteService->shouldReceive('fetchRandom')
    ->times(2)
    ->andReturn($quote1, $quote2);

  $this->cacheManager->shouldReceive('has')
    ->andReturn(false);
  $this->cacheManager->shouldReceive('store')
    ->times(2);

  $this->artisan('quotes:batch-import', ['count' => 2])
    ->expectsOutputToContain('Successfully imported 2 unique quotes!')
    ->assertSuccessful();
});

it('skips duplicate quotes from cache', function () {
  $quote = new QuoteData(id: 1, quote: 'Quote 1', author: 'Author 1');

  // Allow up to 10 calls (maxAttempts = 1 * 10) since duplicates cause retries
  $this->quoteService->shouldReceive('fetchRandom')
    ->times(10) // maxAttempts limit
    ->andReturn($quote);

  // All quotes are duplicates
  $this->cacheManager->shouldReceive('has')
    ->with(1)
    ->andReturn(true);

  $this->cacheManager->shouldReceive('store')
    ->never();

  $this->artisan('quotes:batch-import', ['count' => 1])
    ->expectsOutputToContain('Only imported 0/1 quotes')
    ->assertSuccessful();
});

it('handles rate limit exception and retries', function () {
  $quote = new QuoteData(id: 1, quote: 'Quote 1', author: 'Author 1');

  $this->quoteService->shouldReceive('fetchRandom')
    ->twice()
    ->andReturnUsing(function () use ($quote) {
      static $count = 0;
      $count++;
      if ($count === 1) {
        throw new RateLimitExceededException(2);
      }
      return $quote;
    });

  $this->cacheManager->shouldReceive('has')->andReturn(false);
  $this->cacheManager->shouldReceive('store');

  $this->artisan('quotes:batch-import', ['count' => 1])
    ->expectsOutputToContain('Limit hit, waiting 2s')
    ->expectsOutputToContain('Successfully imported 1 unique quotes!')
    ->assertSuccessful();
});

it('fails with invalid count', function (int $count) {
  $this->artisan('quotes:batch-import', ['count' => $count])
    ->expectsOutput('Count must be a positive integer.')
    ->assertFailed();
})->with([0, -1, -5]);

it('skips duplicate quotes from cache and fetches new one', function () {
  $duplicateQuote = new QuoteData(id: 1, quote: 'Quote 1', author: 'Author 1');
  $newQuote = new QuoteData(id: 2, quote: 'Quote 2', author: 'Author 2');

  // First call returns duplicate, second returns new
  $this->quoteService->shouldReceive('fetchRandom')
    ->twice()
    ->andReturn($duplicateQuote, $newQuote);

  // First is duplicate, second is not
  $this->cacheManager->shouldReceive('has')
    ->with(1)
    ->once()
    ->andReturn(true);

  $this->cacheManager->shouldReceive('has')
    ->with(2)
    ->once()
    ->andReturn(false);

  $this->cacheManager->shouldReceive('store')
    ->once()
    ->with($newQuote);

  $this->artisan('quotes:batch-import', ['count' => 1])
    ->expectsOutputToContain('Successfully imported 1 unique quotes!')
    ->assertSuccessful();
});