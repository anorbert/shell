<?php

namespace App\Services;

use App\Mail\InvestmentClientNotificationMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class InvestmentClientNotificationService
{
    public function notify(User $user, string $eventKey, string $title, string $body, array $details = []): void
    {
        $inserted = DB::table('user_notifications')->insertOrIgnore([
            'user_id' => $user->id,
            'event_key' => $eventKey,
            'type' => 'investment',
            'title' => $title,
            'body' => $body,
            'data' => json_encode($details, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted && filled($user->email)) {
            DB::afterCommit(function () use ($user, $title, $body, $details): void {
                try {
                    Mail::to($user->email)->queue(
                        (new InvestmentClientNotificationMail($title, $body, $details))->afterCommit()
                    );
                } catch (\Throwable $exception) {
                    report($exception);
                }
            });
        }
    }
}
