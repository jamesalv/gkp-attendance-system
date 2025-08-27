<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FollowUpRecord;
use App\Models\Member;

class CheckFollowUps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-follow-ups';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check member attendance and follow-up records for members who have not attended recently.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking follow-ups for members...');

        $cutoffDate = now()->subMonth();

        // 1. Automatically delete follow-up records for member who have attended again in the last month.
        $this->info('Checking returned members...');
        $returnedMembers = FollowUpRecord::whereHas('member', function ($query) use ($cutoffDate) {
            $query->where('last_attendance', '>=', $cutoffDate);
        })->get();

        foreach ($returnedMembers as $record) {
            $record->delete();
            $this->info("Deleted follow-up record for member: {$record->member->name}");
        }
        $this->info('Follow-up records for returned members deleted successfully.');

        // 2. Create follow-up records for members who have not attended in the last month.
        $this->info('Checking members who need follow-up...');
        // Get IDs of members who already have an open follow-up record to avoid duplicates
        $membersWithOpenFollowUps = FollowUpRecord::where('status', false)
            ->pluck('member_id')
            ->toArray();

        $membersToFollowUp = Member::where('last_attendance', '<', $cutoffDate)
            ->whereNotIn('id', $membersWithOpenFollowUps)
            ->get();

        foreach ($membersToFollowUp as $member) {
            FollowUpRecord::create([
                'member_id' => $member->id,
                'status' => false,
            ]);
        }

        $this->info('Follow-up records created for members who have not attended recently. Found: ' . count($membersToFollowUp));
        $this->info('Follow-up check completed successfully.');
        return 0;
    }
}
