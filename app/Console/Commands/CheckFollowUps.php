<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FollowUpRecord;
use App\Models\Member;
use App\Services\TwilioWhatsAppService;

class CheckFollowUps extends Command
{
    /**
     * Tambahkan opsi --notify dan --to=
     */
    protected $signature = 'app:check-follow-ups {--notify} {--to=}';

    protected $description = 'Check member attendance and follow-up records for members who have not attended recently.';

    public function handle()
    {
        $this->info('Checking follow-ups for members...');

        $cutoffDate = now()->subMonth();

        // 1) Hapus record follow-up untuk yang sudah hadir lagi
        $this->info('Checking returned members...');
        $returnedMembers = FollowUpRecord::whereHas('member', function ($query) use ($cutoffDate) {
            $query->where('last_attendance', '>=', $cutoffDate);
        })->get();

        foreach ($returnedMembers as $record) {
            $record->delete();
            $this->info("Deleted follow-up record for member: {$record->member->name}");
        }
        $this->info('Follow-up records for returned members deleted successfully.');

        // 2) Buat record baru untuk yang tidak hadir >= 1 bulan & tidak punya follow-up terbuka
        $this->info('Checking members who need follow-up...');
        $membersWithOpenFollowUps = FollowUpRecord::where('status', false)
            ->pluck('member_id')
            ->toArray();

        $membersToFollowUp = Member::where('last_attendance', '<', $cutoffDate)
            ->whereNotIn('id', $membersWithOpenFollowUps)
            ->get();

        foreach ($membersToFollowUp as $member) {
            FollowUpRecord::create([
                'member_id' => $member->id,
                'status'    => false,
            ]);
        }

        $count = $membersToFollowUp->count();
        $this->info('Follow-up records created for members who have not attended recently. Found: ' . $count);

        // 3) (Opsional) Kirim WhatsApp ringkasan
        if ($this->option('notify') && $count > 0) {
            $to = $this->option('to') ?: config('services.twilio.to', env('TWILIO_WHATSAPP_TO'));
            if (!$to) {
                $this->warn('No WhatsApp recipient configured. Use --to=whatsapp:+62xxxx or set TWILIO_WHATSAPP_DEFAULT_TO');
            } else {
                $this->sendWhatsappSummary($to, $membersToFollowUp);
            }
        }

        $this->info('Follow-up check completed successfully.');
        return 0;
    }

    protected function sendWhatsappSummary(string $to, $members)
    {
        /** @var TwilioWhatsAppService $wa */
        $wa = app(TwilioWhatsAppService::class);

        // Format pesan (Bahasa Indonesia)
        $lines = [];
        $lines[] = "🟡 *Daftar Jemaat Perlu Tindak Lanjut*";
        $lines[] = "Periode: >= 1 bulan tidak hadir";
        $lines[] = "Total: " . $members->count();
        $lines[] = "------------------------------";

        foreach ($members as $m) {
            $name  = $m->name ?? 'Tanpa Nama';
            $phone = $m->phone ?? '-';
            $last  = $m->last_attendance ? $m->last_attendance->timezone('Asia/Jakarta')->format('d M Y') : '-';
            $lines[] = "• {$name} ({$phone}) — terakhir hadir: {$last}";
        }

        $body = implode("\n", $lines);

        $this->info("Sending WhatsApp to {$to}...");
        $wa->send($to, $body); // aman kalau list panjang
        $this->info("WhatsApp sent.");
    }
}
