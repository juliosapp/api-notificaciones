<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FcmProject extends Model
{
    protected $fillable = [
        'name',
        'project_id',
        'service_account_json',
        'service_account_path',
    ];

    protected $casts = [
        'service_account_json' => 'array',
    ];

    public function apps(): HasMany
    {
        return $this->hasMany(App::class);
    }
}
