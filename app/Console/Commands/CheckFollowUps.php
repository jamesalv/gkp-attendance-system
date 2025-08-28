<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\FollowUpChecker;

class CheckFollowUps extends Command
{
    protected $signature = 'app:check-follow-ups {--notify} {--to=}';
    protected $description = 'Check member attendance and follow-up records for members who have not attended recently.';

    public function handle()
    {
        $notify = (bool)$this->option('notify');
        $to = $this->option('to') ?: null;

        $this->info('Checking follow-ups for members...');
        $summary = app(FollowUpChecker::class)->run($notify, $to);
        $this->info("Deleted: {$summary['deleted']} | Created: {$summary['created']}");
        if ($summary['notified']) {
            $this->info("WhatsApp sent to: {$summary['recipients']}");
        }
        $this->info('Follow-up check completed successfully.');
        return 0;
    }
}
