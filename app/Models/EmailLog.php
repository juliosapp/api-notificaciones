<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $fillable = [
        'email_template_id',
        'to',
        'subject',
        'payload',
        'status',
        'error_message',
        'attempts',
        'message_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'email_template_id');
    }
}
