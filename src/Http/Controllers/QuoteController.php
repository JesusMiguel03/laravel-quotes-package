<?php

namespace Jesusdefreitas\QuotesPackage\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Jesusdefreitas\QuotesPackage\Repositories\CachedQuoteRepository;

class QuoteController extends Controller
{
  public function __construct(
    private CachedQuoteRepository $repository
  ) {
    // Add cache middleware for performance
    $this->middleware('quotes.cache.headers:public,max_age=3600,etag,stale_while_revalidate=7200')->only(['index', 'show']);
  }

  public function index(Request $request): JsonResponse
  {
    $page = $request->get('page', 1);
    $perPage = $request->get('per_page', 10);

    $data = $this->repository->paginate($page, $perPage);

    // Generate ETag for cache validation
    $etag = md5(json_encode($data));

    return response()
      ->json($data)
      ->header('Cache-Control', 'public, max-age=3600, stale-while-revalidate=7200')
      ->header('ETag', "\"{$etag}\"")
      ->header('Last-Modified', now()->format('D, d M Y H:i:s \G\M\T'))
      ->header('X-Quote-Count', $data['total'])
      ->header('X-Page-Count', $data['last_page'])
      ->header('Vary', 'Accept-Encoding');
  }

  public function show(int $id): JsonResponse
  {
    try {
      $quote = $this->repository->getById($id);

      // Generate ETag for individual quote
      $etag = md5(json_encode($quote));

      return response()
        ->json($quote)
        ->header('Cache-Control', 'public, max-age=3600, stale-while-revalidate=7200')
        ->header('ETag', "\"{$etag}\"")
        ->header('Last-Modified', now()->format('D, d M Y H:i:s \G\M\T'))
        ->header('X-Quote-ID', $quote->id)
        ->header('Vary', 'Accept-Encoding');

    } catch (\Exception $e) {
      return response()
        ->json(['error' => $e->getMessage()], 429)
        ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
        ->header('Pragma', 'no-cache')
        ->header('Expires', '0');
    }
  }

  public function ui()
  {
    return response()
      ->view('quotes::quotes-ui')
      ->header('Cache-Control', 'public, max-age=1800, stale-while-revalidate=3600')
      ->header('X-UI-Version', '1.0.0')
      ->header('Vary', 'Accept-Encoding');
  }
}