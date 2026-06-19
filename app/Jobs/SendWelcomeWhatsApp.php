<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendWelcomeWhatsApp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $mobile;
    protected $message;

    public function __construct($mobile, $message)
    {
        $this->mobile = $mobile;
        $this->message = $message;
    }

    public function handle()
    {
        try {
            Http::asForm()->post('https://ezimk.com/api/create-message', [
                'appkey'  => env('WHATSAPP_APP_KEY'),
                'authkey' => env('WHATSAPP_AUTH_KEY'),
                'to'      => $this->mobile,
                'message' => $this->message,
            ]);
        } catch (\Exception $e) {
            Log::error("Queue WhatsApp Error: " . $e->getMessage());
        }
    }
}
