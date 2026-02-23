<?php

namespace Jesusdefreitas\QuotesPackage\DataTransferObjects;

use Saloon\Contracts\DataObjects\WithResponse;
use Saloon\Traits\Responses\HasResponse;

class QuoteData implements WithResponse
{
  use HasResponse;

  public function __construct(
    public readonly int $id,
    public readonly string $quote,
    public readonly string $author
  ) {
  }

  /**
   * Create from Saloon response array
   */
  public static function fromResponse(array $data): self
  {
    return new self(
      id: $data['id'],
      quote: $data['quote'],
      author: $data['author']
    );
  }

  /**
   * Convert to array for cache storage
   */
  public function toArray(): array
  {
    return [
      'id' => $this->id,
      'quote' => $this->quote,
      'author' => $this->author,
    ];
  }
}