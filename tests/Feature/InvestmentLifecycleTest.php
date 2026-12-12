<?php

use App\Models\User;
use App\Services\InvestmentFundingService;
use App\Services\InvestmentLifecycleService;
use App\Services\LedgerService;
use App\Services\ManualWalletService;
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

function lifecycleTestApplication(User $client, User $admin, int $packageId, string $amount = '2000.00'): int
{
    $applicationId = DB::table('investment_applications')->insertGetId([
        'user_id' => $client->id,
        'investment_package_id' => $packageId,
        'amount_usd' => $amount,
        'status' => 'accepted',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $depositId = DB::table('investment_deposits')->insertGetId([
        'user_id' => $client->id,
        'investment_application_id' => $applicationId,
        'asset' => 'USDT',
        'network' => 'TRC20',
        'wallet_address' => 'TTestReceivingAddress123456789',
        'asset_amount' => $amount,
        'verified_asset_amount' => $amount,
        'transaction_hash' => str_repeat('a', 64),
        'proof_path' => null,
        'status' => 'confirmed',
        'verified_amount_usd' => $amount,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('investment_treasury_reconciliations')->insert([
        'source_type' => 'investment_principal',
        'deposit_id' => $depositId,
        'reference' => 'investment-deposit:'.$depositId,
        'amount_usd' => $amount,
        'currency' => 'USD',
        'status' => 'active',
        'admin_note' => 'Test principal chain and custody reconciliation.',
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $applicationId;
}

function lifecycleTestProfitReserve(User $admin, string $amount = '1000.00000000'): int
{
    return DB::table('investment_treasury_reconciliations')->insertGetId([
        'source_type' => 'company_profit_reserve',
        'deposit_id' => null,
        'reference' => 'test-profit-reserve-'.bin2hex(random_bytes(4)),
        'amount_usd' => $amount,
        'currency' => 'USD',
        'status' => 'active',
        'admin_note' => 'Test segregated SHELL profit reserve reconciliation.',
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function lifecycleActivate(int $applicationId, User $admin, int $profitReserveId): int
{
    return app(InvestmentLifecycleService::class)->activate(
        $applicationId,
        $admin,
        '2.5000',
        app(LedgerService::class),
        app(InvestmentFundingService::class)
    );
}

function lifecycleProcessDue(): int
{
    return app(InvestmentLifecycleService::class)->processDuePayouts(
        app(LedgerService::class),
        app(InvestmentFundingService::class),
        app(ManualWalletService::class)
    );
}

test('activation snapshots approved terms and generates profit and principal maturity without reserve funding', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $packageId, '2000.00');
    $profitReserveId = lifecycleTestProfitReserve($admin, '1000.00000000');

    $investmentId = lifecycleActivate($applicationId, $admin, $profitReserveId);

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
    expect(DB::table('investment_funding_reservations')->whereIn('payout_id',
        DB::table('investment_payouts')->where('investment_id', $investmentId)->select('id'))->count())->toBe(0);
    expect(DB::table('investment_audit_logs')->where('investment_id', $investmentId)->where('event', 'investment_activated')->exists())->toBeTrue();
    expect(DB::table('ledger_entries')->count())->toBe(4);
    expect(DB::table('ledger_entries')->join('ledger_accounts', 'ledger_accounts.id', '=', 'ledger_entries.ledger_account_id')
        ->where('ledger_accounts.code', 'REAL_WALLET')->count())->toBe(0);
});

test('activation rejects profit periods that do not divide the principal lock exactly', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage(['profit_period_days' => 7]);
    $applicationId = lifecycleTestApplication($client, $admin, $packageId, '2000.00');
    $profitReserveId = lifecycleTestProfitReserve($admin);

    expect(fn () => lifecycleActivate($applicationId, $admin, $profitReserveId))
        ->toThrow(RuntimeException::class, 'must divide');

    $this->assertDatabaseCount('investments', 0);
    expect(DB::table('ledger_entries')->count())->toBe(0);
});

test('activation does not require a company profit reserve to generate the payout schedule', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $packageId, '2000.00');
    $profitReserveId = lifecycleTestProfitReserve($admin, '149.99000000');

    $investmentId = lifecycleActivate($applicationId, $admin, $profitReserveId);

    $this->assertDatabaseHas('investments', ['id' => $investmentId, 'status' => 'active']);
    expect(DB::table('investment_payouts')->where('investment_id', $investmentId)->count())->toBe(4);
    expect(DB::table('investment_funding_reservations')->whereIn('payout_id',
        DB::table('investment_payouts')->where('investment_id', $investmentId)->select('id'))->count())->toBe(0);
});

test('scheduled payouts remain unpaid while production settlement gates are off', function () {
    config([
        'shell.investments.payouts_enabled' => false,
        'shell.investments.legal_approval' => false,
        'shell.investments.funding_reconciled' => false,
        'shell.investments.ledger_signoff' => false,
    ]);

    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $packageId, '2000.00');
    $profitReserveId = lifecycleTestProfitReserve($admin);
    $investmentId = lifecycleActivate($applicationId, $admin, $profitReserveId);
    $ledgerBefore = DB::table('ledger_entries')->count();

    Carbon::setTestNow(now()->addDays(11));
    $processed = lifecycleProcessDue();
    Carbon::setTestNow();

    expect($processed)->toBe(0);
    $this->assertDatabaseHas('investment_payouts', [
        'investment_id' => $investmentId,
        'payout_type' => 'profit',
        'sequence_number' => 1,
        'status' => 'scheduled',
    ]);
    expect(DB::table('ledger_entries')->count())->toBe($ledgerBefore);
    $this->assertDatabaseHas('investments', ['id' => $investmentId, 'status' => 'active']);
});

test('matured investments enter settlement pending while payout gates are disabled', function () {
    config([
        'shell.investments.payouts_enabled' => false,
        'shell.investments.legal_approval' => false,
        'shell.investments.funding_reconciled' => false,
        'shell.investments.ledger_signoff' => false,
    ]);

    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $packageId, '2000.00');
    $profitReserveId = lifecycleTestProfitReserve($admin);
    $investmentId = lifecycleActivate($applicationId, $admin, $profitReserveId);
    $ledgerBefore = DB::table('ledger_entries')->count();

    Carbon::setTestNow(now()->addDays(31));
    expect(lifecycleProcessDue())->toBe(0);
    Carbon::setTestNow();

    $this->assertDatabaseHas('investments', ['id' => $investmentId, 'status' => 'settlement_pending']);
    expect(DB::table('investment_payouts')->where('investment_id', $investmentId)->where('status', 'scheduled')->count())->toBe(4);
    expect(DB::table('investment_audit_logs')->where('investment_id', $investmentId)
        ->where('event', 'maturity_reached_waiting_for_settlement')->count())->toBe(1);
    expect(DB::table('ledger_entries')->count())->toBe($ledgerBefore);
});

test('profit periods credit the real wallet once and maturity combines final profit with principal', function () {
    config([
        'shell.investments.payouts_enabled' => true,
        'shell.investments.legal_approval' => true,
        'shell.investments.funding_reconciled' => true,
        'shell.investments.ledger_signoff' => true,
    ]);

    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $packageId, '2000.00');
    $profitReserveId = lifecycleTestProfitReserve($admin);
    $investmentId = lifecycleActivate($applicationId, $admin, $profitReserveId);

    Carbon::setTestNow(now()->addDays(11));
    expect(lifecycleProcessDue())->toBe(1);
    expect(lifecycleProcessDue())->toBe(0);
    Carbon::setTestNow();

    $walletId = (int) DB::table('ledger_accounts')->where('owner_key', 'USER:'.$client->id)
        ->where('code', 'REAL_WALLET')->where('currency', 'USD')->value('id');
    expect(app(LedgerService::class)->normalBalanceUnits($walletId))->toBe(5000000000);

    Carbon::setTestNow(now()->addDays(31));
    expect(lifecycleProcessDue())->toBe(3);
    expect(lifecycleProcessDue())->toBe(0);
    Carbon::setTestNow();

    $finalProfit = DB::table('investment_payouts')->where('investment_id', $investmentId)
        ->where('payout_type', 'profit')->where('is_final', true)->first();
    $principal = DB::table('investment_payouts')->where('investment_id', $investmentId)
        ->where('payout_type', 'principal')->first();

    expect($finalProfit->status)->toBe('paid');
    expect($principal->status)->toBe('paid');
    expect($finalProfit->ledger_transaction_id)->toBe($principal->ledger_transaction_id);
    $this->assertDatabaseHas('investments', [
        'id' => $investmentId,
        'status' => 'settled',
        'total_profit_paid' => '150.00000000',
        'principal_returned' => '2000.00000000',
    ]);
    expect(app(LedgerService::class)->normalBalanceUnits($walletId))->toBe(215000000000);
});

test('activation uses the client application snapshot even if an admin later edits the package', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $packageId, '2000.00');
    $profitReserveId = lifecycleTestProfitReserve($admin);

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

    $investmentId = lifecycleActivate($applicationId, $admin, $profitReserveId);

    $this->assertDatabaseHas('investments', [
        'id' => $investmentId,
        'principal_lock_days' => 30,
        'profit_period_days' => 10,
        'period_roi_percent' => '2.5000',
        'total_profit_due' => '150.00000000',
    ]);
});


test('an unpaid payout reservation can be released and safely reallocated', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $packageId, '2000.00');
    $profitReserveId = lifecycleTestProfitReserve($admin);
    $investmentId = lifecycleActivate($applicationId, $admin, $profitReserveId);
    $payout = DB::table('investment_payouts')->where('investment_id', $investmentId)
        ->where('payout_type', 'profit')->where('sequence_number', 1)->first();

    app(InvestmentFundingService::class)->releasePayoutReservation(
        (int) $payout->id, $admin, 'Correcting the treasury allocation before settlement.'
    );
    $this->assertDatabaseHas('investment_payouts', ['id' => $payout->id, 'status' => 'scheduled']);
    $this->assertDatabaseHas('investment_funding_reservations', ['payout_id' => $payout->id, 'status' => 'released']);

    app(InvestmentFundingService::class)->reservePayout((int) $payout->id, $admin, $profitReserveId);
    $this->assertDatabaseHas('investment_payouts', ['id' => $payout->id, 'status' => 'reserved']);
    $this->assertDatabaseHas('investment_funding_reservations', ['payout_id' => $payout->id, 'status' => 'reserved']);
    expect(DB::table('investment_audit_logs')->where('investment_id', $investmentId)
        ->where('event', 'payout_funding_released')->exists())->toBeTrue();
});


test('unused company profit reserve can be revoked but allocated reserve cannot', function () {
    $admin = User::factory()->create();
    $unusedReserveId = lifecycleTestProfitReserve($admin, '500.00000000');
    app(InvestmentFundingService::class)->revokeCompanyProfitReserve(
        $unusedReserveId, $admin, 'This reserve was entered against the wrong treasury account.'
    );
    $this->assertDatabaseHas('investment_treasury_reconciliations', [
        'id' => $unusedReserveId, 'status' => 'revoked',
    ]);

    $client = User::factory()->create();
    $packageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $packageId, '2000.00');
    $allocatedReserveId = lifecycleTestProfitReserve($admin, '1000.00000000');
    lifecycleActivate($applicationId, $admin, $allocatedReserveId);

    expect(fn () => app(InvestmentFundingService::class)->revokeCompanyProfitReserve(
        $allocatedReserveId, $admin, 'Attempt to revoke a reserve already backing payouts.'
    ))->toThrow(RuntimeException::class, 'Release all unpaid reservations first');

    $this->assertDatabaseHas('investment_treasury_reconciliations', [
        'id' => $allocatedReserveId, 'status' => 'active',
    ]);
});



test('hybrid upgrade reserves real wallet first, verifies crypto remainder and updates the same investment with package maximum ROI', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $initialPackageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $initialPackageId, '2000.00');
    $initialProfitReserveId = lifecycleTestProfitReserve($admin, '1000.00000000');
    $investmentId = lifecycleActivate($applicationId, $admin, $initialProfitReserveId);

    $ledger = app(LedgerService::class);
    $wallet = $ledger->realWallet($client, 'USD');
    $capital = $ledger->system('TEST_UPGRADE_WALLET_CAPITAL', 'USD', 'debit');
    $ledger->post('test:upgrade-wallet-fund:'.$client->id, 'Fund REAL Wallet for upgrade test', [
        ['account_id' => $capital, 'side' => 'debit', 'amount' => '300.00000000'],
        ['account_id' => $wallet, 'side' => 'credit', 'amount' => '300.00000000'],
    ], ['user_id' => $client->id]);

    $newPackageId = lifecycleTestPackage([
        'name' => 'Higher Tier Test',
        'slug' => 'higher-tier-test-'.bin2hex(random_bytes(4)),
        'min_amount_usd' => '3000.00',
        'max_amount_usd' => '8000.00',
        'roi_min_percent' => '3.0000',
        'roi_max_percent' => '4.0000',
        'duration_days' => 20,
        'profit_period_days' => 10,
        'sort_order' => 20,
    ]);
    $methodId = DB::table('crypto_payment_methods')->insertGetId([
        'asset' => 'USDT', 'network' => 'TRC20', 'wallet_address' => 'TUpgradeTestReceivingAddress',
        'deposits_enabled' => true, 'withdrawals_enabled' => false,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $upgrades = app(\App\Services\InvestmentUpgradeService::class);
    $upgradeId = $upgrades->create($client, $investmentId, $newPackageId, '3000.00000000', [
        'method_id' => $methodId, 'asset_amount' => '700.00000000', 'proof_path' => 'investment-proofs/upgrade-test.png',
    ], $ledger);

    $upgrade = DB::table('investment_upgrades')->where('id', $upgradeId)->first();
    expect($upgrade->status)->toBe('pending_funding')
        ->and(\App\Support\Decimal::units((string) $upgrade->wallet_amount))->toBe(30000000000)
        ->and(\App\Support\Decimal::units((string) $upgrade->external_amount))->toBe(70000000000)
        ->and($ledger->normalBalanceUnits($wallet))->toBe(0);

    $deposit = DB::table('investment_deposits')->where('investment_application_id', $upgrade->application_id)->first();
    DB::table('investment_deposits')->where('id', $deposit->id)->update([
        'status' => 'confirmed', 'verified_amount_usd' => '700.00',
        'verified_asset_amount' => '700.00000000', 'transaction_hash' => str_repeat('b', 64),
        'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('investment_treasury_reconciliations')->insert([
        'source_type' => 'investment_upgrade_external', 'deposit_id' => $deposit->id,
        'investment_id' => $investmentId, 'reference' => 'investment-upgrade-deposit:'.$deposit->id,
        'amount_usd' => '700.00000000', 'currency' => 'USD', 'status' => 'active',
        'admin_note' => 'Test verified external upgrade contribution.', 'verified_by' => $admin->id,
        'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('investment_upgrades')->where('id', $upgradeId)->update(['status' => 'pending_admin_activation']);
    $newProfitReserveId = lifecycleTestProfitReserve($admin, '1000.00000000');

    $activatedInvestmentId = $upgrades->activate($upgradeId, $admin, $ledger);

    expect($activatedInvestmentId)->toBe($investmentId);
    $this->assertDatabaseHas('investments', [
        'id' => $investmentId, 'principal_amount' => '3000.00000000',
        'period_roi_percent' => '4.0000', 'principal_lock_days' => 20,
        'profit_period_days' => 10, 'total_profit_due' => '240.00000000',
        'status' => 'active',
    ]);
    $this->assertDatabaseHas('investment_upgrades', ['id' => $upgradeId, 'status' => 'activated']);
    $this->assertDatabaseHas('investment_treasury_reconciliations', [
        'source_type' => 'investment_principal', 'investment_id' => $investmentId,
        'amount_usd' => '3000.00000000', 'status' => 'active',
    ]);
    $this->assertDatabaseHas('investment_treasury_reconciliations', [
        'deposit_id' => $deposit->id, 'source_type' => 'investment_upgrade_external', 'status' => 'revoked',
    ]);
    expect(DB::table('investment_payouts')->where('investment_id', $investmentId)->where('payout_type', 'profit')->where('status', 'cancelled')->count())->toBe(3)
        ->and(DB::table('investment_payouts')->where('investment_id', $investmentId)->where('payout_type', 'profit')->where('status', 'reserved')->count())->toBe(2)
        ->and(DB::table('investment_funding_reservations')->where('reconciliation_reference', 'investment-upgrade-principal:'.$investmentId.':'.$upgradeId)->where('status', 'reserved')->count())->toBe(1)
        ->and($ledger->normalBalanceUnits($wallet))->toBe(0);
});



test('wallet-only upgrade activates automatically from an existing approved profit reserve', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $initialPackageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $initialPackageId, '2000.00');
    $profitReserveId = lifecycleTestProfitReserve($admin, '1000.00000000');
    $investmentId = lifecycleActivate($applicationId, $admin, $profitReserveId);

    $ledger = app(LedgerService::class);
    $wallet = $ledger->realWallet($client, 'USD');
    $capital = $ledger->system('TEST_WALLET_ONLY_UPGRADE_CAPITAL', 'USD', 'debit');
    $ledger->post('test:wallet-only-upgrade-fund:'.$client->id, 'Fund REAL Wallet for wallet-only upgrade test', [
        ['account_id' => $capital, 'side' => 'debit', 'amount' => '1000.00000000'],
        ['account_id' => $wallet, 'side' => 'credit', 'amount' => '1000.00000000'],
    ], ['user_id' => $client->id]);

    $newPackageId = lifecycleTestPackage([
        'name' => 'Wallet Upgrade Tier',
        'slug' => 'wallet-upgrade-tier-'.bin2hex(random_bytes(4)),
        'min_amount_usd' => '3000.00',
        'max_amount_usd' => '8000.00',
        'roi_min_percent' => '3.0000',
        'roi_max_percent' => '4.0000',
        'duration_days' => 20,
        'profit_period_days' => 10,
        'sort_order' => 20,
    ]);

    $upgradeId = app(\App\Services\InvestmentUpgradeService::class)->create(
        $client, $investmentId, $newPackageId, '3000.00000000', null, $ledger
    );

    $this->assertDatabaseHas('investment_upgrades', [
        'id' => $upgradeId, 'status' => 'activated',
        'wallet_amount' => '1000.00000000', 'external_amount' => '0.00000000',
        'reviewed_by' => null,
    ]);
    $this->assertDatabaseHas('investments', [
        'id' => $investmentId, 'principal_amount' => '3000.00000000',
        'period_roi_percent' => '4.0000', 'total_profit_due' => '240.00000000',
    ]);
    expect($ledger->normalBalanceUnits($wallet))->toBe(0)
        ->and(DB::table('investment_upgrades')->where('id', $upgradeId)->value('activation_transaction_id'))->not->toBeNull();
});

test('upgrade activation safely repairs a missing principal reconciliation from the confirmed deposit and ledger chain', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $initialPackageId = lifecycleTestPackage();
    $applicationId = lifecycleTestApplication($client, $admin, $initialPackageId, '2000.00');

    $ledger = app(LedgerService::class);
    $investmentId = app(InvestmentLifecycleService::class)->activate(
        $applicationId,
        $admin,
        '2.5000',
        $ledger,
        app(InvestmentFundingService::class)
    );

    $originalReconciliation = DB::table('investment_treasury_reconciliations')
        ->where('deposit_id', DB::table('investments')->where('id', $investmentId)->value('deposit_id'))
        ->where('source_type', 'investment_principal')->first();
    expect($originalReconciliation)->not->toBeNull();

    $wallet = $ledger->realWallet($client, 'USD');
    $capital = $ledger->system('TEST_PRINCIPAL_RECOVERY_CAPITAL', 'USD', 'debit');
    $ledger->post('test:principal-recovery-wallet:'.$client->id, 'Fund REAL Wallet for principal recovery test', [
        ['account_id' => $capital, 'side' => 'debit', 'amount' => '1000.00000000'],
        ['account_id' => $wallet, 'side' => 'credit', 'amount' => '1000.00000000'],
    ], ['user_id' => $client->id]);

    $newPackageId = lifecycleTestPackage([
        'name' => 'Principal Recovery Upgrade',
        'slug' => 'principal-recovery-'.bin2hex(random_bytes(4)),
        'min_amount_usd' => '3000.00',
        'max_amount_usd' => '8000.00',
        'roi_min_percent' => '3.0000',
        'roi_max_percent' => '4.0000',
        'duration_days' => 20,
        'profit_period_days' => 10,
        'sort_order' => 20,
    ]);

    $upgrades = app(\\App\\Services\\InvestmentUpgradeService::class);
    $upgradeId = $upgrades->create($client, $investmentId, $newPackageId, '3000.00000000', null, $ledger);

    DB::table('investment_treasury_reconciliations')->where('id', $originalReconciliation->id)
        ->update(['status' => 'revoked', 'updated_at' => now()]);

    expect($upgrades->activate($upgradeId, $admin, $ledger))->toBe($investmentId);

    $this->assertDatabaseHas('investment_upgrades', ['id' => $upgradeId, 'status' => 'activated']);
    $this->assertDatabaseHas('investments', [
        'id' => $investmentId,
        'principal_amount' => '3000.00000000',
        'period_roi_percent' => '4.0000',
    ]);
    $this->assertDatabaseHas('investment_treasury_reconciliations', [
        'source_type' => 'investment_principal',
        'investment_id' => $investmentId,
        'deposit_id' => null,
        'amount_usd' => '3000.00000000',
        'status' => 'active',
    ]);
    $this->assertDatabaseHas('investment_audit_logs', [
        'investment_id' => $investmentId,
        'event' => 'principal_reconciliation_recovered_from_ledger',
    ]);
    expect($ledger->normalBalanceUnits($wallet))->toBe(0);
});

