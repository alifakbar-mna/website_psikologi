<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SetupCleaningBatch extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = [
        'items' => 'array',
        'counts' => 'array',
        'user_id' => 'integer',
        'expires_at' => 'datetime',
        'restored_at' => 'datetime',
    ];
}