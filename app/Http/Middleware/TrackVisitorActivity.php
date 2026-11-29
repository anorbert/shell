<?php

namespace App\\Http\\Middleware;

use App\\Services\\VisitorTrackingService;
use Closure;
use Illuminate\\Http\\Request;
use Symfony\\Component\\HttpFoundation\\Response;

class TrackVisitorActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && !$request->is('admin/*') && !$request->expectsJson()
            && $request->cookie('shell_analytics_consent') === 'accepted'
            && $response->isSuccessful() && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            try {
                app(VisitorTrackingService::class)->recordPageView($request);
            } catch (\\Throwable $exception) {
                report($exception);
            }
        }

        return $response;
    }
}
