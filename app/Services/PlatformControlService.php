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
            'real_trading' => ['label' => 'Real trading', 'baseline' => (bool) config('shell.paper.enabled', true) && (bool) config('shell.paper.real_enabled', false)],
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

        // Environment configuration is an upper safety boundary. The database
        // may pause a capability, but cannot override a disabled deployment flag.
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
        $rows = DB::table('platform_controls')->get()->keyBy('control_key');
        $states = [];

        foreach ($this->defaults() as $key => $definition) {
            $row = $rows->get($key);
            $states[$key] = [
                'label' => $definition['label'],
                'enabled' => $this->enabled($key),
                'baseline_enabled' => $definition['baseline'],
                'reason' => $row?->reason,
                'updated_at' => $row?->updated_at,
            ];
        }

        return $states;
    }

    public function update(string $key, bool $enabled, string $reason, int $adminId): void
    {
        $defaults = $this->defaults();
        if (!isset($defaults[$key])) {
            throw new RuntimeException('Unknown platform control.');
        }
        if ($enabled && !$defaults[$key]['baseline']) {
            throw new RuntimeException('This capability is disabled by the deployment safety configuration and cannot be enabled from the dashboard.');
        }

        DB::table('platform_controls')->updateOrInsert(
            ['control_key' => $key],
            [
                'is_enabled' => $enabled,
                'reason' => trim($reason),
                'updated_by' => $adminId,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
