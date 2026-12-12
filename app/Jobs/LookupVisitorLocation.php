<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class LookupVisitorLocation implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 8;

    public function __construct(
        public int $visitorSessionId,
        public string $ip,
    ) {}

    public function handle(): void
    {
        $ipHash = hash_hmac('sha256', $this->ip, (string) config('app.key'));

        try {
            if (!filter_var($this->ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return;
            }

            $response = Http::acceptJson()
                ->timeout(4)
                ->get('https://ipwho.is/'.rawurlencode($this->ip));

            if (!$response->successful() || !$response->json('success')) {
                return;
            }

            $countryCode = strtoupper(substr((string) $response->json('country_code'), 0, 2));
            $region = trim(strip_tags((string) $response->json('region')));
            $city = trim(strip_tags((string) $response->json('city')));

            if (!preg_match('/^[A-Z]{2}$/', $countryCode)) {
                return;
            }

            DB::table('visitor_sessions')
                ->where('ip_hash', $ipHash)
                ->whereNull('country_code')
                ->update([
                    'country_code' => $countryCode,
                    'region' => $region !== '' ? mb_substr($region, 0, 120) : null,
                    'city' => $city !== '' ? mb_substr($city, 0, 120) : null,
                    'location_lookup_queued_at' => null,
                    'updated_at' => now(),
                ]);
        } finally {
            DB::table('visitor_sessions')
                ->where('ip_hash', $ipHash)
                ->whereNotNull('location_lookup_queued_at')
                ->update([
                    'location_lookup_queued_at' => null,
                    'updated_at' => now(),
                ]);
        }
    }
}
