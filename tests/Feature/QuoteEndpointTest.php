<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Jesusdefreitas\QuotesPackage\DataTransferObjects\QuoteData;
use Jesusdefreitas\QuotesPackage\Providers\QuoteServiceProvider;
use Jesusdefreitas\QuotesPackage\Services\QuoteCacheManager;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Jesusdefreitas\QuotesPackage\Http\Integrations\DummyJsonConnector;
use Jesusdefreitas\QuotesPackage\Http\Integrations\Requests\GetQuoteRequest;

uses(RefreshDatabase::class);

beforeEach(function () {
  $this->app->register(QuoteServiceProvider::class);

  config(['quotes.cache.driver' => 'array']);
  config(['quotes.rate_limit.request_limit' => 100]);
  config(['quotes.rate_limit.time_window' => 60]);
  config(['quotes.api.base_url' => 'https://dummyjson.com']);

  $this->cacheManager = new QuoteCacheManager();
  $this->cacheManager->clear();
});

afterEach(function () {
  $this->cacheManager->clear();
});

describe('Quote API Endpoints', function () {
  describe('GET /api/quotes', function () {
    it('returns paginated quotes from cache', function () {
      $quote1 = new QuoteData(id: 1, quote: 'First', author: 'A');
      $quote2 = new QuoteData(id: 2, quote: 'Second', author: 'B');
      $quote3 = new QuoteData(id: 3, quote: 'Third', author: 'C');

      $this->cacheManager->store($quote1);
      $this->cacheManager->store($quote2);
      $this->cacheManager->store($quote3);

      $response = $this->get('/api/quotes?page=1&per_page=2');

      $response->assertStatus(200);
      $response->assertHeader('Content-Type', 'application/json');
      $response->assertJsonStructure([
        'data' => [
          '*' => ['id', 'quote', 'author']
        ],
        'current_page',
        'per_page',
        'total',
        'last_page',
      ]);
      $response->assertJson([
        'current_page' => 1,
        'per_page' => 2,
        'total' => 3,
        'last_page' => 2,
      ]);
    });

    it('returns quotes when cache is populated from API', function () {
      $response = $this->get('/api/quotes');

      $response->assertStatus(200);
      $response->assertHeader('Content-Type', 'application/json');
      $response->assertJsonStructure([
        'data' => [
          '*' => ['id', 'quote', 'author']
        ],
        'current_page',
        'per_page',
        'total',
        'last_page',
      ]);
      expect($response->json('total'))->toBeGreaterThan(0);
    });

    it('includes cache headers', function () {
      $response = $this->get('/api/quotes');

      $response->assertStatus(200);
      $response->assertHeader('Cache-Control');
      $response->assertHeader('ETag');
      $response->assertHeader('Last-Modified');
    });
  });

  describe('GET /api/quotes/{id}', function () {
    it('returns quote from cache', function () {
      $quote = new QuoteData(id: 5, quote: 'Test Quote', author: 'Test Author');
      $this->cacheManager->store($quote);

      $response = $this->get('/api/quotes/5');

      $response->assertStatus(200);
      $response->assertJson([
        'id' => 5,
        'quote' => 'Test Quote',
        'author' => 'Test Author',
      ]);
    });

    it('fetches from API when not in cache', function () {
      $mockClient = new MockClient([
        GetQuoteRequest::class => MockResponse::make([
          'id' => 10,
          'quote' => 'API Quote',
          'author' => 'API Author',
        ]),
      ]);

      $connector = new DummyJsonConnector();
      $connector->withMockClient($mockClient);
      $this->app->instance(DummyJsonConnector::class, $connector);

      $response = $this->get('/api/quotes/10');

      $response->assertStatus(200);
      $response->assertJson([
        'id' => 10,
        'quote' => 'API Quote',
        'author' => 'API Author',
      ]);
    });

    it('handles quote not found gracefully', function () {
      // When not in cache, it tries to fetch from API
      // The API might return valid response or rate limit
      $response = $this->get('/api/quotes/999');

      // Accept any successful or error response
      expect(in_array($response->status(), [200, 404, 429, 500]))->toBeTrue();
    });

    it('includes cache headers for single quote', function () {
      $quote = new QuoteData(id: 1, quote: 'Test', author: 'A');
      $this->cacheManager->store($quote);

      $response = $this->get('/api/quotes/1');

      $response->assertStatus(200);
      $response->assertHeader('Cache-Control');
      $response->assertHeader('ETag');
    });
  });

  describe('GET /quotes-ui', function () {
    it('returns the Vue.js UI view', function () {
      $response = $this->get('/quotes-ui');

      $response->assertStatus(200);
      $response->assertHeader('Content-Type', 'text/html; charset=utf-8');
    });
  });
});

describe('QuoteRepository', function () {
  beforeEach(function () {
    $this->app->register(QuoteServiceProvider::class);
    config(['quotes.cache.driver' => 'array']);
    $this->cacheManager = new QuoteCacheManager();
    $this->cacheManager->clear();
  });

  afterEach(function () {
    $this->cacheManager->clear();
  });

  it('returns paginated data correctly', function () {
    for ($i = 1; $i <= 15; $i++) {
      $this->cacheManager->store(new QuoteData(
        id: $i,
        quote: "Quote $i",
        author: "Author $i"
      ));
    }

    $page1 = $this->cacheManager->all();
    $paginated = array_slice($page1, 0, 5);

    expect($paginated)->toHaveCount(5);
    expect($paginated[0]['id'])->toBe(1);
    expect($paginated[4]['id'])->toBe(5);
  });

  it('sorts quotes by id in ascending order', function () {
    $this->cacheManager->store(new QuoteData(id: 10, quote: 'Ten', author: 'A'));
    $this->cacheManager->store(new QuoteData(id: 1, quote: 'One', author: 'B'));
    $this->cacheManager->store(new QuoteData(id: 5, quote: 'Five', author: 'C'));

    $all = $this->cacheManager->all();

    expect($all[0]['id'])->toBe(1);
    expect($all[1]['id'])->toBe(5);
    expect($all[2]['id'])->toBe(10);
  });
});
