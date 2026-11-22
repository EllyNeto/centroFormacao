<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    use SoftDeletes;

    protected $table = 'teachers';

    protected $fillable = [
        'name',
        'number_of_identify',
        'email',
        'gender',
        'specialization',
        'phone',
        'image',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    /**
     * Turmas associadas a este formador.
     */
    // public function rooms(): HasMany
    // {
    //     return $this->hasMany(Room::class);
    // }
}
