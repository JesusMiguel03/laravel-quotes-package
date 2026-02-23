<?php

use Jesusdefreitas\QuotesPackage\Support\BinarySearch;

describe('BinarySearch', function () {
  describe('search', function () {
    it('finds element in sorted array', function () {
      $quotes = [
        ['id' => 1, 'quote' => 'First', 'author' => 'A'],
        ['id' => 5, 'quote' => 'Second', 'author' => 'B'],
        ['id' => 10, 'quote' => 'Third', 'author' => 'C'],
        ['id' => 15, 'quote' => 'Fourth', 'author' => 'D'],
      ];

      $result = BinarySearch::search($quotes, 10);

      expect($result)->not->toBeNull();
      expect($result['quote'])->toBe('Third');
    });

    it('returns null when element not found', function () {
      $quotes = [
        ['id' => 1, 'quote' => 'First', 'author' => 'A'],
        ['id' => 5, 'quote' => 'Second', 'author' => 'B'],
      ];

      $result = BinarySearch::search($quotes, 99);

      expect($result)->toBeNull();
    });

    it('finds first element', function () {
      $quotes = [
        ['id' => 1, 'quote' => 'First', 'author' => 'A'],
        ['id' => 5, 'quote' => 'Second', 'author' => 'B'],
        ['id' => 10, 'quote' => 'Third', 'author' => 'C'],
      ];

      $result = BinarySearch::search($quotes, 1);

      expect($result)->not->toBeNull();
      expect($result['id'])->toBe(1);
      expect($result['quote'])->toBe('First');
    });

    it('finds last element', function () {
      $quotes = [
        ['id' => 1, 'quote' => 'First', 'author' => 'A'],
        ['id' => 5, 'quote' => 'Second', 'author' => 'B'],
        ['id' => 10, 'quote' => 'Third', 'author' => 'C'],
      ];

      $result = BinarySearch::search($quotes, 10);

      expect($result)->not->toBeNull();
      expect($result['id'])->toBe(10);
      expect($result['quote'])->toBe('Third');
    });

    it('handles single element array - found', function () {
      $quotes = [
        ['id' => 5, 'quote' => 'Only', 'author' => 'A'],
      ];

      $result = BinarySearch::search($quotes, 5);

      expect($result)->not->toBeNull();
      expect($result['id'])->toBe(5);
    });

    it('handles single element array - not found', function () {
      $quotes = [
        ['id' => 5, 'quote' => 'Only', 'author' => 'A'],
      ];

      $result = BinarySearch::search($quotes, 99);

      expect($result)->toBeNull();
    });

    it('handles empty array', function () {
      $quotes = [];

      $result = BinarySearch::search($quotes, 5);

      expect($result)->toBeNull();
    });

    it('returns null for id less than first', function () {
      $quotes = [
        ['id' => 5, 'quote' => 'First', 'author' => 'A'],
        ['id' => 10, 'quote' => 'Second', 'author' => 'B'],
      ];

      $result = BinarySearch::search($quotes, 1);

      expect($result)->toBeNull();
    });

    it('returns null for id greater than last', function () {
      $quotes = [
        ['id' => 5, 'quote' => 'First', 'author' => 'A'],
        ['id' => 10, 'quote' => 'Second', 'author' => 'B'],
      ];

      $result = BinarySearch::search($quotes, 100);

      expect($result)->toBeNull();
    });
  });

  describe('insertSorted', function () {
    it('maintains sorted order when inserting in middle', function () {
      $quotes = [
        ['id' => 1, 'quote' => 'First', 'author' => 'A'],
        ['id' => 10, 'quote' => 'Third', 'author' => 'C'],
      ];

      $newQuote = ['id' => 5, 'quote' => 'Second', 'author' => 'B'];
      $result = BinarySearch::insertSorted($quotes, $newQuote);

      expect($result)->toHaveCount(3);
      expect($result[0]['id'])->toBe(1);
      expect($result[1]['id'])->toBe(5);
      expect($result[2]['id'])->toBe(10);
      expect(array_keys($result))->toBe([0, 1, 2]);
    });

    it('inserts at beginning', function () {
      $quotes = [
        ['id' => 5, 'quote' => 'Second', 'author' => 'B'],
        ['id' => 10, 'quote' => 'Third', 'author' => 'C'],
      ];

      $newQuote = ['id' => 1, 'quote' => 'First', 'author' => 'A'];
      $result = BinarySearch::insertSorted($quotes, $newQuote);

      expect($result)->toHaveCount(3);
      expect($result[0]['id'])->toBe(1);
      expect($result[1]['id'])->toBe(5);
      expect($result[2]['id'])->toBe(10);
    });

    it('inserts at end', function () {
      $quotes = [
        ['id' => 1, 'quote' => 'First', 'author' => 'A'],
        ['id' => 5, 'quote' => 'Second', 'author' => 'B'],
      ];

      $newQuote = ['id' => 10, 'quote' => 'Third', 'author' => 'C'];
      $result = BinarySearch::insertSorted($quotes, $newQuote);

      expect($result)->toHaveCount(3);
      expect($result[0]['id'])->toBe(1);
      expect($result[1]['id'])->toBe(5);
      expect($result[2]['id'])->toBe(10);
    });

    it('handles inserting into empty array', function () {
      $quotes = [];

      $newQuote = ['id' => 5, 'quote' => 'First', 'author' => 'A'];
      $result = BinarySearch::insertSorted($quotes, $newQuote);

      expect($result)->toHaveCount(1);
      expect($result[0]['id'])->toBe(5);
    });

    it('handles inserting into single element array', function () {
      $quotes = [
        ['id' => 5, 'quote' => 'Second', 'author' => 'B'],
      ];

      $newQuote = ['id' => 1, 'quote' => 'First', 'author' => 'A'];
      $result = BinarySearch::insertSorted($quotes, $newQuote);

      expect($result)->toHaveCount(2);
      expect($result[0]['id'])->toBe(1);
      expect($result[1]['id'])->toBe(5);
    });

    it('reindexes array keys after insert', function () {
      $quotes = [
        ['id' => 1, 'quote' => 'A', 'author' => 'A'],
        ['id' => 20, 'quote' => 'D', 'author' => 'D'],
      ];

      $newQuote = ['id' => 10, 'quote' => 'B', 'author' => 'B'];
      $result = BinarySearch::insertSorted($quotes, $newQuote);

      expect(array_keys($result))->toBe([0, 1, 2]);
    });
  });
});
