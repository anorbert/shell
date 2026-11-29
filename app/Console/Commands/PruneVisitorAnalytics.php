<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneVisitorAnalytics extends Command
{
    protected $signature = 'shell:visitors:prune';
    protected $description = 'Delete expired visitor analytics events, sessions and anonymous profiles';

    public function handle(): int
    {
        $eventCutoff = now()->subDays(max(1, (int) config('visitors.event_retention_days', 90)));
        $profileCutoff = now()->subDays(max(30, (int) config('visitors.profile_retention_days', 395)));

        $events = DB::table('visitor_events')->where('occurred_at', '<', $eventCutoff)->delete();
        $sessions = DB::table('visitor_sessions')->where('last_seen_at', '<', $profileCutoff)->delete();
        $profiles = DB::table('visitor_profiles')->whereNull('user_id')->where('last_seen_at', '<', $profileCutoff)->delete();

        $this->info("Pruned {$events} events, {$sessions} sessions and {$profiles} anonymous profiles.");

        return self::SUCCESS;
    }
}
