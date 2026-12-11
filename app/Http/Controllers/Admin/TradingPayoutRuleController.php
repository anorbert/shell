<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TradingPayoutRuleController extends Controller
{
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $seconds = (int) $data['duration_minutes'] * 60;

        if (DB::table('trading_payout_rules')->where('duration_seconds', $seconds)->exists()) {
            throw ValidationException::withMessages(['duration_minutes' => 'A rule already exists for this duration. Edit or re-enable that rule instead.']);
        }

        $now = now();
        $id = DB::table('trading_payout_rules')->insertGetId([
            'duration_seconds' => $seconds,
            'profit_basis_points' => (int) round((float) $data['profit_percentage'] * 100),
            'is_enabled' => true,
            'sort_order' => $seconds,
            'updated_by' => $request->user()->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit($request, 'trading_payout_rule.created', ['rule_id' => $id, 'duration_seconds' => $seconds, 'profit_percentage' => $data['profit_percentage']]);

        return back()->with('status', 'Payout rule created. It applies to newly opened trades only.');
    }

    public function update(Request $request, int $rule)
    {
        $data = $this->validated($request);
        $before = DB::table('trading_payout_rules')->where('id', $rule)->first();
        abort_unless($before, 404);
        $seconds = (int) $data['duration_minutes'] * 60;
        if ((int) $before->duration_seconds !== $seconds && DB::table('paper_trades')->where('duration_seconds', $before->duration_seconds)->exists()) {
            throw ValidationException::withMessages(['duration_minutes' => 'This duration has trade history and cannot be renamed. Disable it and create a new duration rule instead.']);
        }

        if (DB::table('trading_payout_rules')->where('duration_seconds', $seconds)->where('id', '<>', $rule)->exists()) {
            throw ValidationException::withMessages(['duration_minutes' => 'Another rule already uses this duration.']);
        }

        DB::table('trading_payout_rules')->where('id', $rule)->update([
            'duration_seconds' => $seconds,
            'profit_basis_points' => (int) round((float) $data['profit_percentage'] * 100),
            'updated_by' => $request->user()->id,
            'updated_at' => now(),
        ]);

        $this->audit($request, 'trading_payout_rule.updated', [
            'rule_id' => $rule,
            'before_duration_seconds' => $before->duration_seconds,
            'before_profit_basis_points' => $before->profit_basis_points,
            'after_duration_seconds' => $seconds,
            'after_profit_basis_points' => (int) round((float) $data['profit_percentage'] * 100),
        ]);

        return back()->with('status', 'Payout rule updated. Open positions retain their original rate.');
    }

    public function toggle(Request $request, int $rule)
    {
        $record = DB::table('trading_payout_rules')->where('id', $rule)->first();
        abort_unless($record, 404);
        $enabled = ! (bool) $record->is_enabled;

        DB::table('trading_payout_rules')->where('id', $rule)->update([
            'is_enabled' => $enabled,
            'updated_by' => $request->user()->id,
            'updated_at' => now(),
        ]);

        $this->audit($request, $enabled ? 'trading_payout_rule.enabled' : 'trading_payout_rule.disabled', [
            'rule_id' => $rule, 'duration_seconds' => $record->duration_seconds,
            'profit_basis_points' => $record->profit_basis_points,
        ]);

        return back()->with('status', 'Payout duration '.($enabled ? 'enabled' : 'disabled').'. Existing trades are unchanged.');
    }

    public function destroy(Request $request, int $rule)
    {
        $record = DB::table('trading_payout_rules')->where('id', $rule)->first();
        abort_unless($record, 404);
        if ((bool) $record->is_enabled) {
            return back()->withErrors(['payout_rules' => 'Disable a payout rule before deleting it.']);
        }

        $used = DB::table('paper_trades')->where('duration_seconds', $record->duration_seconds)->exists();
        if ($used) {
            return back()->withErrors(['payout_rules' => 'This duration has trade history and cannot be deleted. Disable it instead.']);
        }

        DB::table('trading_payout_rules')->where('id', $rule)->delete();
        $this->audit($request, 'trading_payout_rule.deleted', [
            'rule_id' => $rule, 'duration_seconds' => $record->duration_seconds,
            'profit_basis_points' => $record->profit_basis_points,
        ]);

        return back()->with('status', 'Unused payout rule deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
            'profit_percentage' => ['required', 'numeric', 'min:0', 'max:500', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ]);
    }

    private function audit(Request $request, string $action, array $details): void
    {
        DB::table('admin_audit_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'action' => $action.': '.json_encode($details, JSON_THROW_ON_ERROR),
            'method' => $request->method(),
            'path' => substr($request->path(), 0, 255),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 5000),
            'created_at' => now(),
        ]);
    }
}
