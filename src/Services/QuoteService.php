<?php

namespace Jesusdefreitas\QuotesPackage\Services;

use Jesusdefreitas\QuotesPackage\DataTransferObjects\QuoteData;
use Jesusdefreitas\QuotesPackage\Exceptions\RateLimitExceededException;
use Jesusdefreitas\QuotesPackage\Http\Integrations\DummyJsonConnector;

class QuoteService
{
  public function __construct(
    private DummyJsonConnector $connector
  ) {
  }

  /**
   * @throws RateLimitExceededException
   */
  public function fetchRandom(): QuoteData
  {
    $response = $this->connector->getRandomQuote();

    return QuoteData::fromResponse($response->json());
  }

  /**
   * @throws RateLimitExceededException
   */
  public function fetchById(int $id): QuoteData
  {
    $response = $this->connector->getQuote($id);

    return QuoteData::fromResponse($response->json());
  }
}