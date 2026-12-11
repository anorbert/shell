<?php

namespace App\\Services;

use Illuminate\\Support\\Facades\\DB;
use RuntimeException;

class TradingPayoutRuleService
{
    public function activeRules()
    {
        return DB::table('trading_payout_rules')
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->orderBy('duration_seconds')
            ->get();
    }

    public function forDuration(int $durationSeconds, bool $lock = false): ?object
    {
        $query = DB::table('trading_payout_rules')
            ->where('duration_seconds', $durationSeconds)
            ->where('is_enabled', true);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function payoutBasisPoints(object $rule): int
    {
        $profitBasisPoints = (int) $rule->profit_basis_points;

        if ($profitBasisPoints < 0 || $profitBasisPoints > 50000) {
            throw new RuntimeException('The payout rule is invalid. Trading is paused until an administrator corrects it.');
        }

        return 10000 + $profitBasisPoints;
    }
}
