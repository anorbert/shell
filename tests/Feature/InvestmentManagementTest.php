<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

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
        'is_active' => true,
        'sort_order' => 10,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides));
}

test('client can submit an investment application without moving wallet funds', function () {
    $client = User::factory()->create();
    $packageId = investmentPackage();
    $ledgerEntriesBefore = DB::table('ledger_entries')->count();

    $this->actingAs($client)->post('/investments/applications', [
        'package_id' => $packageId,
        'amount_usd' => '2500.00',
        'terms_accepted' => '1',
    ])->assertRedirect('/investments')
      ->assertSessionHas('status');

    $this->assertDatabaseHas('investment_applications', [
        'user_id' => $client->id,
        'investment_package_id' => $packageId,
        'amount_usd' => '2500.00',
        'status' => 'pending',
    ]);
    expect(DB::table('ledger_entries')->count())->toBe($ledgerEntriesBefore);
});

test('client cannot apply for an amount outside the selected package range', function () {
    $client = User::factory()->create();
    $packageId = investmentPackage();

    $this->actingAs($client)->post('/investments/applications', [
        'package_id' => $packageId,
        'amount_usd' => '900.00',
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
});
