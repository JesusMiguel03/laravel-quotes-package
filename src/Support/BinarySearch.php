<?php

namespace Jesusdefreitas\QuotesPackage\Support;

class BinarySearch
{
  /**
   * Search for a quote by ID using binary search algorithm.
   * Assumes array is sorted by ID in ascending order.
   *
   * @param array<int, array{id: int, quote: string, author: string}> $quotes
   * @param int $targetId
   * @return array{id: int, quote: string, author: string}|null
   */
  public static function search(array $quotes, int $targetId): ?array
  {
    $left = 0;
    $right = count($quotes) - 1;

    if ($right < 0) {
      return null;
    }

    while ($left <= $right) {
      $mid = (int) floor(($left + $right) / 2);
      $midId = $quotes[$mid]['id'];

      if ($midId === $targetId) {
        return $quotes[$mid];
      }

      if ($midId < $targetId) {
        $left = $mid + 1;
      } else {
        $right = $mid - 1;
      }
    }

    return null;
  }

  /**
   * Insert a new quote into sorted array maintaining sort order by ID.
   *
   * @param array<int, array{id: int, quote: string, author: string}> $quotes
   * @param array{id: int, quote: string, author: string} $newQuote
   * @return array<int, array{id: int, quote: string, author: string}>
   */
  public static function insertSorted(array $quotes, array $newQuote): array
  {
    $quotes[] = $newQuote;

    usort($quotes, fn($a, $b) => $a['id'] <=> $b['id']);

    return array_values($quotes); // Ensure sequential integer keys
  }
}