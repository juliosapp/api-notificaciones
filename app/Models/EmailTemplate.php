<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailTemplate extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'subject',
        'content',
        'description',
        'from_name',
        'from_email',
        'cc_email',
        'channels',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(EmailLog::class);
    }
}
