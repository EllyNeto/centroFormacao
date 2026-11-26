<?php

namespace App\Http\Controllers;

use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Models\Course;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class courseController extends Controller
{
    public function index(): View
    {
        $courses = Course::latest()->paginate(10);

        return view('admin.course.list.index', compact('courses'));
    }

    public function create(): View
    {
        return view('admin.course.create.index');
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        Course::create($request->validated());

        return redirect()->route('course.index')
            ->with('success', 'Curso cadastrado com sucesso.');
    }

    public function edit(int $id): View
    {
        $course = Course::findOrFail($id);

        return view('admin.course.edit.index', compact('course'));
    }

    public function update(UpdateCourseRequest $request, int $id): RedirectResponse
    {
        $course = Course::findOrFail($id);
        $course->update($request->validated());

        return redirect()->route('course.index')
            ->with('success', 'Curso actualizado com sucesso.');
    }

    public function show(int $id): View
    {
        $course = Course::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $course->load(['rooms.teacher', 'rooms.classroom']);
        }

        return view('admin.course.details.index', compact('course'));
    }

    public function destroy(int $id): RedirectResponse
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
