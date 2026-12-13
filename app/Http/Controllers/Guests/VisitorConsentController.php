<?php

namespace App\\Http\\Controllers\\Guests;

use App\\Http\\Controllers\\Controller;
use Illuminate\\Http\\Request;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Support\\Str;
use Illuminate\\Support\\Facades\\DB;

class VisitorConsentController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['choice' => ['required', 'in:accepted,rejected']]);
        $accepted = $data['choice'] === 'accepted';
        $visitorId = (string) $request->cookie('shell_visitor_id', '');

        if ($accepted) {
            if (!Str::isUuid($visitorId)) {
                $visitorId = (string) Str::uuid();
            }

            $existing = DB::table('visitor_profiles')->where('visitor_key', $visitorId)->first();
            if (!$existing) {
                DB::table('visitor_profiles')->insert([
                    'visitor_key' => $visitorId,
                    'user_id' => $request->user()?->id,
                    'consented_at' => now(),
                    'first_seen_at' => now(),
                    'last_seen_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('visitor_profiles')->where('id', $existing->id)->update([
                    'consented_at' => now(),
                    'user_id' => $existing->user_id ?: $request->user()?->id,
                    'last_seen_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } elseif (Str::isUuid($visitorId)) {
            // Withdrawal removes the browser's linked analytics history. Support tickets
            // survive because their visitor-profile foreign key is configured nullOnDelete.
            DB::table('visitor_profiles')->where('visitor_key', $visitorId)->delete();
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
