<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlatformControlService
{
    public function defaults(): array
    {
        return [
            'demo_trading' => ['label' => 'Demo trading', 'baseline' => (bool) config('shell.paper.enabled', true)],
            'real_trading' => ['label' => 'Real trading', 'baseline' => (bool) config('shell.paper.enabled', true) && (bool) config('shell.paper.real_enabled', true)],
            'deposits' => ['label' => 'Deposits', 'baseline' => true],
            'withdrawals' => ['label' => 'Withdrawals', 'baseline' => true],
            'investment_applications' => ['label' => 'Investment applications', 'baseline' => true],
        ];
    }

    public function enabled(string $key): bool
    {
        $defaults = $this->defaults();
        if (!isset($defaults[$key])) {
            throw new RuntimeException('Unknown platform control.');
        }

        // Deployment configuration remains an upper-level emergency gate.
        // The dashboard can pause an allowed capability, never override this gate.
        if (!$defaults[$key]['baseline']) {
            return false;
        }

        $stored = DB::table('platform_controls')->where('control_key', $key)->value('is_enabled');

        return $stored === null ? true : (bool) $stored;
    }

    public function assertEnabled(string $key, string $message): void
    {
        if (!$this->enabled($key)) {
            throw new RuntimeException($message);
        }
    }

    public function states(): array
    {
        $rows = DB::table('platform_controls')
            ->leftJoin('users', 'users.id', '=', 'platform_controls.updated_by')
            ->select('platform_controls.*', 'users.name as updated_by_name')
            ->get()->keyBy('control_key');
        $states = [];

        foreach ($this->defaults() as $key => $definition) {
            $row = $rows->get($key);
            $states[$key] = [
                'label' => $definition['label'],
                'enabled' => $this->enabled($key),
                'baseline_enabled' => $definition['baseline'],
                'updated_at' => $row?->updated_at,
                'updated_by_name' => $row?->updated_by_name,
            ];
        }

        return $states;
    }

    public function update(string $key, bool $enabled, int $adminId): void
    {
        $defaults = $this->defaults();
        if (!isset($defaults[$key])) {
            throw new RuntimeException('Unknown platform control.');
        }
        if ($enabled && !$defaults[$key]['baseline']) {
            throw new RuntimeException('This capability is disabled by the deployment safety configuration and cannot be enabled from the dashboard.');
        }

        $values = [
            'is_enabled' => $enabled,
            // Keep the legacy column populated for existing schemas; reasons are no longer collected.
            'reason' => '',
            'updated_by' => $adminId,
            'updated_at' => now(),
        ];

        $exists = DB::table('platform_controls')->where('control_key', $key)->exists();
        if ($exists) {
            DB::table('platform_controls')->where('control_key', $key)->update($values);
        } else {
            DB::table('platform_controls')->insert($values + [
                'control_key' => $key,
                'created_at' => now(),
            ]);
        }
    }
}
