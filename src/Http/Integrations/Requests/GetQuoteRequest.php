<?php

namespace Jesusdefreitas\QuotesPackage\Http\Integrations\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetQuoteRequest extends Request
{
  protected Method $method = Method::GET;

  public function __construct(
    private int $id
  ) {
  }

  public function resolveEndpoint(): string
  {
    return "/quotes/{$this->id}";
  }
}