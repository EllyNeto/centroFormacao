<?php

namespace App\Models;

use Database\Factories\ClassroomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Classroom extends Model
{
    /** @use HasFactory<ClassroomFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'classrooms';

    protected $fillable = [
        'number_of_classroom',
        'capacity',
        'description',
    ];

    protected $casts = [
        'number_of_classroom' => 'integer',
        'capacity' => 'integer',
        'deleted_at' => 'datetime',
    ];

    /**
     * Turmas associadas a esta sala.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
