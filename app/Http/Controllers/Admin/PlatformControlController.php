<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PlatformControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PlatformControlController extends Controller
{
    public function update(Request $request, string $control, PlatformControlService $controls)
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $controls->update($control, (bool) $data['enabled'], $data['reason'], (int) $request->user()->id);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['platform_control' => $exception->getMessage()]);
        }

        DB::table('admin_audit_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'action' => 'platform_control.'.($data['enabled'] ? 'enabled' : 'disabled'),
            'method' => $request->method(),
            'path' => substr($request->path(), 0, 255),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 5000),
            'created_at' => now(),
        ]);

        return back()->with('status', 'Platform control updated. '.$control.' is now '.($data['enabled'] ? 'enabled' : 'paused').'.');
    }
}
