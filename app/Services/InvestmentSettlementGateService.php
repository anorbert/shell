<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class InvestmentSettlementGateService
{
    public const FLAGS = [
        'payouts_enabled' => ['label' => 'Automatic payout processor', 'config' => 'shell.investments.payouts_enabled'],
        'legal_approval' => ['label' => 'Legal review sign-off flag', 'config' => 'shell.investments.legal_approval'],
        'funding_reconciled' => ['label' => 'Funding reconciliation sign-off flag', 'config' => 'shell.investments.funding_reconciled'],
        'ledger_signoff' => ['label' => 'Production ledger sign-off flag', 'config' => 'shell.investments.ledger_signoff'],
    ];

    public function enabled(string $key): bool
    {
        abort_unless(isset(self::FLAGS[$key]), 404);

        $stored = DB::table('investment_deployment_flags')->where('flag_key', $key)->value('enabled');

        return $stored === null
            ? (bool) config(self::FLAGS[$key]['config'], false)
            : (bool) $stored;
    }

    public function all(): array
    {
        return collect(self::FLAGS)->map(fn (array $definition, string $key): array => [
            'key' => $key,
            'label' => $definition['label'],
            'enabled' => $this->enabled($key),
        ])->values()->all();
    }

    public function allEnabled(): bool
    {
        foreach (array_keys(self::FLAGS) as $key) {
            if (!$this->enabled($key)) {
                return false;
            }
        }

        return true;
    }
}
