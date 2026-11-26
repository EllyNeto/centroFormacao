<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class courseController extends Controller
{
    /**
     * Display a listing of the courses.
     */
    public function index()
    {
        $courses = Course::latest()->paginate(10);

        return view('admin.course.list.index', compact('courses'));
    }

    /**
     * Show the form for creating a new course.
     */
    public function create()
    {
        return view('admin.course.create.index');
    }

    /**
     * Store a newly created course in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('courses', 'name')->whereNull('deleted_at')],
            'description' => 'nullable|string',
            'duration' => 'required|integer|min:1',
            'status' => 'required|boolean',
            'value' => 'required|numeric|min:0',
        ]);

        Course::create($validated);

        return redirect()->route('course.index')
            ->with('success', 'Curso criado com sucesso.');
    }

    /**
     * Show the form for editing the specified course.
     */
    public function edit($id)
    {
        $course = Course::findOrFail($id);

        return view('admin.course.edit.index', compact('course'));
    }

    /**
     * Update the specified course in storage.
     */
    public function update(Request $request, $id)
    {
        $course = Course::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('courses', 'name')->whereNull('deleted_at')->ignore($course->id)],
            'description' => 'nullable|string',
            'duration' => 'required|integer|min:1',
            'status' => 'required|boolean',
            'value' => 'required|numeric|min:0',
        ]);

        $course->update($validated);

        return redirect()->route('course.index')
            ->with('success', 'Curso actualizado com sucesso.');
    }

    /**
     * Display the specified course.
     */
    public function show($id)
    {
        $course = Course::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $course->load(['rooms.teacher', 'rooms.classroom']);
        }

        return view('admin.course.details.index', compact('course'));
    }

    /**
     * Remove the specified course from storage.
     */
    public function destroy($id): RedirectResponse
    {
        $course = Course::findOrFail($id);

        if ($course->rooms()->exists() || $course->enrollments()->exists()) {
            return redirect()->route('course.index')
                ->with('error', 'Não é possível eliminar este curso pois existem turmas ou inscrições associadas.');
        }

        $course->delete();

        return redirect()->route('course.index')
            ->with('success', 'Curso eliminado com sucesso.');
    }
}
