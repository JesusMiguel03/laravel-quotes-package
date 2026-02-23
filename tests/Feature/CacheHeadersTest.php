<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Jesusdefreitas\QuotesPackage\Http\Middleware\CacheHeaders;

uses(RefreshDatabase::class);

test('cache headers middleware adds proper headers', function () {
    $middleware = new CacheHeaders();
    
    $request = createRequest();
    $response = $middleware->handle($request, function () {
        return response()->json(['data' => 'test']);
    }, 'public', 'max_age=3600', 'etag');
    
    expect($response->headers->get('Cache-Control'))->toContain('public');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=3600');
    expect($response->headers->get('Cache-Control'))->toContain('must-revalidate');
    expect($response->headers->get('ETag'))->toBeString();
    expect($response->headers->get('Last-Modified'))->toBeString();
});

test('cache headers middleware handles private cache', function () {
    $middleware = new CacheHeaders();
    
    $request = createRequest();
    $response = $middleware->handle($request, function () {
        return response()->json(['data' => 'test']);
    }, 'private', 'max_age=1800');
    
    expect($response->headers->get('Cache-Control'))->toContain('private');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=1800');
});

test('cache headers middleware includes stale-while-revalidate', function () {
    $middleware = new CacheHeaders();
    
    $request = createRequest();
    $response = $middleware->handle($request, function () {
        return response()->json(['data' => 'test']);
    }, 'public', 'max_age=3600', 'stale_while_revalidate=7200');
    
    expect($response->headers->get('Cache-Control'))->toContain('stale-while-revalidate=7200');
});

test('cache headers middleware generates different ETags for different content', function () {
    $middleware = new CacheHeaders();
    
    $request1 = createRequest();
    $response1 = $middleware->handle($request1, function () {
        return response()->json(['data' => 'test1']);
    }, 'etag');
    
    $request2 = createRequest();
    $response2 = $middleware->handle($request2, function () {
        return response()->json(['data' => 'test2']);
    }, 'etag');
    
    expect($response1->headers->get('ETag'))->not->toBe($response2->headers->get('ETag'));
});

function createRequest(): \Illuminate\Http\Request
{
    return \Illuminate\Http\Request::create('/test', 'GET');
}
