<?php

namespace App\\Http\\Middleware;

use App\\Services\\VisitorTrackingService;
use Closure;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Str;
use Symfony\\Component\\HttpFoundation\\Response;

class TrackVisitorActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $trackableResponse = $request->isMethod('GET')
            && !$request->is('admin/*')
            && !$request->expectsJson()
            && $request->cookie('shell_analytics_consent') !== 'rejected'
            && $response->isSuccessful()
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html');

        if (!$trackableResponse) {
            return $response;
        }

        try {
            $visitorKey = $request->cookie('shell_visitor_id');
            $isNewVisitor = !$visitorKey || !Str::isUuid($visitorKey);

            if ($isNewVisitor) {
                $visitorKey = (string) Str::uuid();
                $request->cookies->set('shell_visitor_id', $visitorKey);
            }

            app(VisitorTrackingService::class)->recordPageView($request);

            if ($isNewVisitor) {
                $response->headers->setCookie(cookie(
                    'shell_visitor_id',
                    $visitorKey,
                    60 * 24 * 180,
                    '/',
                    null,
                    $request->isSecure(),
                    true,
                    false,
                    'Lax'
                ));
            }
        } catch (\\Throwable $exception) {
            report($exception);
        }

        return $response;
    }
}
