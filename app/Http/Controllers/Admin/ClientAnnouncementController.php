<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendClientBroadcastRecipient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientAnnouncementController extends Controller
{
    public function index()
    {
        $campaigns = DB::table('client_broadcast_campaigns')
            ->join('users as admins', 'admins.id', '=', 'client_broadcast_campaigns.created_by')
            ->select('client_broadcast_campaigns.*', 'admins.name as admin_name')
            ->selectSub(function ($query): void {
                $query->from('client_broadcast_recipients')->selectRaw('COUNT(*)')
                    ->whereColumn('campaign_id', 'client_broadcast_campaigns.id')->where('in_app_status', 'sent');
            }, 'sent_count')
            ->selectSub(function ($query): void {
                $query->from('client_broadcast_recipients')->selectRaw('COUNT(*)')
                    ->whereColumn('campaign_id', 'client_broadcast_campaigns.id')->where('email_status', 'sent');
            }, 'email_sent_count')
            ->selectSub(function ($query): void {
                $query->from('client_broadcast_recipients')->selectRaw('COUNT(*)')
                    ->whereColumn('campaign_id', 'client_broadcast_campaigns.id')
                    ->where(function ($recipient): void {
                        $recipient->where('in_app_status', 'failed')->orWhere('email_status', 'failed');
                    });
            }, 'failed_count')
            ->latest('client_broadcast_campaigns.created_at')->paginate(15);

        $clientCount = DB::table('users')->where('role', 'client')->count();
        $emailCount = DB::table('users')->where('role', 'client')->whereNotNull('email_verified_at')->whereNotNull('email')->where('email', '<>', '')->count();

        return view('admin.announcements.index', compact('campaigns', 'clientCount', 'emailCount'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'email_subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'min:3', 'max:12000'],
            'confirm_send' => ['required', 'accepted'],
        ]);

        try {
            $campaignId = DB::transaction(function () use ($request, $data): int {
                $campaignId = DB::table('client_broadcast_campaigns')->insertGetId([
                    'created_by' => $request->user()->id, 'title' => $data['title'],
                    'email_subject' => $data['email_subject'], 'message' => $data['message'],
                    'status' => 'queued', 'created_at' => now(), 'updated_at' => now(),
                ]);

                DB::table('users')->where('role', 'client')->orderBy('id')->chunk(500, function ($clients) use ($campaignId): void {
                    $rows = [];
                    foreach ($clients as $client) {
                        $rows[] = [
                            'campaign_id' => $campaignId, 'user_id' => $client->id,
                            'status' => 'pending', 'in_app_status' => 'pending',
                            'email_status' => filled($client->email) && $client->email_verified_at !== null ? 'pending' : 'skipped',
                            'created_at' => now(), 'updated_at' => now(),
                        ];
                    }
                    if ($rows) {
                        DB::table('client_broadcast_recipients')->insertOrIgnore($rows);
                    }
                });

                $recipientCount = DB::table('client_broadcast_recipients')->where('campaign_id', $campaignId)->count();
                DB::table('client_broadcast_campaigns')->where('id', $campaignId)->update([
                    'recipient_count' => $recipientCount,
                    'status' => $recipientCount > 0 ? 'queued' : 'sent',
                    'started_at' => $recipientCount === 0 ? now() : null,
                    'completed_at' => $recipientCount === 0 ? now() : null,
                    'updated_at' => now(),
                ]);

                DB::table('client_broadcast_recipients')->where('campaign_id', $campaignId)
                    ->orderBy('id')->select('id')->chunkById(200, function ($recipients): void {
                        foreach ($recipients as $recipient) {
                            // Commit recipient records and queue jobs atomically.
                            SendClientBroadcastRecipient::dispatch((int) $recipient->id)
                                ->onConnection('database');
                        }
                    });

                return $campaignId;
            }, 3);
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('admin.announcements.index')
                ->withErrors(['campaign' => 'The announcement could not be queued. No campaign was created; please try again.']);
        }

        $recipientCount = DB::table('client_broadcast_recipients')->where('campaign_id', $campaignId)->count();

        return redirect()->route('admin.announcements.index')
            ->with('status', 'Announcement accepted for automatic delivery to '.number_format($recipientCount).' client accounts. Progress updates as the background worker processes each recipient.');
    }
}
