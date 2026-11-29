<?php

use App\Models\User;
use App\Services\InvestmentLifecycleService;
use App\Services\LedgerService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

function lifecycleTestPackage(array $overrides = []): int
{
    return DB::table('investment_packages')->insertGetId(array_merge([
        'name' => 'Lifecycle Test',
        'slug' => 'lifecycle-test-'.bin2hex(random_bytes(4)),
        'min_amount_usd' => '1000.00',
        'max_amount_usd' => '5000.00',
        'roi_min_percent' => '2.0000',
        'roi_max_percent' => '3.0000',
        'duration_days' => 30,
        'profit_period_days' => 10,
        'is_active' => true,
        'sort_order' => 10,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides));
}

function lifecycleTestApplication(User $client, int $packageId, string $amount = '2000.00'): int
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
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $packageId, '2000.00');

    $investmentId = app(InvestmentLifecycleService::class)->activate(
        $applicationId,
        $admin,
        '2.5000',
        app(LedgerService::class)
    );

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
    expect(DB::table('investment_payouts')->where('investment_id', $investmentId)->where('is_final', true)->distinct()->count('due_at'))->toBe(1);
    expect(DB::table('investment_audit_logs')->where('investment_id', $investmentId)->where('event', 'investment_activated')->exists())->toBeTrue();
    expect(DB::table('ledger_entries')->count())->toBe(4);
    expect(DB::table('ledger_entries')->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.ledger_account_id')
        ->where('ledger_accounts.code', 'REAL_WALLET')->count())->toBe(0);
});

test('activation rejects profit periods that do not divide the principal lock exactly', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage(['profit_period_days' => 7]);
    $applicationId = lifecycleTestApplication($client, $packageId, '2000.00');

    expect(fn () => app(InvestmentLifecycleService::class)->activate(
        $applicationId,
        $admin,
        '2.5000',
        app(LedgerService::class)
    ))->toThrow(RuntimeException::class, 'must divide');

    $this->assertDatabaseCount('investments', 0);
    expect(DB::table('ledger_entries')->count())->toBe(0);
});

test('due investment payouts are blocked and audited without crediting the real wallet', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $packageId, '2000.00');
    $investmentId = app(InvestmentLifecycleService::class)->activate(
        $applicationId,
        $admin,
        '2.5000',
        app(LedgerService::class)
    );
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


test('maturity blocks final profit and principal together and moves investment to settlement pending', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $packageId, '2000.00');
    $investmentId = app(InvestmentLifecycleService::class)->activate(
        $applicationId,
        $admin,
        '2.5000',
        app(LedgerService::class)
    );

    Carbon::setTestNow(now()->addDays(31));
    $blocked = app(InvestmentLifecycleService::class)->blockDuePayouts();
    Carbon::setTestNow();

    expect($blocked)->toBe(4);
    $this->assertDatabaseHas('investments', [
        'id' => $investmentId,
        'status' => 'settlement_pending',
    ]);
    expect(DB::table('investment_payouts')->where('investment_id', $investmentId)->where('status', 'blocked')->count())->toBe(4);
    expect(DB::table('investment_audit_logs')->where('investment_id', $investmentId)->where('event', 'maturity_reached_waiting_for_settlement')->count())->toBe(1);
});


test('activation uses the client application snapshot even if an admin later edits the package', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $packageId, '2000.00');

    DB::table('investment_applications')->where('id', $applicationId)->update([
        'terms_snapshot' => json_encode([
            'package_id' => $packageId,
            'package_name' => 'Lifecycle Test',
            'principal_lock_days' => 30,
            'profit_period_days' => 10,
            'roi_min_percent' => '2.0000',
            'roi_max_percent' => '3.0000',
            'calculation_method' => 'simple',
        ], JSON_THROW_ON_ERROR),
    ]);
    DB::table('investment_packages')->where('id', $packageId)->update([
        'duration_days' => 20,
        'profit_period_days' => 5,
        'roi_min_percent' => '1.0000',
        'roi_max_percent' => '1.5000',
    ]);

    $investmentId = app(InvestmentLifecycleService::class)->activate(
        $applicationId,
        $admin,
        '2.5000',
        app(LedgerService::class)
    );

    $this->assertDatabaseHas('investments', [
        'id' => $investmentId,
        'principal_lock_days' => 30,
        'profit_period_days' => 10,
        'period_roi_percent' => '2.5000',
        'total_profit_due' => '150.00000000',
    ]);
});
