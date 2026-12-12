<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

function investmentCryptoMethod(): int
{
    return DB::table('crypto_payment_methods')->insertGetId([
        'asset' => 'USDT', 'network' => 'TRC20', 'wallet_address' => 'TTestReceivingAddress123456789',
        'memo_label' => null, 'memo_value' => null, 'instructions' => 'Send USDT on TRC20 only.',
        'deposits_enabled' => true, 'withdrawals_enabled' => false,
        'created_at' => now(), 'updated_at' => now(),
    ]);
}

function investmentPackage(array $overrides = []): int
{
    return DB::table('investment_packages')->insertGetId(array_merge([
        'name' => 'Starter',
        'slug' => 'starter-test',
        'min_amount_usd' => '1000.00',
        'max_amount_usd' => '5000.00',
        'roi_min_percent' => '2.5000',
        'roi_max_percent' => '3.0000',
        'duration_days' => 1,
        'profit_period_days' => 1,
        'is_active' => true,
        'sort_order' => 10,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides));
}

test('client can submit an investment application without moving wallet funds', function () {
    $client = User::factory()->create();
    $packageId = investmentPackage();
    $methodId = investmentCryptoMethod();
    Storage::fake('local');
    $ledgerEntriesBefore = DB::table('ledger_entries')->count();

    $this->actingAs($client)->post('/investments/applications', [
        'package_id' => $packageId,
        'amount_usd' => '2500.00',
        'method_id' => $methodId,
        'asset_amount' => '2500.00000000',
        'payment_screenshot' => UploadedFile::fake()->image('transfer-proof.png'),
        'terms_accepted' => '1',
    ])->assertRedirect('/investments')
      ->assertSessionHas('status');

    $this->assertDatabaseHas('investment_applications', [
        'user_id' => $client->id,
        'investment_package_id' => $packageId,
        'amount_usd' => '2500.00',
        'status' => 'pending',
    ]);

    $applicationTerms = json_decode((string) DB::table('investment_applications')->where('user_id', $client->id)->value('terms_snapshot'), true);
    expect($applicationTerms['principal_lock_days'])->toBe(1);
    expect($applicationTerms['profit_period_days'])->toBe(1);
    expect($applicationTerms['calculation_method'])->toBe('simple');
    $this->assertDatabaseHas('investment_deposits', [
        'user_id' => $client->id, 'asset' => 'USDT', 'network' => 'TRC20',
        'transaction_hash' => null, 'status' => 'pending',
    ]);
    $this->assertDatabaseCount('wallet_requests', 0);
    expect(DB::table('ledger_entries')->count())->toBe($ledgerEntriesBefore);
});

test('client cannot apply for an amount outside the selected package range', function () {
    $client = User::factory()->create();
    $packageId = investmentPackage();
    $methodId = investmentCryptoMethod();

    $this->actingAs($client)->post('/investments/applications', [
        'package_id' => $packageId,
        'amount_usd' => '900.00',
        'method_id' => $methodId,
        'asset_amount' => '900.00000000',
        'payment_screenshot' => UploadedFile::fake()->image('transfer-proof.png'),
        'terms_accepted' => '1',
    ])->assertSessionHasErrors('amount_usd');

    $this->assertDatabaseCount('investment_applications', 0);
});

test('admin can manage investment applications while clients cannot access administration', function () {
    $client = User::factory()->create();
    $this->actingAs($client)->get('/admin/investments')->assertForbidden();

    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $packageId = investmentPackage();
    $applicationId = DB::table('investment_applications')->insertGetId([
        'user_id' => $client->id,
        'investment_package_id' => $packageId,
        'amount_usd' => '2000.00',
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $depositId = DB::table('investment_deposits')->insertGetId([
        'user_id' => $client->id, 'investment_application_id' => $applicationId,
        'asset' => 'USDT', 'network' => 'TRC20', 'wallet_address' => 'TTestReceivingAddress123456789',
        'asset_amount' => '2000.00000000', 'verified_asset_amount' => '2000.00000000',
        'transaction_hash' => str_repeat('c', 64),
        'status' => 'confirmed', 'verified_amount_usd' => '2000.00',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('investment_treasury_reconciliations')->insert([
        'source_type' => 'investment_principal', 'deposit_id' => $depositId,
        'reference' => 'investment-deposit:'.$depositId, 'amount_usd' => '2000.00',
        'currency' => 'USD', 'status' => 'active',
        'admin_note' => 'Verified test principal reconciliation.',
        'verified_by' => $admin->id, 'verified_at' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->actingAs($admin)->get('/admin/investments')
        ->assertOk()
        ->assertSee('Investment management')
        ->assertSee('Starter');

    $this->actingAs($admin)->post('/admin/investments/applications/'.$applicationId.'/review', [
        'status' => 'accepted',
        'admin_note' => 'Application accepted for follow-up review.',
    ])->assertSessionHas('status');

    $this->assertDatabaseHas('investment_applications', [
        'id' => $applicationId,
        'status' => 'accepted',
        'reviewed_by' => $admin->id,
    ]);

    $this->actingAs($admin)->get('/admin/investments')
        ->assertOk()
        ->assertSee('Activate investment')
        ->assertDontSee('SHELL profit reserve')
        ->assertDontSee('Activate &amp; reserve schedule');
});

test('admin can confirm an investment deposit without crediting a trading wallet', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $packageId = investmentPackage();
    $applicationId = DB::table('investment_applications')->insertGetId([
        'user_id' => $client->id, 'investment_package_id' => $packageId,
        'amount_usd' => '2000.00', 'status' => 'pending',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $depositId = DB::table('investment_deposits')->insertGetId([
        'user_id' => $client->id, 'investment_application_id' => $applicationId,
        'asset' => 'USDT', 'network' => 'TRC20', 'wallet_address' => 'TTestReceivingAddress123456789',
        'asset_amount' => '2000.00000000', 'transaction_hash' => str_repeat('d', 64),
        'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $ledgerEntriesBefore = DB::table('ledger_entries')->count();

    $this->actingAs($admin)->post('/admin/investments/deposits/'.$depositId.'/review', [
        'status' => 'confirmed',
        'transaction_hash' => 'Reviewed screenshot and payment details - manual reference ABC-123',
    ])->assertSessionHas('status');

    $this->assertDatabaseHas('investment_deposits', [
        'id' => $depositId, 'status' => 'confirmed', 'verified_amount_usd' => '2000.00',
        'verified_asset_amount' => '2000.00000000', 'transaction_hash' => 'Reviewed screenshot and payment details - manual reference ABC-123',
        'reviewed_by' => $admin->id,
    ]);
    $this->assertDatabaseHas('investment_treasury_reconciliations', [
        'deposit_id' => $depositId,
        'source_type' => 'investment_principal',
        'reference' => 'investment-deposit:'.$depositId,
        'amount_usd' => '2000.00',
        'verified_by' => $admin->id,
    ]);
    expect(DB::table('ledger_entries')->count())->toBe($ledgerEntriesBefore);
});


test('admin can record an independently attested SHELL profit reserve', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $this->actingAs($admin)->post('/admin/investments/treasury-reconciliations', [
        'amount_usd' => '25000.00000000',
        'reference' => 'BANK-RECON-INVEST-001',
        'admin_note' => 'Verified segregated company treasury statement dated today.',
        'attestation' => '1',
    ])->assertRedirect();

    $this->assertDatabaseHas('investment_treasury_reconciliations', [
        'source_type' => 'company_profit_reserve',
        'reference' => 'BANK-RECON-INVEST-001',
        'amount_usd' => '25000.00000000',
        'status' => 'active',
        'verified_by' => $admin->id,
    ]);
});


test('admin approval accepts a freeform verification reference without re-entering deposit amounts', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $packageId = investmentPackage();
    $applicationId = DB::table('investment_applications')->insertGetId([
        'user_id' => $client->id, 'investment_package_id' => $packageId,
        'amount_usd' => '2000.00', 'status' => 'pending',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $depositId = DB::table('investment_deposits')->insertGetId([
        'user_id' => $client->id, 'investment_application_id' => $applicationId,
        'asset' => 'USDT', 'network' => 'TRC20', 'wallet_address' => 'TTestReceivingAddress123456789',
        'asset_amount' => '2000.00000000', 'transaction_hash' => null,
        'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->actingAs($admin)->post('/admin/investments/deposits/'.$depositId.'/review', [
        'status' => 'confirmed',
    ])->assertSessionHasErrors('transaction_hash');

    $this->assertDatabaseHas('investment_deposits', ['id' => $depositId, 'status' => 'pending']);
    $this->assertDatabaseMissing('investment_treasury_reconciliations', ['deposit_id' => $depositId]);
});


test('admin can record a verified full crypto refund before investment activation', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $packageId = investmentPackage();
    $applicationId = DB::table('investment_applications')->insertGetId([
        'user_id' => $client->id, 'investment_package_id' => $packageId,
        'amount_usd' => '2000.00', 'status' => 'accepted',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $depositId = DB::table('investment_deposits')->insertGetId([
        'user_id' => $client->id, 'investment_application_id' => $applicationId,
        'asset' => 'USDT', 'network' => 'TRC20', 'wallet_address' => 'TTestReceivingAddress123456789',
        'asset_amount' => '2000.00000000', 'verified_asset_amount' => '2000.00000000',
        'transaction_hash' => str_repeat('a', 64), 'status' => 'confirmed',
        'verified_amount_usd' => '2000.00', 'reviewed_by' => $admin->id,
        'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('investment_treasury_reconciliations')->insert([
        'source_type' => 'investment_principal', 'deposit_id' => $depositId,
        'reference' => 'investment-deposit:'.$depositId, 'amount_usd' => '2000.00',
        'currency' => 'USD', 'status' => 'active',
        'admin_note' => 'Original principal independently verified.',
        'verified_by' => $admin->id, 'verified_at' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->actingAs($admin)->post('/admin/investments/deposits/'.$depositId.'/refund', [
        'refund_amount_usd' => '2000.00',
        'refund_asset_amount' => '2000.00000000',
        'transaction_hash' => str_repeat('b', 64),
        'reference' => 'REFUND-INV-001',
        'admin_note' => 'Full crypto refund sent and independently verified on-chain.',
        'refund_sent' => '1',
    ])->assertSessionHas('status');

    $this->assertDatabaseHas('investment_deposits', ['id' => $depositId, 'status' => 'refunded']);
    $this->assertDatabaseHas('investment_applications', ['id' => $applicationId, 'status' => 'rejected']);
    $this->assertDatabaseHas('investment_deposit_refunds', [
        'deposit_id' => $depositId,
        'refund_amount_usd' => '2000.00',
        'transaction_hash' => str_repeat('b', 64),
        'refunded_by' => $admin->id,
    ]);
    $this->assertDatabaseHas('investment_treasury_reconciliations', [
        'deposit_id' => $depositId, 'status' => 'revoked',
    ]);
    expect(DB::table('ledger_entries')->count())->toBe(0);
});

test('admin can reverify a revoked legacy principal reconciliation without a duplicate deposit key', function () {
    $client = User::factory()->create();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $packageId = investmentPackage();
    $applicationId = DB::table('investment_applications')->insertGetId([
        'user_id' => $client->id, 'investment_package_id' => $packageId,
        'amount_usd' => '2000.00', 'status' => 'accepted',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $depositId = DB::table('investment_deposits')->insertGetId([
        'user_id' => $client->id, 'investment_application_id' => $applicationId,
        'asset' => 'USDT', 'network' => 'TRC20', 'wallet_address' => 'TTestReceivingAddress123456789',
        'asset_amount' => '2000.00000000', 'verified_asset_amount' => '2000.00000000',
        'transaction_hash' => str_repeat('e', 64), 'status' => 'confirmed',
        'verified_amount_usd' => '2000.00', 'reviewed_by' => $admin->id,
        'reviewed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $reconciliationId = DB::table('investment_treasury_reconciliations')->insertGetId([
        'source_type' => 'investment_principal', 'deposit_id' => $depositId,
        'reference' => 'investment-deposit:'.$depositId, 'amount_usd' => '2000.00000000',
        'currency' => 'USD', 'status' => 'revoked',
        'admin_note' => 'Previous verification was revoked for rechecking.',
        'verified_by' => $admin->id, 'verified_at' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->actingAs($admin)->post('/admin/investments/deposits/'.$depositId.'/reconcile-principal', [
        'verified_amount_usd' => '2000.00',
        'verified_asset_amount' => '2000.00000000',
        'transaction_hash' => str_repeat('e', 64),
        'admin_note' => 'Rechecked against the original transaction and treasury records.',
    ])->assertSessionHas('status');

    $this->assertDatabaseHas('investment_treasury_reconciliations', [
        'id' => $reconciliationId,
        'deposit_id' => $depositId,
        'status' => 'active',
        'amount_usd' => '2000.00000000',
    ]);
    $this->assertDatabaseHas('investment_audit_logs', [
        'application_id' => $applicationId,
        'event' => 'legacy_principal_reconciliation_reverified',
    ]);
});

