<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FcmToken extends Model
{
    protected $fillable = [
        'app_id',
        'user_email',
        'device_id',
        'token',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }
}
