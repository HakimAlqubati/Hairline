<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddNoIndexHeader
{
    /**
     * Paths that should never be indexed by search engines.
     *
     * @var array<int, string>
     */
    private const NOINDEX_PATTERNS = [
        'admin',
        'admin/*',
        'up',
        'profile',
        'bookings',
        'my-bookings',
        'booking/availability',
        'services/suggestions',
        'auth/google/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::NOINDEX_PATTERNS as $pattern) {
            if ($request->is($pattern)) {
                $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
                break;
            }
        }

        return $response;
    }
}
