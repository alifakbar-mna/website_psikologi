<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'is_hidden'];

    protected $casts = [
        'is_hidden' => 'boolean',
    ];

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function openDocuments()
    {
        return $this->hasMany(Document::class)
            ->where('status', 'open');
    }
}