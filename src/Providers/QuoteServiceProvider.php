<?php

namespace Jesusdefreitas\QuotesPackage\Providers;

use Illuminate\Support\ServiceProvider;
use Jesusdefreitas\QuotesPackage\Console\Commands\BatchImportQuotesCommand;
use Jesusdefreitas\QuotesPackage\Http\Integrations\DummyJsonConnector;
use Jesusdefreitas\QuotesPackage\Http\Middleware\CacheHeaders;

class QuoteServiceProvider extends ServiceProvider
{
  public function register(): void
  {
    $this->mergeConfigFrom(__DIR__ . '/../../config/quotes.php', 'quotes');

    // Bind Saloon connector as singleton
    $this->app->singleton(DummyJsonConnector::class, function () {
      return new DummyJsonConnector();
    });

    // Bind other services...
    $this->app->singleton(\Jesusdefreitas\QuotesPackage\Services\QuoteService::class);
    $this->app->singleton(\Jesusdefreitas\QuotesPackage\Services\QuoteCacheManager::class);
    $this->app->singleton(
      \Jesusdefreitas\QuotesPackage\Contracts\QuoteRepositoryInterface::class,
      \Jesusdefreitas\QuotesPackage\Repositories\CachedQuoteRepository::class
    );

    // Register cache headers middleware
    $this->app->singleton('quotes.cache.headers', function () {
      return new CacheHeaders();
    });
  }


  public function boot(): void
  {
    $this->publishes([
      __DIR__ . '/../../config/quotes.php' => config_path('quotes.php'),
    ], 'quotes-config');

    $this->publishes([
      __DIR__ . '/../../resources/views' => resource_path('views/Jesusdefreitas/quotes'),
    ], 'quotes-views');

    $this->publishes([
      __DIR__ . '/../../dist' => public_path('Jesusdefreitas/quotes'),
    ], 'quotes-assets');

    $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
    $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'quotes');

    // Register middleware alias
    $this->app['router']->aliasMiddleware('quotes.cache.headers', CacheHeaders::class);

    if ($this->app->runningInConsole()) {
      $this->commands([
        BatchImportQuotesCommand::class,
      ]);
    }
  }
}