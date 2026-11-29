<?php

use App\\Models\\User;
use App\\Services\\InvestmentLifecycleService;\nuse App\\Services\\LedgerService;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Carbon;

function lifecycleApplication(User $client, int $packageId, string $amount = '2000.00'): int
{
    $applicationId = DB::table('investment_applications')->insertGetId([
        'user_id' => $client->id,
        'investment_package_id' => $packageId,
        'amount_usd' => $amount,
        'status' => 'accepted',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('investment_deposits')->insert([
        'user_id' => $client->id,
        'investment_application_id' => $applicationId,
        'asset' => 'USDT',
        'network' => 'TRC20',
        'wallet_address' => 'TTestReceivingAddress123456789',
        'asset_amount' => $amount,
        'transaction_hash' => str_repeat('a', 64),
        'proof_path' => null,
        'status' => 'confirmed',
        'verified_amount_usd' => $amount,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $applicationId;
}

test('activation snapshots approved terms and creates simple profit periods plus maturity principal', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $packageId = investmentPackage([
        'duration_days' => 30,
        'profit_period_days' => 10,
        'roi_min_percent' => '2.0000',
        'roi_max_percent' => '3.0000',
    ]);
    $applicationId = lifecycleApplication($client, $packageId, '2000.00');

    $investmentId = app(InvestmentLifecycleService::class)->activate($applicationId, $admin, '2.5000', app(LedgerService::class));

    $this->assertDatabaseHas('investments', [
        'id' => $investmentId,
        'application_id' => $applicationId,
        'principal_amount' => '2000.00',
        'principal_lock_days' => 30,
        'profit_period_days' => 10,
        'period_roi_percent' => '2.5000',
        'total_profit_due' => '150.00000000',
        'status' => 'active',
    ]);
    expect(DB::table('investment_payouts')->where('investment_id', $investmentId)->where('payout_type', 'profit')->count())->toBe(3);
    expect(DB::table('investment_payouts')->where('investment_id', $investmentId)->where('payout_type', 'principal')->count())->toBe(1);
    expect(DB::table('investment_payouts')->where('investment_id', $investmentId)->where('is_final', true)->count())->toBe(2);
    expect(DB::table('investment_audit_logs')->where('investment_id', $investmentId)->where('event', 'investment_activated')->exists())->toBeTrue();
    expect(DB::table('ledger_entries')->count())->toBe(4);\n    expect(DB::table('ledger_entries')->whereIn('ledger_account_id', DB::table('ledger_accounts')->where('code', 'REAL_WALLET')->pluck('id'))->count())->toBe(0);
});

test('activation rejects profit periods that do not divide the principal lock exactly', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $packageId = investmentPackage([
        'duration_days' => 30,
        'profit_period_days' => 7,
        'roi_min_percent' => '2.0000',
        'roi_max_percent' => '3.0000',
    ]);
    $applicationId = lifecycleApplication($client, $packageId, '2000.00');

    expect(fn () => app(InvestmentLifecycleService::class)->activate($applicationId, $admin, '2.5000', app(LedgerService::class)))
        ->toThrow(RuntimeException::class, 'must divide');
    $this->assertDatabaseCount('investments', 0);
});

test('due investment payouts are blocked and audited without crediting the real wallet', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $packageId = investmentPackage([
        'duration_days' => 30,
        'profit_period_days' => 10,
        'roi_min_percent' => '2.0000',
        'roi_max_percent' => '3.0000',
    ]);
    $applicationId = lifecycleApplication($client, $packageId, '2000.00');
    $investmentId = app(InvestmentLifecycleService::class)->activate($applicationId, $admin, '2.5000');
    $ledgerBefore = DB::table('ledger_entries')->count();

    Carbon::setTestNow(now()->addDays(11));
    $blocked = app(InvestmentLifecycleService::class)->blockDuePayouts();
    Carbon::setTestNow();

    expect($blocked)->toBe(1);
    $this->assertDatabaseHas('investment_payouts', [
        'investment_id' => $investmentId,
        'payout_type' => 'profit',
        'sequence_number' => 1,
        'status' => 'blocked',
    ]);
    expect(DB::table('ledger_entries')->count())->toBe($ledgerBefore);
    expect(DB::table('investment_audit_logs')->where('investment_id', $investmentId)->where('event', 'payout_blocked_by_safety_gate')->count())->toBe(1);
});
