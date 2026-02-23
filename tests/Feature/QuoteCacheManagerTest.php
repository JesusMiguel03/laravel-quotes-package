<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Jesusdefreitas\QuotesPackage\DataTransferObjects\QuoteData;
use Jesusdefreitas\QuotesPackage\Providers\QuoteServiceProvider;
use Jesusdefreitas\QuotesPackage\Services\QuoteCacheManager;

uses(RefreshDatabase::class);

beforeEach(function () {
  $this->app->register(QuoteServiceProvider::class);
  $this->cacheManager = new QuoteCacheManager();
  config(['quotes.cache.driver' => 'array']);
  config(['quotes.cache.key' => 'quotes:test']);
});

afterEach(function () {
  $this->cacheManager->clear();
});

describe('QuoteCacheManager', function () {
  describe('all', function () {
    it('returns empty array when cache is empty', function () {
      $result = $this->cacheManager->all();

      expect($result)->toBe([]);
    });

    it('returns all cached quotes', function () {
      $quote1 = new QuoteData(id: 1, quote: 'Quote 1', author: 'Author 1');
      $quote2 = new QuoteData(id: 5, quote: 'Quote 5', author: 'Author 5');

      $this->cacheManager->store($quote1);
      $this->cacheManager->store($quote2);

      $result = $this->cacheManager->all();

      expect($result)->toHaveCount(2);
      expect($result[0]['id'])->toBe(1);
      expect($result[1]['id'])->toBe(5);
    });
  });

  describe('find', function () {
    it('returns null for non-existent quote', function () {
      $result = $this->cacheManager->find(999);

      expect($result)->toBeNull();
    });

    it('finds cached quote using binary search', function () {
      $quote1 = new QuoteData(id: 1, quote: 'First', author: 'A');
      $quote2 = new QuoteData(id: 10, quote: 'Third', author: 'C');
      $quote3 = new QuoteData(id: 5, quote: 'Second', author: 'B');

      $this->cacheManager->store($quote1);
      $this->cacheManager->store($quote2);
      $this->cacheManager->store($quote3);

      $result = $this->cacheManager->find(5);

      expect($result)->not->toBeNull();
      expect($result->id)->toBe(5);
      expect($result->quote)->toBe('Second');
    });
  });

  describe('store', function () {
    it('stores quote in cache', function () {
      $quote = new QuoteData(id: 1, quote: 'Test Quote', author: 'Test Author');

      $this->cacheManager->store($quote);

      $result = $this->cacheManager->find(1);

      expect($result)->not->toBeNull();
      expect($result->id)->toBe(1);
      expect($result->quote)->toBe('Test Quote');
    });

    it('maintains sorted order by id', function () {
      $quote1 = new QuoteData(id: 10, quote: 'Third', author: 'C');
      $quote2 = new QuoteData(id: 1, quote: 'First', author: 'A');
      $quote3 = new QuoteData(id: 5, quote: 'Second', author: 'B');

      $this->cacheManager->store($quote1);
      $this->cacheManager->store($quote2);
      $this->cacheManager->store($quote3);

      $all = $this->cacheManager->all();

      expect($all[0]['id'])->toBe(1);
      expect($all[1]['id'])->toBe(5);
      expect($all[2]['id'])->toBe(10);
    });

    it('uses sequential integer keys', function () {
      $quote1 = new QuoteData(id: 5, quote: 'Second', author: 'B');
      $quote2 = new QuoteData(id: 1, quote: 'First', author: 'A');

      $this->cacheManager->store($quote1);
      $this->cacheManager->store($quote2);

      $all = $this->cacheManager->all();

      expect(array_keys($all))->toBe([0, 1]);
    });
  });

  describe('has', function () {
    it('returns false for non-existent quote', function () {
      $result = $this->cacheManager->has(999);

      expect($result)->toBeFalse();
    });

    it('returns true for existing quote', function () {
      $quote = new QuoteData(id: 5, quote: 'Test', author: 'Test');

      $this->cacheManager->store($quote);

      $result = $this->cacheManager->has(5);

      expect($result)->toBeTrue();
    });
  });

  describe('count', function () {
    it('returns 0 for empty cache', function () {
      $result = $this->cacheManager->count();

      expect($result)->toBe(0);
    });

    it('returns correct count', function () {
      $quote1 = new QuoteData(id: 1, quote: 'First', author: 'A');
      $quote2 = new QuoteData(id: 5, quote: 'Second', author: 'B');

      $this->cacheManager->store($quote1);
      $this->cacheManager->store($quote2);

      $result = $this->cacheManager->count();

      expect($result)->toBe(2);
    });
  });

  describe('clear', function () {
    it('clears all cached quotes', function () {
      $quote1 = new QuoteData(id: 1, quote: 'First', author: 'A');
      $quote2 = new QuoteData(id: 5, quote: 'Second', author: 'B');

      $this->cacheManager->store($quote1);
      $this->cacheManager->store($quote2);

      $this->cacheManager->clear();

      expect($this->cacheManager->all())->toBe([]);
      expect($this->cacheManager->count())->toBe(0);
    });
  });
});
