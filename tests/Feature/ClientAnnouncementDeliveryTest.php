<?php

use App\Jobs\SendClientBroadcastRecipient;
use App\Mail\ClientBroadcastMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

test('broadcast sends a distinct in-app notification and email to every client', function () {
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $clients = User::factory()->count(3)->create(['role' => 'client']);

    $campaignId = DB::table('client_broadcast_campaigns')->insertGetId([
        'created_by' => $admin->id,
        'title' => 'Service update',
        'email_subject' => 'Important service update',
        'message' => 'Please review this update.',
        'recipient_count' => 3,
        'status' => 'queued',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ($clients as $client) {
        $recipientId = DB::table('client_broadcast_recipients')->insertGetId([
            'campaign_id' => $campaignId,
            'user_id' => $client->id,
            'status' => 'pending',
            'in_app_status' => 'pending',
            'email_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        (new SendClientBroadcastRecipient($recipientId))->handle();
    }

    expect(DB::table('user_notifications')->where('type', 'announcement')->count())->toBe(3);
    expect(DB::table('user_notifications')->where('event_key', 'like', 'client-broadcast:'.$campaignId.':%')->count())->toBe(3);
    expect(DB::table('client_broadcast_recipients')->where('campaign_id', $campaignId)->where('in_app_status', 'sent')->count())->toBe(3);
    expect(DB::table('client_broadcast_recipients')->where('campaign_id', $campaignId)->where('email_status', 'sent')->count())->toBe(3);
    expect(DB::table('client_broadcast_campaigns')->where('id', $campaignId)->value('status'))->toBe('sent');

    Mail::assertSent(ClientBroadcastMail::class, 3);
});

test('broadcast skips email when the client has no email but still delivers in-app', function () {
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $client = User::factory()->create(['role' => 'client', 'email' => '']);

    $campaignId = DB::table('client_broadcast_campaigns')->insertGetId([
        'created_by' => $admin->id,
        'title' => 'Service update',
        'email_subject' => 'Important service update',
        'message' => 'Please review this update.',
        'recipient_count' => 1,
        'status' => 'queued',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $recipientId = DB::table('client_broadcast_recipients')->insertGetId([
        'campaign_id' => $campaignId,
        'user_id' => $client->id,
        'status' => 'pending',
        'in_app_status' => 'pending',
        'email_status' => 'skipped',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    (new SendClientBroadcastRecipient($recipientId))->handle();

    $this->assertDatabaseHas('client_broadcast_recipients', [
        'id' => $recipientId,
        'status' => 'sent',
        'in_app_status' => 'sent',
        'email_status' => 'skipped',
    ]);
    $this->assertDatabaseHas('user_notifications', ['user_id' => $client->id, 'title' => 'Service update']);
    Mail::assertNothingSent();
});


test('admin announcement submission atomically dispatches one database job per client', function () {
    Queue::fake();

    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
    User::factory()->count(3)->create(['role' => 'client']);

    $this->actingAs($admin)->post(route('admin.announcements.store'), [
        'title' => 'Platform update',
        'email_subject' => 'Platform update',
        'message' => 'Please read this update.',
        'confirm_send' => '1',
    ])->assertRedirect(route('admin.announcements.index'));

    $this->assertDatabaseHas('client_broadcast_campaigns', [
        'title' => 'Platform update',
        'recipient_count' => 3,
        'status' => 'queued',
    ]);

    Queue::assertPushed(SendClientBroadcastRecipient::class, 3);
});
