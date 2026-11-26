<?php

namespace App\Http\Controllers;

use App\Http\Requests\Classroom\StoreClassroomRequest;
use App\Http\Requests\Classroom\UpdateClassroomRequest;
use App\Models\Classroom;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class classroomController extends Controller
{
    public function index(): View
    {
        $query = Classroom::query();

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $query->withCount('rooms');
        }

        $classrooms = $query->latest()->paginate(10);

        return view('admin.classroom.list.index', compact('classrooms'));
    }

    public function create(): View
    {
        return view('admin.classroom.create.index');
    }

    public function store(StoreClassroomRequest $request): RedirectResponse
    {
        Classroom::create($request->validated());

        return redirect()->route('classroom.index')
            ->with('success', 'Sala cadastrada com sucesso.');
    }

    public function show(int $id): View
    {
        $classroom = Classroom::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $classroom->load(['rooms.course', 'rooms.teacher']);
        }

        return view('admin.classroom.details.index', compact('classroom'));
    }

    public function edit(int $id): View
    {
        $classroom = Classroom::findOrFail($id);

        return view('admin.classroom.edit.index', compact('classroom'));
    }

    public function update(UpdateClassroomRequest $request, int $id): RedirectResponse
    {
        $classroom = Classroom::findOrFail($id);
        $classroom->update($request->validated());

        if ($classroom->wasChanged('capacity') && class_exists(Room::class) && Schema::hasTable('rooms')) {
            $classroom->rooms()->update(['max_capacity' => $classroom->capacity]);
        }

        return redirect()->route('classroom.index')
            ->with('success', 'Sala actualizada com sucesso.');
    }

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
