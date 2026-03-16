<?php

namespace App\Mail;

use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TemplateMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public EmailLog $log)
    {
        //
    }

    public function envelope(): Envelope
    {
        $template = $this->log->template;
        $subject = $this->replaceVariables($template->subject ?? $this->log->subject, $this->log->payload);

        $from = null;
        if ($template && $template->from_email) {
            $from = new Address($template->from_email, $template->from_name ?? config('mail.from.name'));
        }

        $cc = [];
        if ($template && $template->cc_email) {
            $cc = array_map('trim', explode(',', $template->cc_email));
        }

        return (new Envelope(
            from: $from,
            subject: $subject,
            cc: $cc,
        ))->using(function ($message) {
            $message->getHeaders()->addTextHeader('X-Email-Log-ID', $this->log->id);
        });
    }

    public function content(): Content
    {
        $template = $this->log->template;
        $content = $this->replaceVariables($template->content ?? '', $this->log->payload);

        return new Content(
            view: 'emails.template',
            with: [
                'content' => $content,
            ],
        );
    }

    protected function replaceVariables(string $text, ?array $data): string
    {
        if (empty($data)) {
            return $text;
        }

        foreach ($data as $key => $value) {
            $text = str_replace('['.$key.']', $value, $text);
        }

        return $text;
    }

    public function failed(\Throwable $exception): void
    {
        $this->log->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
    }
}
