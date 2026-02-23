<?php

namespace Jesusdefreitas\QuotesPackage\Exceptions;

use Exception;

class RateLimitExceededException extends Exception
{
  private int $retryAfter;

  public function __construct(int $retryAfter)
  {
    parent::__construct("Rate limit exceeded. Retry after {$retryAfter} seconds.");
    $this->retryAfter = $retryAfter;
  }

  public function getRetryAfter(): int
  {
    return $this->retryAfter;
  }
}