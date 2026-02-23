<?php

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Jesusdefreitas\QuotesPackage\Http\Integrations\DummyJsonConnector;
use Jesusdefreitas\QuotesPackage\Http\Integrations\Requests\GetRandomQuoteRequest;
use Jesusdefreitas\QuotesPackage\Exceptions\RateLimitExceededException;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
  config(['quotes.cache.driver' => 'array']);
  config(['quotes.rate_limit.request_limit' => 1]);
  config(['quotes.rate_limit.time_window' => 60]);
  config(['quotes.cache.rate_limit_key' => 'quotes:rate_limit_test']);
  config(['quotes.api.base_url' => 'https://dummyjson.com']);

  Cache::flush();
});

test('fetches quote using Saloon connector', function () {
  $mockClient = new MockClient([
    GetRandomQuoteRequest::class => MockResponse::make([
      'id' => 5,
      'quote' => 'Mocked with Saloon',
      'author' => 'Test Author',
    ]),
  ]);

  $connector = new DummyJsonConnector();
  $connector->withMockClient($mockClient);

  $response = $connector->getRandomQuote();

  expect($response->json())->toBe([
    'id' => 5,
    'quote' => 'Mocked with Saloon',
    'author' => 'Test Author',
  ]);
});

test('handles rate limiting with Saloon', function () {
  $connector = new DummyJsonConnector();

  $mockClient = new MockClient([
    MockResponse::make(['id' => 1, 'quote' => 'First', 'author' => 'A'], 200),
    MockResponse::make(['id' => 2, 'quote' => 'Second', 'author' => 'B'], 200),
  ]);

  $connector->withMockClient($mockClient);

  // First request should succeed
  $response = $connector->getRandomQuote();
  expect($response->json())->toBe(['id' => 1, 'quote' => 'First', 'author' => 'A']);

  // Second request should throw RateLimitExceededException
  expect(fn() => $connector->getRandomQuote())
    ->toThrow(RateLimitExceededException::class);
});