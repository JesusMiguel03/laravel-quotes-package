<?php

use Illuminate\Support\Facades\Route;
use Jesusdefreitas\QuotesPackage\Http\Controllers\QuoteController;

Route::prefix('api')->group(function () {
  Route::get('/quotes', [QuoteController::class, 'index']);
  Route::get('/quotes/{id}', [QuoteController::class, 'show']);
});

Route::get('/quotes-ui', [QuoteController::class, 'ui']);