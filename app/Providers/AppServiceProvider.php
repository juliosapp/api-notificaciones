<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Log;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSent::class, function ($event) {
            $symfonyMessage = $event->message;
            $headers = $symfonyMessage->getHeaders();
            
            $logId = $headers->has('X-Email-Log-ID') ? $headers->get('X-Email-Log-ID')->getBodyAsString() : null;
            
            // The real Message-ID is in the prepared headers or the message itself
            $messageId = $symfonyMessage->generateMessageId(); // This gets the ID assigned to the message
            
            \Illuminate\Support\Facades\Log::info("MessageSent Event. LogID: " . ($logId ?? 'NULL') . " | Message-ID: " . $messageId);

            if ($logId) {
                \App\Models\EmailLog::where('id', $logId)->update([
                    'message_id' => $messageId,
                ]);
            }
        });
    }
}
