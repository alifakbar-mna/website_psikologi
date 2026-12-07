<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Role extends Model
{
    use SoftDeletes;

    protected $table = 'cms_roles';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'is_protected',
    ];

    protected $casts = [
        'is_protected' => 'boolean',
    ];

    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => mb_strtoupper(
                trim((string) $value),
                'UTF-8'
            ),

            set: fn ($value) => mb_strtoupper(
                trim((string) $value),
                'UTF-8'
            ),
        );
    }
}