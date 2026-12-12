<?php

use App\Models\User;
use App\Services\InvestmentSettlementGateService;
use Illuminate\Support\Facades\DB;

test('admin can enable and disable settlement gates with an audit trail', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->post('/admin/investments/settlement-gates/legal_approval', [
            'enabled' => 1,
            'confirm_change' => 1,
        ])
        ->assertRedirect();

    expect(app(InvestmentSettlementGateService::class)->enabled('legal_approval'))->toBeTrue();

    $audit = DB::table('investment_audit_logs')
        ->where('event', 'settlement_gate_enabled')
        ->where('actor_id', $admin->id)
        ->first();

    expect($audit)->not->toBeNull();
    expect(json_decode($audit->details, true)['flag_key'])->toBe('legal_approval');

    $this->actingAs($admin)
        ->post('/admin/investments/settlement-gates/legal_approval', [
            'enabled' => 0,
            'confirm_change' => 1,
        ])
        ->assertRedirect();

    expect(app(InvestmentSettlementGateService::class)->enabled('legal_approval'))->toBeFalse();
    expect(DB::table('investment_audit_logs')->where('event', 'settlement_gate_disabled')->where('actor_id', $admin->id)->exists())->toBeTrue();
});

test('investment payout settlement remains blocked until every deployment gate is enabled', function () {
    $gates = app(InvestmentSettlementGateService::class);

    expect($gates->allEnabled())->toBeFalse();

    foreach (array_keys(InvestmentSettlementGateService::FLAGS) as $key) {
        DB::table('investment_deployment_flags')->updateOrInsert(
            ['flag_key' => $key],
            ['enabled' => true, 'updated_by' => null, 'updated_at' => now()]
        );
    }

    expect($gates->allEnabled())->toBeTrue();

    DB::table('investment_deployment_flags')->where('flag_key', 'ledger_signoff')->update(['enabled' => false]);

    expect($gates->allEnabled())->toBeFalse();
});
