<?php

namespace Jesusdefreitas\QuotesPackage\Console\Commands;

use Illuminate\Console\Command;
use Jesusdefreitas\QuotesPackage\Exceptions\RateLimitExceededException;
use Jesusdefreitas\QuotesPackage\Services\QuoteCacheManager;
use Jesusdefreitas\QuotesPackage\Services\QuoteService;

class BatchImportQuotesCommand extends Command
{
  protected $signature = 'quotes:batch-import {count : Number of unique quotes to import}';
  protected $description = 'Import unique quotes from API with automatic rate limit handling';

  public function handle(
    QuoteService $apiService,
    QuoteCacheManager $cacheManager
  ): int {
    $targetCount = (int) $this->argument('count');

    if ($targetCount <= 0) {
      $this->error('Count must be a positive integer.');
      return self::FAILURE;
    }

    $collectedIds = [];
    $attempts = 0;
    $maxAttempts = $targetCount * 10;
    $fetched = 0;

    $this->info("Starting import of {$targetCount} unique quotes...");
    $this->newLine();

    while (count($collectedIds) < $targetCount && $attempts < $maxAttempts) {
      $attempts++;

      try {
        $quote = $apiService->fetchRandom();

        if ($cacheManager->has($quote->id) || in_array($quote->id, $collectedIds)) {
          continue;
        }

        $cacheManager->store($quote);
        $collectedIds[] = $quote->id;
        $fetched++;

        $this->info("Fetched {$fetched}/{$targetCount}... (ID: {$quote->id})");

      } catch (RateLimitExceededException $e) {
        $retryAfter = $e->getRetryAfter();

        $this->warn("Limit hit, waiting {$retryAfter}s...");

        for ($remaining = $retryAfter; $remaining > 0; $remaining--) {
          $this->output->write("\r  Waiting... {$remaining}s ");
          sleep(1);
        }

        $this->output->write("\r" . str_repeat(' ', 30) . "\r");
      }
    }

    $this->newLine();

    $importedCount = count($collectedIds);

    if ($importedCount < $targetCount) {
      $this->warn("Only imported {$importedCount}/{$targetCount} quotes (max attempts reached or API exhausted).");
      return self::SUCCESS;
    }

    $this->info("Successfully imported {$importedCount} unique quotes!");
    return self::SUCCESS;
  }
}