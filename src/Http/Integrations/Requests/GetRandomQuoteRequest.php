<?php

namespace Jesusdefreitas\QuotesPackage\Http\Integrations\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetRandomQuoteRequest extends Request
{
  protected Method $method = Method::GET;

  public function resolveEndpoint(): string
  {
    return '/quotes/random';
  }
}