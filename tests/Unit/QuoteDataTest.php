<?php

namespace Tests\Unit;

use Jesusdefreitas\QuotesPackage\DataTransferObjects\QuoteData;

describe('QuoteData', function () {
  describe('constructor', function () {
    it('creates QuoteData with required properties', function () {
      $quote = new QuoteData(
        id: 1,
        quote: 'Test quote',
        author: 'Test author'
      );

      expect($quote->id)->toBe(1);
      expect($quote->quote)->toBe('Test quote');
      expect($quote->author)->toBe('Test author');
    });
  });

  describe('toArray', function () {
    it('converts QuoteData to array', function () {
      $quote = new QuoteData(
        id: 5,
        quote: 'Sample Quote',
        author: 'John Doe'
      );

      $result = $quote->toArray();

      expect($result)->toBe([
        'id' => 5,
        'quote' => 'Sample Quote',
        'author' => 'John Doe',
      ]);
    });

    it('returns correct array structure', function () {
      $quote = new QuoteData(
        id: 10,
        quote: 'Hello World',
        author: 'Jane'
      );

      $result = $quote->toArray();

      expect(array_keys($result))->toBe(['id', 'quote', 'author']);
    });
  });

  describe('fromResponse', function () {
    it('creates QuoteData from API response array', function () {
      $data = [
        'id' => 42,
        'quote' => 'API Response Quote',
        'author' => 'API Author',
      ];

      $quote = QuoteData::fromResponse($data);

      expect($quote->id)->toBe(42);
      expect($quote->quote)->toBe('API Response Quote');
      expect($quote->author)->toBe('API Author');
    });

    it('handles numeric id from API', function () {
      $data = [
        'id' => 100,
        'quote' => 'Test',
        'author' => 'Author',
      ];

      $quote = QuoteData::fromResponse($data);

      expect($quote->id)->toBe(100);
      expect($quote->id)->toBeInt();
    });

    it('handles string id from API', function () {
      $data = [
        'id' => '99',
        'quote' => 'Test',
        'author' => 'Author',
      ];

      $quote = QuoteData::fromResponse($data);

      expect($quote->id)->toBe(99);
    });
  });

  describe('round-trip conversion', function () {
    it('maintains data integrity through toArray', function () {
      $original = new QuoteData(
        id: 7,
        quote: 'Round trip test',
        author: 'Tester'
      );

      $array = $original->toArray();
      $restored = QuoteData::fromResponse($array);

      expect($restored->id)->toBe($original->id);
      expect($restored->quote)->toBe($original->quote);
      expect($restored->author)->toBe($original->author);
    });
  });
});
