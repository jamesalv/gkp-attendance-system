<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Member;

class MembersBackfillQr extends Command
{
    protected $signature = 'app:members-backfill-qr {--chunk=200}';
    protected $description = 'Generate QR codes for members missing qr_code_path';

    public function handle(): int
    {
        $chunk = (int) $this->option('chunk') ?: 200;

        $this->info('Backfilling QR codes...');
        Member::whereNull('qr_code_path')
            ->orWhere('qr_code_path', '')
            ->orderBy('id')
            ->chunkById($chunk, function ($members) {
                foreach ($members as $member) {
                    try {
                        $ok = $member->generateQrCode(); // uses your existing flow
                        if ($ok) {
                            $this->line("✅ {$member->name} ({$member->id})");
                        } else {
                            $this->warn("⚠️ Failed for {$member->name} ({$member->id})");
                        }
                    } catch (\Throwable $e) {
                        $this->error("❌ Error {$member->id}: {$e->getMessage()}");
                    }
                }
            });

        $this->info('Done.');
        return self::SUCCESS;
    }
}
