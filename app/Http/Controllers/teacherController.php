<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class teacherController extends Controller
{
    /**
     * Display a listing of the teachers.
     */
    public function index(): View
    {
        $query = Teacher::query();

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $query->withCount('rooms');
        }

        $teachers = $query->latest()->paginate(10);

        return view('admin.teacher.list.index', compact('teachers'));
    }

    /**
     * Show the form for creating a new teacher.
     */
    public function create(): View
    {
        return view('admin.teacher.create.index');
    }

    /**
     * Store a newly created teacher in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number_of_identify' => ['required', 'string', 'max:50', Rule::unique('teachers', 'number_of_identify')],
            'email' => ['required', 'email', 'max:255', Rule::unique('teachers', 'email')],
            'gender' => ['required', Rule::in(['Masculino', 'Feminino'])],
            'specialization' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('teachers', 'public');
        } else {
            unset($validated['image']);
        }

        Teacher::create($validated);

        return redirect()->route('teacher.index')
            ->with('success', 'Formador criado com sucesso.');
    }

    /**
     * Display the specified teacher.
     */
    public function show(int $id): View
    {
        $teacher = Teacher::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $teacher->load(['rooms.course', 'rooms.classroom']);
        }

        return view('admin.teacher.details.index', compact('teacher'));
    }

    /**
     * Show the form for editing the specified teacher.
     */
    public function edit(int $id): View
    {
        $teacher = Teacher::findOrFail($id);

        return view('admin.teacher.edit.index', compact('teacher'));
    }

    /**
     * Update the specified teacher in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $teacher = Teacher::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number_of_identify' => [
                'required',
                'string',
                'max:50',
                Rule::unique('teachers', 'number_of_identify')->ignore($teacher->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('teachers', 'email')->ignore($teacher->id),
            ],
            'gender' => ['required', Rule::in(['Masculino', 'Feminino'])],
            'specialization' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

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

    /**
     * Remove the specified teacher from storage.
     */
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
