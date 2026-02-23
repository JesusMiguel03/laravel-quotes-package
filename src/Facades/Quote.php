<?php

namespace Jesusdefreitas\QuotesPackage\Facades;

use Illuminate\Support\Facades\Facade;
use Jesusdefreitas\QuotesPackage\Contracts\QuoteRepositoryInterface;
use Jesusdefreitas\QuotesPackage\DataTransferObjects\QuoteData;

/**
 * @method static QuoteData getById(int $id)
 * @method static QuoteData getRandom()
 * @method static array all()
 * @method static array paginate(int $page = 1, int $perPage = 10)
 *
 * @see \Jesusdefreitas\QuotesPackage\Repositories\CachedQuoteRepository
 */
class Quote extends Facade
{
  protected static function getFacadeAccessor(): string
  {
    return QuoteRepositoryInterface::class;
  }
}