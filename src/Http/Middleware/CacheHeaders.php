<?php

namespace Jesusdefreitas\QuotesPackage\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CacheHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  mixed  ...$options
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$options)
    {
        $response = $next($request);

        // Parse cache options - check for public/private as direct option
        $cacheVisibility = $this->hasOption($options, 'private') ? 'private' : 'public';
        $maxAge = $this->getOption($options, 'max_age', '3600');
        $enableEtag = $this->hasOption($options, 'etag');
        $staleWhileRevalidate = $this->getOption($options, 'stale_while_revalidate', '0');

        // Build Cache-Control header
        $cacheControl = [];

        if ($cacheVisibility === 'private') {
            $cacheControl[] = 'private';
        } else {
            $cacheControl[] = 'public';
        }

        if ($maxAge && is_numeric($maxAge) && (int) $maxAge > 0) {
            $cacheControl[] = "max-age={$maxAge}";
        }

        if ($staleWhileRevalidate && is_numeric($staleWhileRevalidate) && (int) $staleWhileRevalidate > 0) {
            $cacheControl[] = "stale-while-revalidate={$staleWhileRevalidate}";
        }

        $cacheControl[] = 'must-revalidate';

        // Set Cache-Control header
        $response->headers->set('Cache-Control', implode(', ', $cacheControl));

        // Add ETag if requested
        if ($enableEtag) {
            $content = $response->getContent();
            if ($content) {
                $response->headers->set('ETag', '"' . md5($content) . '"');
            }
        }

        // Add Last-Modified header
        $response->headers->set('Last-Modified', now()->format('D, d M Y H:i:s \G\M\T'));

        return $response;
    }

    /**
     * Check if option exists in options array.
     *
     * @param array $options
     * @param string $key
     * @return bool
     */
    private function hasOption(array $options, string $key): bool
    {
        foreach ($options as $option) {
            if ($option === $key || str_starts_with($option, $key . '=')) {
                return true;
            }
        }
        return false;
    }

    /**
     * Extract option value from options array.
     *
     * @param array $options
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    private function getOption(array $options, string $key, mixed $default): mixed
    {
        foreach ($options as $option) {
            if (str_starts_with($option, $key . '=')) {
                return substr($option, strlen($key) + 1);
            }
        }

        return $default;
    }
}
