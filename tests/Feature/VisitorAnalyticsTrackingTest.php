<?php

use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

test('public page views are tracked automatically without consent cookies', function () {
    $this->get('/')->assertOk();

    expect(DB::table('visitor_profiles')->count())->toBe(1)
        ->and(DB::table('visitor_events')->where('event_name', 'page_view')->count())->toBe(1)
        ->and(DB::table('visitor_sessions')->count())->toBe(1);
});

test('visitor analytics no longer stores consent or IP hash fields', function () {
    expect(Schema::hasColumn('visitor_profiles', 'consented_at'))->toBeFalse()
        ->and(Schema::hasColumn('visitor_sessions', 'ip_hash'))->toBeFalse()
        ->and(Schema::hasColumn('visitor_sessions', 'location_lookup_queued_at'))->toBeFalse();
});

test('consent endpoint and consent interface are removed', function () {
    $this->post('/visitor/consent', ['choice' => 'accepted'])->assertNotFound();
    $this->get('/')->assertDontSee('Accept analytics')->assertDontSee('Reject optional analytics');
});
