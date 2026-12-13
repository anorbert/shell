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
                $query->from('client_broadcast_recipients')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('campaign_id', 'client_broadcast_campaigns.id')
                    ->where('status', 'sent');
            }, 'sent_count')
            ->selectSub(function ($query): void {
                $query->from('client_broadcast_recipients')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('campaign_id', 'client_broadcast_campaigns.id')
                    ->where('status', 'failed');
            }, 'failed_count')
            ->selectSub(function ($query): void {
                $query->from('client_broadcast_recipients')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('campaign_id', 'client_broadcast_campaigns.id')
                    ->where('email_status', 'sent');
            }, 'email_sent_count')
            ->latest('client_broadcast_campaigns.created_at')
            ->paginate(15);

        $clientCount = DB::table('users')->where('role', 'client')->count();
        $emailCount = DB::table('users')->where('role', 'client')->whereNotNull('email')->where('email', '<>', '')->count();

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

        $campaignId = DB::transaction(function () use ($request, $data): int {
            $campaignId = DB::table('client_broadcast_campaigns')->insertGetId([
                'created_by' => $request->user()->id,
                'title' => $data['title'],
                'email_subject' => $data['email_subject'],
                'message' => $data['message'],
                'status' => 'queued',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('users')->where('role', 'client')->orderBy('id')->chunk(500, function ($clients) use ($campaignId): void {
                $rows = [];
                foreach ($clients as $client) {
                    $rows[] = [
                        'campaign_id' => $campaignId,
                        'user_id' => $client->id,
                        'status' => 'pending',
                        'email_status' => filled($client->email) ? 'pending' : 'skipped',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                if ($rows) {
                    DB::table('client_broadcast_recipients')->insertOrIgnore($rows);
                }
            });

            $recipientCount = DB::table('client_broadcast_recipients')->where('campaign_id', $campaignId)->count();
            DB::table('client_broadcast_campaigns')->where('id', $campaignId)->update([
                'recipient_count' => $recipientCount,
                'updated_at' => now(),
            ]);

            return $campaignId;
        }, 3);

        DB::table('client_broadcast_recipients')
            ->where('campaign_id', $campaignId)
            ->orderBy('id')
            ->select('id')
            ->chunkById(200, function ($recipients): void {
                foreach ($recipients as $recipient) {
                    SendClientBroadcastRecipient::dispatch((int) $recipient->id)->afterCommit();
                }
            });

        return redirect()->route('admin.announcements.index')
            ->with('status', 'Announcement queued for '.number_format(DB::table('client_broadcast_recipients')->where('campaign_id', $campaignId)->count()).' client accounts. Email delivery depends on the configured mail service and queue worker.');
    }
}
