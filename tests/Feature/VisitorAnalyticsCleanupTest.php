<?php

use App\\Http\\Controllers\\Admin\\VisitorController;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Str;

function createVisitorHistoryFixture(): int
{
    $now = now();
    $visitorId = DB::table('visitor_profiles')->insertGetId([
        'visitor_key' => (string) Str::uuid(),
        'consented_at' => $now,
        'first_seen_at' => $now,
        'last_seen_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $sessionId = DB::table('visitor_sessions')->insertGetId([
        'visitor_profile_id' => $visitorId,
        'session_fingerprint' => hash('sha256', (string) Str::uuid()),
        'started_at' => $now,
        'last_seen_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('visitor_events')->insert([
        'event_key' => (string) Str::uuid(),
        'visitor_profile_id' => $visitorId,
        'visitor_session_id' => $sessionId,
        'event_name' => 'page_view',
        'path' => '/',
        'occurred_at' => $now,
    ]);

    return $visitorId;
}

test('clearing visitor activity keeps visitor profiles but removes sessions and events', function () {
    $visitorId = createVisitorHistoryFixture();

    $request = Request::create('/admin/visitors/clear-activity', 'POST', [
        'confirmation' => 'CLEAR VISITOR ACTIVITY',
    ]);
    $response = app(VisitorController::class)->clearActivity($request);

    expect($response->getStatusCode())->toBe(302)
        ->and(DB::table('visitor_profiles')->where('id', $visitorId)->exists())->toBeTrue()
        ->and(DB::table('visitor_sessions')->count())->toBe(0)
        ->and(DB::table('visitor_events')->count())->toBe(0);
});

test('deleting all visitor history removes profiles sessions and events', function () {
    createVisitorHistoryFixture();

    $request = Request::create('/admin/visitors/delete-all', 'POST', [
        'confirmation' => 'DELETE ALL VISITOR DATA',
    ]);
    $response = app(VisitorController::class)->deleteAll($request);

    expect($response->getStatusCode())->toBe(302)
        ->and(DB::table('visitor_profiles')->count())->toBe(0)
        ->and(DB::table('visitor_sessions')->count())->toBe(0)
        ->and(DB::table('visitor_events')->count())->toBe(0);
});
