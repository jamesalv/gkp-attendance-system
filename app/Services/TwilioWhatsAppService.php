<?php

namespace App\Services;

use Twilio\Rest\Client;
use Illuminate\Support\Facades\Log;

class TwilioWhatsAppService
{
    protected Client $client;
    protected string $from;

    public function __construct()
    {
        $sid   = config('services.twilio.sid', env('TWILIO_SID'));
        $token = config('services.twilio.token', env('TWILIO_AUTH_TOKEN'));
        $this->from = config('services.twilio.from', env('TWILIO_WHATSAPP_FROM', ''));
        $this->client = new Client($sid, $token);
    }

    /**
     * Kirim pesan WhatsApp.
     * $to dan $from harus pakai format "whatsapp:+62xxxx".
     */
    public function send(string $to, string $body): bool
    {
        try {
            $this->client->messages->create($to, [
                'from' => $this->from,
                'body' => $body,
            ]);
            return true;
        } catch (\Throwable $e) {
            Log::error('Twilio WhatsApp send failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Kirim dalam beberapa bagian jika pesan sangat panjang.
     */
    public function sendChunked(string $to, string $body, int $chunkSize = 1200): void
    {
        $body = preg_replace("/\r\n|\r|\n/", "\n", $body);
        $parts = str_split($body, $chunkSize);
        $i = 1;
        $total = count($parts);
        foreach ($parts as $part) {
            $prefix = $total > 1 ? "Bagian {$i}/{$total}\n" : '';
            $this->send($to, $prefix . $part);
            $i++;
        }
    }
}
