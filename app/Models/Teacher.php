<?php

namespace App\Models;

use Database\Factories\TeacherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    /** @use HasFactory<TeacherFactory> */
    use HasFactory, SoftDeletes;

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
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
