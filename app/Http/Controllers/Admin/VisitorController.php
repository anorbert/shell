<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisitorController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('visitor_profiles as vp')
            ->whereNotNull('vp.consented_at')
            ->leftJoin('users as u', 'u.id', '=', 'vp.user_id')
            ->select('vp.*', 'u.name as client_name', 'u.email as client_email')
            ->selectSub(fn ($q) => $q->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->selectRaw('count(*)'), 'session_count')
            ->selectSub(fn ($q) => $q->from('visitor_events')->whereColumn('visitor_profile_id', 'vp.id')->where('event_name', 'page_view')->selectRaw('count(*)'), 'page_views')
            ->selectSub(fn ($q) => $q->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->orderByDesc('started_at')->limit(1)->select('device_type'), 'last_device')
            ->selectSub(fn ($q) => $q->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->orderByDesc('started_at')->limit(1)->select('traffic_type'), 'last_traffic')
            ->selectSub(fn ($q) => $q->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->orderByDesc('started_at')->limit(1)->selectRaw('COALESCE(utm_source, referrer_domain)'), 'last_source')
            ->selectSub(fn ($q) => $q->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->orderBy('started_at')->limit(1)->selectRaw('COALESCE(utm_source, referrer_domain)'), 'first_source')
            ->selectSub(fn ($q) => $q->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->orderByDesc('started_at')->limit(1)->select('city'), 'last_city')
            ->selectSub(fn ($q) => $q->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->orderByDesc('started_at')->limit(1)->select('region'), 'last_region')
            ->selectSub(fn ($q) => $q->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->orderByDesc('started_at')->limit(1)->select('country_code'), 'last_country_code');

        if ($request->filled('q')) {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($request->string('q')->toString())).'%';
            $query->where(function ($q) use ($term) {
                $q->where('u.name', 'like', $term)->orWhere('u.email', 'like', $term)->orWhere('vp.visitor_key', 'like', $term);
            });
        }
        if ($request->filled('device')) {
            $query->whereExists(fn ($q) => $q->selectRaw('1')->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->where('device_type', $request->input('device')));
        }
        if ($request->filled('source')) {
            $source = '%'.trim($request->input('source')).'%';
            $query->whereExists(fn ($q) => $q->selectRaw('1')->from('visitor_sessions')->whereColumn('visitor_profile_id', 'vp.id')->where(function ($sub) use ($source) {
                $sub->where('utm_source', 'like', $source)->orWhere('referrer_domain', 'like', $source);
            }));
        }
        if ($request->filled('traffic')) {
            $query->whereExists(fn ($q) => $q->selectRaw('1')->from('visitor_sessions')
                ->whereColumn('visitor_profile_id', 'vp.id')
                ->where('traffic_type', $request->input('traffic')));
        }
        if ($request->input('status') === 'registered') $query->whereNotNull('vp.user_id');
        if ($request->input('status') === 'anonymous') $query->whereNull('vp.user_id');
        if ($request->filled('from')) $query->whereDate('vp.last_seen_at', '>=', $request->date('from'));
        if ($request->filled('to')) $query->whereDate('vp.last_seen_at', '<=', $request->date('to'));

        $visitors = $query->orderByDesc('vp.last_seen_at')->paginate(20)->withQueryString();
        $today = now()->startOfDay();
        $periodStart = now()->subDays(30);
        $eligibleVisitors30d = DB::table('visitor_profiles as vp')
            ->whereNotNull('vp.consented_at')
            ->where('vp.first_seen_at', '>=', $periodStart)
            ->whereExists(function ($q) use ($periodStart) {
                $q->selectRaw('1')->from('visitor_sessions as vs')
                    ->whereColumn('vs.visitor_profile_id', 'vp.id')
                    ->where('vs.started_at', '>=', $periodStart)
                    ->where('vs.traffic_type', 'human_candidate');
            })->count();
        $completedRegistrations30d = DB::table('visitor_events as ve')
            ->where('ve.event_name', 'registration_completed')
            ->where('ve.occurred_at', '>=', $periodStart)
            ->whereExists(function ($q) use ($periodStart) {
                $q->selectRaw('1')->from('visitor_sessions as vs')
                    ->whereColumn('vs.visitor_profile_id', 've.visitor_profile_id')
                    ->where('vs.started_at', '>=', $periodStart)
                    ->where('vs.traffic_type', 'human_candidate');
            })
            ->distinct('ve.visitor_profile_id')
            ->count('ve.visitor_profile_id');
        $topSources = DB::table('visitor_sessions')
            ->selectRaw("COALESCE(NULLIF(utm_source, ''), NULLIF(referrer_domain, ''), 'Direct / unknown') as label, COUNT(*) as sessions, COUNT(DISTINCT visitor_profile_id) as visitors")
            ->where('started_at', '>=', $periodStart)
            ->where('traffic_type', 'human_candidate')
            ->groupBy('label')->orderByDesc('sessions')->limit(6)->get();
        $topLandingPages = DB::table('visitor_sessions')
            ->selectRaw("COALESCE(NULLIF(landing_path, ''), '/') as label, COUNT(*) as sessions, COUNT(DISTINCT visitor_profile_id) as visitors")
            ->where('started_at', '>=', $periodStart)
            ->where('traffic_type', 'human_candidate')
            ->groupBy('label')->orderByDesc('sessions')->limit(6)->get();
        $topCountries = DB::table('visitor_sessions')
            ->selectRaw("COALESCE(NULLIF(country_code, ''), 'Unknown') as label, COUNT(*) as sessions, COUNT(DISTINCT visitor_profile_id) as visitors")
            ->where('started_at', '>=', $periodStart)
            ->where('traffic_type', 'human_candidate')
            ->groupBy('label')->orderByDesc('visitors')->limit(6)->get();
        $stats = [
            'total' => DB::table('visitor_profiles')->whereNotNull('consented_at')->count(),
            'today' => DB::table('visitor_profiles')->whereNotNull('consented_at')->where('first_seen_at', '>=', $today)->count(),
            'returning' => DB::table('visitor_profiles as vp')
                ->whereNotNull('vp.consented_at')
                ->whereExists(function ($q) {
                    $q->selectRaw('1')->from('visitor_sessions as vs')
                        ->whereColumn('vs.visitor_profile_id', 'vp.id')
                        ->where('vs.started_at', '>=', now()->subDays(30))
                        ->where('vs.traffic_type', 'human_candidate')
                        ->groupBy('vs.visitor_profile_id')
                        ->havingRaw('COUNT(*) > 1');
                })->count(),
            'registered' => DB::table('visitor_profiles')->whereNotNull('consented_at')->whereNotNull('user_id')->count(),
            'page_views' => DB::table('visitor_events')->where('event_name', 'page_view')->where('occurred_at', '>=', $today)->count(),
            'eligible_30d' => $eligibleVisitors30d,
            'registrations_30d' => $completedRegistrations30d,
            'conversion_rate' => $eligibleVisitors30d > 0
                ? round(($completedRegistrations30d / $eligibleVisitors30d) * 100, 1)
                : 0,
            'suspected_bots' => DB::table('visitor_sessions')->where('traffic_type', 'suspected_bot')->where('started_at', '>=', $periodStart)->count(),
        ];

        $cleanupCounts = [
            'profiles' => DB::table('visitor_profiles')->count(),
            'sessions' => DB::table('visitor_sessions')->count(),
            'events' => DB::table('visitor_events')->count(),
            'page_views' => DB::table('visitor_events')->where('event_name', 'page_view')->count(),
        ];

        return view('admin.visitors.index', compact('visitors', 'stats', 'topSources', 'topLandingPages', 'topCountries', 'cleanupCounts'));
    }


    public function clearActivity(Request $request)
    {
        $request->validate([
            'confirmation' => ['required', 'in:CLEAR VISITOR ACTIVITY'],
        ]);

        $deletedEvents = 0;
        $deletedSessions = 0;

        DB::transaction(function () use (&$deletedEvents, &$deletedSessions) {
            $deletedEvents = DB::table('visitor_events')->count();
            $deletedSessions = DB::table('visitor_sessions')->count();

            DB::table('visitor_events')->delete();
            DB::table('visitor_sessions')->delete();
        });

        return redirect()->route('admin.visitors.index')->with(
            'status',
            "Visitor activity cleared: {$deletedEvents} events and {$deletedSessions} sessions deleted. Visitor profiles and admin access audit records were retained."
        );
    }

    public function deleteAll(Request $request)
    {
        $request->validate([
            'confirmation' => ['required', 'in:DELETE ALL VISITOR DATA'],
        ]);

        $deletedProfiles = 0;
        $deletedSessions = 0;
        $deletedEvents = 0;

        DB::transaction(function () use (&$deletedProfiles, &$deletedSessions, &$deletedEvents) {
            $deletedProfiles = DB::table('visitor_profiles')->count();
            $deletedSessions = DB::table('visitor_sessions')->count();
            $deletedEvents = DB::table('visitor_events')->count();

            // Session and event rows cascade from profiles. Support tickets are
            // preserved and their visitor_profile_id is set to null by the FK.
            DB::table('visitor_profiles')->delete();
        });

        return redirect()->route('admin.visitors.index')->with(
            'status',
            "Deleted {$deletedProfiles} visitor profiles, {$deletedSessions} sessions and {$deletedEvents} events. Client accounts, support tickets and admin access audit records were preserved."
        );
    }

    public function show(int $visitor)
    {
        $profile = DB::table('visitor_profiles as vp')
            ->leftJoin('users as u', 'u.id', '=', 'vp.user_id')
            ->where('vp.id', $visitor)
            ->whereNotNull('vp.consented_at')
            ->select('vp.*', 'u.name as client_name', 'u.email as client_email')
            ->first();
        abort_unless($profile, 404);

        DB::table('visitor_access_audit_logs')->insert([
            'admin_id' => auth()->id(),
            'visitor_profile_id' => $profile->id,
            'visitor_key' => $profile->visitor_key,
            'accessed_at' => now(),
        ]);

        $sessions = DB::table('visitor_sessions')->where('visitor_profile_id', $visitor)->orderByDesc('started_at')->limit(50)->get();
        $events = DB::table('visitor_events')->where('visitor_profile_id', $visitor)->orderByDesc('occurred_at')->limit(150)->get();
        $support = DB::table('support_tickets')
            ->where('visitor_profile_id', $visitor)
            ->orderByDesc('created_at')->limit(20)->get();

        return view('admin.visitors.show', compact('profile', 'sessions', 'events', 'support'));
    }
}
