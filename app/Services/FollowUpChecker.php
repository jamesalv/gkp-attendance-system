<?php

namespace App\Services;

use App\Models\FollowUpRecord;
use App\Models\Member;

class FollowUpChecker
{
    /**
     * Run the follow-up check. Returns an array summary.
     */
    public function run(bool $notify = false, ?string $to = null): array
    {
        $cutoffDate = now()->subMonth();

        // 1) Delete follow-ups for returned members
        $returned = FollowUpRecord::whereHas('member', function ($q) use ($cutoffDate) {
            $q->where('last_attendance', '>=', $cutoffDate);
        })->get();

        $deleted = 0;
        foreach ($returned as $rec) {
            $rec->delete();
            $deleted++;
        }

        // 2) Create new follow-ups for absent >= 1 month (no open follow-ups)
        $openMemberIds = FollowUpRecord::where('status', false)->pluck('member_id')->toArray();
        $toCreate = Member::where('last_attendance', '<', $cutoffDate)
            ->whereNotIn('id', $openMemberIds)
            ->get();

        foreach ($toCreate as $m) {
            FollowUpRecord::create([
                'member_id' => $m->id,
                'status'    => false,
            ]);
        }

        $created = $toCreate->count();

        // 3) Optional WhatsApp summary
        if ($notify && $created > 0) {
            $to = $to ?: config('services.twilio.to', env('TWILIO_WHATSAPP_TO'));
            if ($to) {
                app(\App\Services\TwilioWhatsAppService::class)->send($to, $this->formatWhatsapp($toCreate));
            }
        }

        return [
            'deleted' => $deleted,
            'created' => $created,
            'notified' => $notify && $created > 0,
            'recipients' => $notify ? ($to ?: 'default') : null,
        ];
    }

    protected function formatWhatsapp($members): string
    {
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
        return implode("\n", $lines);
    }
}
