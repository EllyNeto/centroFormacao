<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Registration;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class classroomController extends Controller
{
    /**
     * Display a listing of the classrooms.
     */
    public function index(): View
    {
        $query = Classroom::query();

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $query->withCount('rooms');
        }

        $classrooms = $query->latest()->paginate(10);

        return view('admin.classroom.list.index', compact('classrooms'));
    }

    /**
     * Show the form for creating a new classroom.
     */
    public function create(): View
    {
        return view('admin.classroom.create.index');
    }

    /**
     * Store a newly created classroom in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'number_of_classroom' => 'required|integer|min:1|unique:classrooms,number_of_classroom',
            'capacity' => 'required|integer|min:1',
            'description' => 'nullable|string',
        ]);

        Classroom::create($validated);

        return redirect()->route('classroom.index')
            ->with('success', 'Sala criada com sucesso.');
    }

    /**
     * Display the specified classroom.
     */
    public function show(int $id): View
    {
        $classroom = Classroom::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $classroom->load(['rooms.course', 'rooms.teacher']);
        }

        return view('admin.classroom.details.index', compact('classroom'));
    }

    /**
     * Show the form for editing the specified classroom.
     */
    public function edit(int $id): View
    {
        $classroom = Classroom::findOrFail($id);

        return view('admin.classroom.edit.index', compact('classroom'));
    }

    /**
     * Update the specified classroom in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $classroom = Classroom::findOrFail($id);

        $validated = $request->validate([
            'number_of_classroom' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('classrooms', 'number_of_classroom')->ignore($classroom->id),
            ],
            'capacity' => 'required|integer|min:1',
            'description' => 'nullable|string',
        ]);

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $maxOccupied = (int) $classroom->rooms()
                ->withCount([
                    'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
                ])
                ->get()
                ->max('registrations_count');

            if ((int) $validated['capacity'] < $maxOccupied) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'capacity' => "Não é possível reduzir a capacidade para {$validated['capacity']} lugar(es): existe uma turma nesta sala com {$maxOccupied} formando(s) matriculado(s).",
                    ]);
            }
        }

        $classroom->update($validated);

        if ($classroom->wasChanged('capacity') && class_exists(Room::class) && Schema::hasTable('rooms')) {
            $classroom->rooms()->update(['max_capacity' => $classroom->capacity]);
        }

        return redirect()->route('classroom.index')
            ->with('success', 'Sala actualizada com sucesso.');
    }

    /**
     * Remove the specified classroom from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $classroom = Classroom::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            if ($classroom->rooms()->whereIn('status', ['Aberta', 'Em curso'])->exists()) {
                return redirect()->route('classroom.index')
                    ->with('error', 'Não é possível eliminar esta sala pois existem turmas abertas ou em curso associadas.');
            }

            if ($classroom->rooms()->exists()) {
                $classroom->rooms()->update(['classroom_id' => null]);
            }
        }

        $classroom->delete();

        return redirect()->route('classroom.index')
            ->with('success', 'Sala eliminada com sucesso.');
    }
}
