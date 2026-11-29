<?php

namespace App\Http\Controllers\Guests;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class VisitorConsentController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['choice' => ['required', 'in:accepted,rejected']]);
        $accepted = $data['choice'] === 'accepted';
        $visitorId = $accepted ? ($request->cookie('shell_visitor_id') ?: (string) Str::uuid()) : '';

        if (!$accepted && $request->cookie('shell_visitor_id')) {
            $existingId = DB::table('visitor_profiles')->where('visitor_key', $request->cookie('shell_visitor_id'))->value('id');
            if ($existingId) DB::table('visitor_profiles')->where('id', $existingId)->delete();
        }

        $response = response()->json(['saved' => true, 'choice' => $data['choice']]);
        $response->withCookie(cookie('shell_analytics_consent', $data['choice'], 60 * 24 * 180, '/', null, $request->isSecure(), true, false, 'Lax'));

        if ($accepted) {
            $response->withCookie(cookie('shell_visitor_id', $visitorId, 60 * 24 * 180, '/', null, $request->isSecure(), true, false, 'Lax'));
        } else {
            $response->withCookie(cookie()->forget('shell_visitor_id'));
        }

        return $response;
    }
}
