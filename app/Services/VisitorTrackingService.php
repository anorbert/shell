<?php

namespace App\\Services;

use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Str;

class VisitorTrackingService
{
    public function recordPageView(Request $request): void
    {
        $visitorKey = $request->cookie('shell_visitor_id');
        if (!$visitorKey || !Str::isUuid($visitorKey)) return;

        $now = now();
        $userId = $request->user()?->id;
        $profile = DB::table('visitor_profiles')->where('visitor_key', $visitorKey)->first();

        if (!$profile) {
            $profileId = DB::table('visitor_profiles')->insertGetId([
                'visitor_key' => $visitorKey,
                'user_id' => $userId,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $profileId = $profile->id;
            DB::table('visitor_profiles')->where('id', $profileId)->update([
                'user_id' => $profile->user_id ?: $userId,
                'last_seen_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $sessionFingerprint = hash('sha256', (string) $request->session()->getId());
        $session = DB::table('visitor_sessions')->where('session_fingerprint', $sessionFingerprint)->first();
        $agent = (string) $request->userAgent();
        $location = [
            'country_code' => $this->locationValue($request, 'CF-IPCountry', 2),
            'region' => $this->locationValue($request, 'CF-Region', 120),
            'city' => $this->locationValue($request, 'CF-IPCity', 120),
        ];

        if (!$session) {
            $sessionId = DB::table('visitor_sessions')->insertGetId([
                'visitor_profile_id' => $profileId,
                'session_fingerprint' => $sessionFingerprint,
                'landing_path' => substr($request->path(), 0, 500),
                'referrer_domain' => $this->referrerDomain($request),
                'utm_source' => $this->queryValue($request, 'utm_source'),
                'utm_medium' => $this->queryValue($request, 'utm_medium'),
                'utm_campaign' => $this->queryValue($request, 'utm_campaign'),
                'utm_content' => $this->queryValue($request, 'utm_content'),
                'utm_term' => $this->queryValue($request, 'utm_term'),
                'click_id' => $this->clickId($request),
                'traffic_type' => $this->trafficType($agent),
                'device_type' => $this->deviceType($agent),
                'browser' => $this->browser($agent),
                'operating_system' => $this->operatingSystem($agent),
                'country_code' => $location['country_code'],
                'region' => $location['region'],
                'city' => $location['city'],
                'started_at' => $now,
                'last_seen_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $sessionId = $session->id;
            DB::table('visitor_sessions')->where('id', $sessionId)->update(array_merge([
                'exit_path' => substr($request->path(), 0, 500),
                'last_seen_at' => $now,
                'updated_at' => $now,
            ], array_filter($location, fn ($value) => $value !== null)));
        }

        DB::table('visitor_events')->insert([
            'event_key' => (string) Str::uuid(),
            'visitor_profile_id' => $profileId,
            'visitor_session_id' => $sessionId,
            'event_name' => 'page_view',
            'path' => substr('/'.$request->path(), 0, 500),
            'properties' => json_encode(['method' => 'GET'], JSON_THROW_ON_ERROR),
            'occurred_at' => $now,
        ]);
    }

    public function recordEventForRequest(Request $request, string $eventName, array $properties = []): void
    {
        $allowed = ['signup_cta_clicked', 'registration_viewed', 'registration_started', 'registration_completed', 'login_completed', 'referral_captured', 'support_chat_started', 'support_message_sent'];
        if (!in_array($eventName, $allowed, true)) return;

        $visitorKey = $request->cookie('shell_visitor_id');
        if (!$visitorKey || !Str::isUuid($visitorKey)) return;

        $profile = DB::table('visitor_profiles')->where('visitor_key', $visitorKey)->first();
        if (!$profile) return;

        $profileId = $profile->id;
        $userId = $request->user()?->id;
        if ($userId && !$profile->user_id) {
            DB::table('visitor_profiles')->where('id', $profileId)->whereNull('user_id')->update([
                'user_id' => $userId,
                'last_seen_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $sessionFingerprint = hash('sha256', (string) $request->session()->getId());
        $sessionId = DB::table('visitor_sessions')->where('session_fingerprint', $sessionFingerprint)->value('id');
        $safeProperties = array_intersect_key($properties, array_flip(['method', 'source']));

        DB::table('visitor_events')->insert([
            'event_key' => (string) Str::uuid(),
            'visitor_profile_id' => $profileId,
            'visitor_session_id' => $sessionId,
            'event_name' => $eventName,
            'path' => substr('/'.$request->path(), 0, 500),
            'properties' => json_encode($safeProperties),
            'occurred_at' => now(),
        ]);
    }

    private function locationValue(Request $request, string $header, int $maxLength): ?string
    {
        $trustedProxies = (array) config('visitors.trusted_proxy_ips', []);
        $remoteAddress = (string) $request->server('REMOTE_ADDR', '');
        if (!config('visitors.trust_cloudflare_headers', false) || !in_array($remoteAddress, $trustedProxies, true)) return null;

        $value = trim((string) $request->headers->get($header, ''));
        if ($value === '' || strtoupper($value) === 'XX') return null;
        return substr(strip_tags($value), 0, $maxLength);
    }

    private function queryValue(Request $request, string $key): ?string
    {
        $value = trim((string) $request->query($key, ''));
        return $value === '' ? null : substr(strip_tags($value), 0, 190);
    }

    private function clickId(Request $request): ?string
    {
        foreach (['gclid', 'gbraid', 'wbraid', 'fbclid', 'msclkid', 'ttclid'] as $key) {
            $value = $this->queryValue($request, $key);
            if ($value !== null) return substr($key.':'.$value, 0, 190);
        }
        return null;
    }

    private function trafficType(string $ua): string
    {
        if ($ua === '') return 'unknown';
        if (preg_match('/bot|crawler|spider|slurp|preview|headless|phantom|selenium|puppeteer|playwright|curl|wget|python-requests|go-http-client/i', $ua)) return 'suspected_bot';
        return 'human_candidate';
    }

    private function referrerDomain(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        return $host ? substr(strtolower($host), 0, 190) : null;
    }

    private function deviceType(string $ua): string
    {
        if (preg_match('/tablet|ipad/i', $ua)) return 'tablet';
        if (preg_match('/mobile|android|iphone/i', $ua)) return 'mobile';
        return 'desktop';
    }

    private function browser(string $ua): string
    {
        foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $needle => $name) {
            if (str_contains($ua, $needle)) return $name;
        }
        return 'Other';
    }

    private function operatingSystem(string $ua): string
    {
        foreach (['Windows' => 'Windows', 'Mac OS' => 'macOS', 'Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iOS', 'Linux' => 'Linux'] as $needle => $name) {
            if (stripos($ua, $needle) !== false) return $name;
        }
        return 'Other';
    }
}
