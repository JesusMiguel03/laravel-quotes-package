<?php

namespace Jesusdefreitas\QuotesPackage\Http\Integrations;

use Saloon\Http\Connector;
use Saloon\Traits\Plugins\AcceptsJson;
use Jesusdefreitas\QuotesPackage\Http\Integrations\Requests\GetQuoteRequest;
use Jesusdefreitas\QuotesPackage\Http\Integrations\Requests\GetRandomQuoteRequest;
use Jesusdefreitas\QuotesPackage\Http\Middleware\RateLimitMiddleware;

class DummyJsonConnector extends Connector
{
  use AcceptsJson;

  public function __construct()
  {
    // Register middleware on the connector's pipeline - this runs BEFORE mocking
    $this->middleware()->onRequest(new RateLimitMiddleware());
  }

  public function resolveBaseUrl(): string
  {
    return config('quotes.api.base_url');
  }

  public function defaultConfig(): array
  {
    return [
      'timeout' => 30,
    ];
  }

  /**
   * Get a random quote
   */
  public function getRandomQuote(): \Saloon\Http\Response
  {
    return $this->send(new GetRandomQuoteRequest());
  }

  /**
   * Get quote by ID
   */
  public function getQuote(int $id): \Saloon\Http\Response
  {
    return $this->send(new GetQuoteRequest($id));
  }
}