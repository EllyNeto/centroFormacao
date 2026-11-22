<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class roomController extends Controller
{
    /**
     * Display a listing of the rooms.
     */
    public function index(): View
    {
        $rooms = Room::with(['course', 'teacher', 'classroom'])
            ->withCount('registrations')
            ->latest()
            ->paginate(10);

        return view('admin.room.list.index', compact('rooms'));
    }

    /**
     * Show the form for creating a new room.
     */
    public function create(): View
    {
        $courses = Course::where('status', true)->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();
        $classrooms = Classroom::orderBy('number_of_classroom')->get();

        return view('admin.room.create.index', compact('courses', 'teachers', 'classrooms'));
    }

    /**
     * Store a newly created room in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'shift' => ['required', Rule::in(['Manhã', 'Tarde', 'Pós-Laboral'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => [
                'string',
                Rule::in([
                    'Segunda-feira',
                    'Terça-feira',
                    'Quarta-feira',
                    'Quinta-feira',
                    'Sexta-feira',
                    'Sábado',
                ]),
            ],
        ]);

        $classroom = Classroom::findOrFail($validated['classroom_id']);
        $validated['max_capacity'] = $classroom->capacity;
        $validated['status'] = 'Aberta';

        Room::create($validated);

        return redirect()->route('room.index')
            ->with('success', 'Turma criada com sucesso.');
    }

    /**
     * Display the specified room.
     */
    public function show(int $id): View
    {
        $room = $this->findRoomWithRelations($id);

        return view('admin.room.details.index', compact('room'));
    }

    /**
     * Display the printable student list for the specified room.
     */
    public function printStudents(int $id): View
    {
        $room = $this->findRoomWithRelations($id);

        return view('admin.room.details.listOfStudents', compact('room'));
    }

    /**
     * Show the form for editing the specified room.
     */
    public function edit(int $id): View
    {
        $room = Room::findOrFail($id);
        $courses = Course::where('status', true)
            ->orWhere('id', $room->course_id)
            ->orderBy('name')
            ->get();
        $teachers = Teacher::orderBy('name')->get();
        $classrooms = Classroom::orderBy('number_of_classroom')->get();

        return view('admin.room.edit.index', compact('room', 'courses', 'teachers', 'classrooms'));
    }

    /**
     * Update the specified room in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $room = Room::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'status' => ['required', Rule::in(['Aberta', 'Em curso', 'Concluída'])],
            'shift' => ['required', Rule::in(['Manhã', 'Tarde', 'Pós-Laboral'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => [
                'string',
                Rule::in([
                    'Segunda-feira',
                    'Terça-feira',
                    'Quarta-feira',
                    'Quinta-feira',
                    'Sexta-feira',
                    'Sábado',
                ]),
            ],
        ]);

        $classroom = Classroom::findOrFail($validated['classroom_id']);
        $validated['max_capacity'] = $classroom->capacity;

        $room->update($validated);

        return redirect()->route('room.index')
            ->with('success', 'Turma actualizada com sucesso.');
    }

    /**
     * Remove the specified room from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $room = Room::findOrFail($id);
        $room->delete();

        return redirect()->route('room.index')
            ->with('success', 'Turma eliminada com sucesso.');
    }

    /**
     * Load a room with its core relations.
     */
    private function findRoomWithRelations(int $id): Room
    {
        $room = Room::with(['course', 'teacher', 'classroom', 'registrations.enrollment'])->findOrFail($id);
        $room->setRelation('students', collect());

        return $room;
    }
}
