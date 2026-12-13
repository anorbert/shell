<?php

namespace App\Jobs;

use App\Mail\ClientBroadcastMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendClientBroadcastRecipient implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;
    public int $timeout = 120;

    public function __construct(public int $recipientId)
    {
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(): void
    {
        $recipient = DB::table('client_broadcast_recipients')
            ->join('client_broadcast_campaigns', 'client_broadcast_campaigns.id', '=', 'client_broadcast_recipients.campaign_id')
            ->join('users', 'users.id', '=', 'client_broadcast_recipients.user_id')
            ->where('client_broadcast_recipients.id', $this->recipientId)
            ->select(
                'client_broadcast_recipients.*', 'client_broadcast_campaigns.title',
                'client_broadcast_campaigns.email_subject', 'client_broadcast_campaigns.message',
                'client_broadcast_campaigns.created_by', 'users.name as client_name', 'users.email as client_email'
            )->first();

        if (! $recipient || ($recipient->status === 'sent'
            && $recipient->in_app_status === 'sent'
            && in_array($recipient->email_status, ['sent', 'skipped'], true))) {
            return;
        }

        DB::table('client_broadcast_campaigns')->where('id', $recipient->campaign_id)
            ->whereNull('started_at')->update([
                'started_at' => now(), 'status' => 'sending', 'updated_at' => now(),
            ]);

        if ($recipient->in_app_status !== 'sent') {
            $legacyEventKey = 'client-broadcast:'.$recipient->campaign_id;
            $legacyNotificationExists = DB::table('user_notifications')
                ->where('user_id', $recipient->user_id)
                ->where('event_key', $legacyEventKey)
                ->exists();

            if (! $legacyNotificationExists) {
                DB::table('user_notifications')->insertOrIgnore([
                    'user_id' => $recipient->user_id,
                    // event_key is globally unique: include the recipient ID.
                    'event_key' => 'client-broadcast:'.$recipient->campaign_id.':'.$recipient->user_id,
                    'type' => 'announcement', 'title' => $recipient->title, 'body' => $recipient->message,
                    'data' => json_encode(['campaign_id' => $recipient->campaign_id], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('client_broadcast_recipients')->where('id', $this->recipientId)
                ->update(['in_app_status' => 'sent', 'updated_at' => now()]);
        }

        if (filled($recipient->client_email) && $recipient->email_status !== 'sent') {
            Mail::to($recipient->client_email)->send(new ClientBroadcastMail(
                $recipient->email_subject, $recipient->message,
                (string) (DB::table('users')->where('id', $recipient->created_by)->value('name') ?: 'SHELL Administration')
            ));

            DB::table('client_broadcast_recipients')->where('id', $this->recipientId)
                ->update(['email_status' => 'sent', 'updated_at' => now()]);
        } elseif (! filled($recipient->client_email) && $recipient->email_status !== 'skipped') {
            DB::table('client_broadcast_recipients')->where('id', $this->recipientId)
                ->update(['email_status' => 'skipped', 'updated_at' => now()]);
        }

        $this->refreshRecipientStatus((int) $recipient->campaign_id);
    }

    public function failed(Throwable $exception): void
    {
        $campaignId = DB::table('client_broadcast_recipients')->where('id', $this->recipientId)->value('campaign_id');

        DB::table('client_broadcast_recipients')->where('id', $this->recipientId)->update([
            'in_app_status' => DB::raw("CASE WHEN in_app_status = 'sent' THEN 'sent' ELSE 'failed' END"),
            'email_status' => DB::raw("CASE WHEN email_status IN ('sent', 'skipped') THEN email_status ELSE 'failed' END"),
            'status' => 'failed',
            'failure_reason' => mb_substr($exception->getMessage(), 0, 4000),
            'processed_at' => now(), 'updated_at' => now(),
        ]);

        if ($campaignId) {
            $this->refreshCampaignStatus((int) $campaignId);
        }
    }

    private function refreshRecipientStatus(int $campaignId): void
    {
        $recipient = DB::table('client_broadcast_recipients')->where('id', $this->recipientId)->first();
        if (! $recipient) {
            return;
        }

        $complete = $recipient->in_app_status === 'sent'
            && in_array($recipient->email_status, ['sent', 'skipped'], true);

        DB::table('client_broadcast_recipients')->where('id', $this->recipientId)->update([
            'status' => $complete ? 'sent' : 'pending',
            'failure_reason' => null, 'processed_at' => $complete ? now() : null, 'updated_at' => now(),
        ]);

        $this->refreshCampaignStatus($campaignId);
    }

    private function refreshCampaignStatus(int $campaignId): void
    {
        $counts = DB::table('client_broadcast_recipients')->where('campaign_id', $campaignId)
            ->selectRaw("SUM(status = 'pending') as pending_count")
            ->selectRaw("SUM(status = 'failed') as failed_count")->first();

        if ((int) ($counts->pending_count ?? 0) > 0) {
            DB::table('client_broadcast_campaigns')->where('id', $campaignId)
                ->update(['status' => 'sending', 'updated_at' => now()]);
            return;
        }

        DB::table('client_broadcast_campaigns')->where('id', $campaignId)->update([
            'status' => (int) ($counts->failed_count ?? 0) > 0 ? 'completed_with_errors' : 'sent',
            'completed_at' => now(), 'updated_at' => now(),
        ]);
    }
}
