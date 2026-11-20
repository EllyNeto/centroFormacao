<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes;

    protected $table = 'courses';

    protected $fillable = [
        'name',
        'description',
        'duration',
        'status',
        'value',
    ];

    protected $casts = [
        'status' => 'boolean',
        'value' => 'decimal:2',
        'deleted_at' => 'datetime',
    ];
}
