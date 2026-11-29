<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

test('clients cannot access administration operations', function () {
    $client = User::factory()->create();

    $this->actingAs($client)->get('/admin')->assertForbidden();
    $this->actingAs($client)->get('/admin/operations')->assertForbidden();
});

test('administrators can inspect market and paper trade operations', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();

    DB::table('market_quotes')->insert([
        'symbol' => 'BTCUSDT',
        'price' => '90000.000000000000',
        'provider' => 'Test provider',
        'captured_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($admin)->get('/admin/operations')
        ->assertOk()
        ->assertSee('Trading operations')
        ->assertSee('BTCUSDT')
        ->assertSee('FRESH')
        ->assertSee('Background job health')
        ->assertSee('Ledger reconciliation')
        ->assertSee('Authentication risk signals')
        ->assertSee('Queues and service signals')
        ->assertSee('Administrator activity');

    $this->assertDatabaseHas('admin_audit_logs', [
        'actor_user_id' => $admin->id,
        'path' => 'admin/operations',
    ]);
});

test('paper settlement command records its execution heartbeat', function () {
    $this->artisan('shell:paper:settle')->assertSuccessful();

    $this->assertDatabaseHas('system_job_runs', [
        'job_key' => 'paper_trade_settlement',
        'status' => 'success',
    ]);
});

test('failed login attempts are captured for administrator risk review', function () {
    $user = User::factory()->create(['password' => bcrypt('correct-password')]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])->assertSessionHasErrors('email');

    $this->assertDatabaseHas('security_events', [
        'user_id' => $user->id,
        'event_type' => 'login_failed',
    ]);
});

test('administrators can filter the operations audit trail', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();

    DB::table('admin_audit_logs')->insert([
        'actor_user_id' => $admin->id,
        'action' => 'wallet.deposit.reviewed',
        'method' => 'POST',
        'path' => 'admin/wallet-operations/1/confirm-deposit',
        'ip_address' => '192.0.2.10',
        'user_agent' => 'Test',
        'created_at' => now(),
    ]);

    $this->actingAs($admin)->get('/admin/operations?audit_action=deposit')
        ->assertOk()
        ->assertSee('wallet.deposit.reviewed')
        ->assertSee('Filter');
});
