<?php

// فایل: app/Console/Kernel.php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Cleanup old data daily at 2 AM
        $schedule->command('telegram:cleanup --days=30')->dailyAt('02:00');

        // Generate daily statistics
        $schedule->call(function () {
            \Log::info('Daily Stats', [
                'date' => now()->toDateString(),
                'users_count' => \App\Models\User::count(),
                'active_users' => \App\Models\User::whereDate('updated_at', today())->count(),
                'ai_requests' => \App\Models\AIRequest::whereDate('created_at', today())->count(),
                'conversations' => \App\Models\Conversation::whereDate('created_at', today())->count()
            ]);
        })->dailyAt('23:59');
    }
}
