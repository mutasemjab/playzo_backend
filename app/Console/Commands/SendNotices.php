<?php

namespace App\Console\Commands;

use App\Services\Notifications\ChallengeReminders;
use App\Services\Notifications\DeliverNotices;
use App\Services\Notifications\PublishNotices;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendNotices extends Command
{
    protected $signature = 'playzo:notifications {--limit=500 : Maximum device requests in this run}';

    protected $description = 'Publish due inbox messages and deliver opted-in Firebase notifications';

    public function handle(ChallengeReminders $reminders, PublishNotices $publish, DeliverNotices $delivery): int
    {
        $reminders->schedule();
        $publish->run();
        $sent = $delivery->run(max(1, min(2000, (int) $this->option('limit'))));
        DB::table('notice_schedules')->where('id', 1)->update(['last_tick' => now()]);
        $this->info("FCM accepted {$sent} notification(s).");

        return self::SUCCESS;
    }
}
