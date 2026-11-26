<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teacher\StoreTeacherRequest;
use App\Http\Requests\Teacher\UpdateTeacherRequest;
use App\Models\Room;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class teacherController extends Controller
{
    public function index(): View
    {
        $query = Teacher::query();

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $query->withCount('rooms');
        }

        $teachers = $query->latest()->paginate(10);

        return view('admin.teacher.list.index', compact('teachers'));
    }

    public function create(): View
    {
        return view('admin.teacher.create.index');
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('teachers', 'public');
        } else {
            unset($validated['image']);
        }

        Teacher::create($validated);

        return redirect()->route('teacher.index')
            ->with('success', 'Formador cadastrado com sucesso.');
    }

    public function show(int $id): View
    {
        $teacher = Teacher::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $teacher->load(['rooms.course', 'rooms.classroom']);
        }

        return view('admin.teacher.details.index', compact('teacher'));
    }

    public function edit(int $id): View
    {
        $teacher = Teacher::findOrFail($id);

        return view('admin.teacher.edit.index', compact('teacher'));
    }

    public function update(UpdateTeacherRequest $request, int $id): RedirectResponse
    {
        $teacher = Teacher::findOrFail($id);
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            if ($teacher->image && Storage::disk('public')->exists($teacher->image)) {
                Storage::disk('public')->delete($teacher->image);
            }

            $validated['image'] = $request->file('image')->store('teachers', 'public');
        } else {
            unset($validated['image']);
        }

        $teacher->update($validated);

        return redirect()->route('teacher.index')
            ->with('success', 'Formador actualizado com sucesso.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $teacher = Teacher::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms') && $teacher->rooms()->exists()) {
            return redirect()->route('teacher.index')
                ->with('error', 'Não é possível eliminar este formador pois existem turmas associadas.');
        }

        $teacher->delete();

        return redirect()->route('teacher.index')
            ->with('success', 'Formador eliminado com sucesso.');
    }
}
