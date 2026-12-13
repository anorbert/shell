<?php

use App\Http\Controllers\Guests\VisitorConsentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('public page views are not stored before analytics consent', function () {
    $this->get('/')->assertOk();

    expect(DB::table('visitor_profiles')->count())->toBe(0)
        ->and(DB::table('visitor_events')->count())->toBe(0);
});

test('accepted analytics consent allows page view tracking', function () {
    $visitorKey = (string) Str::uuid();

    $this->withCookie('shell_analytics_consent', 'accepted')
        ->withCookie('shell_visitor_id', $visitorKey)
        ->get('/')
        ->assertOk();

    expect(DB::table('visitor_profiles')->where('visitor_key', $visitorKey)->value('consented_at'))->not->toBeNull()
        ->and(DB::table('visitor_events')->where('event_name', 'page_view')->count())->toBe(1);
});

test('withdrawing analytics consent deletes the visitor profile', function () {
    $visitorKey = (string) Str::uuid();

    DB::table('visitor_profiles')->insert([
        'visitor_key' => $visitorKey,
        'consented_at' => now(),
        'first_seen_at' => now(),
        'last_seen_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $request = Request::create('/visitor/consent', 'POST', ['choice' => 'rejected'], [
        'shell_visitor_id' => $visitorKey,
    ]);
    $response = app(VisitorConsentController::class)->update($request);

    expect($response->getStatusCode())->toBe(200)
        ->and(json_decode($response->getContent(), true))->toMatchArray(['saved' => true, 'choice' => 'rejected'])
        ->and(DB::table('visitor_profiles')->where('visitor_key', $visitorKey)->exists())->toBeFalse();
});
