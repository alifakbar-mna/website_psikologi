<?php

namespace App\Models;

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
}