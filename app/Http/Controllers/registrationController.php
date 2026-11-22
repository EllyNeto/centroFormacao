<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Registration;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class registrationController extends Controller
{
    /**
     * Display a listing of the registrations.
     */
    public function index(): View
    {
        $registrations = Registration::with(['enrollment.course', 'room.classroom'])
            ->latest()
            ->paginate(10);

        return view('admin.registration.list.index', compact('registrations'));
    }

    /**
     * Show the form for creating a new registration.
     */
    public function create(): View
    {
        $enrollments = Enrollment::with('course')
            ->latest()
            ->get();

        $rooms = Room::with(['course', 'classroom'])
            ->withCount('registrations')
            ->where('status', 'Aberta')
            ->orderBy('name')
            ->get();

        return view('admin.registration.create.index', compact('enrollments', 'rooms'));
    }

    /**
     * Store a newly created registration in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'academic_year' => ['required', 'string', 'max:20'],
            'registration_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['Activa', 'Concluída', 'Trancada', 'Cancelada'])],
            'notes' => ['nullable', 'string'],
        ]);

        $enrollment = Enrollment::findOrFail($validated['enrollment_id']);
        $room = Room::withCount('registrations')->findOrFail($validated['room_id']);

        if ((int) $room->course_id !== (int) $enrollment->course_id) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma selecionada não pertence ao curso desta inscrição.']);
        }

        if ($room->isFull()) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma selecionada já atingiu a capacidade máxima.']);
        }

        Registration::create($validated);

        if ($validated['status'] === 'Activa' && $enrollment->status !== 'Matriculado') {
            $enrollment->update(['status' => 'Matriculado']);
        }

        return redirect()->route('registration.index')
            ->with('success', 'Matrícula registada com sucesso.');
    }

    /**
     * Display the specified registration.
     */
    public function show(int $id): View
    {
        $registration = Registration::with([
            'enrollment.course',
            'room.course',
            'room.teacher',
            'room.classroom',
        ])->findOrFail($id);

        if ($registration->room) {
            $registration->room->loadCount('registrations');
        }

        return view('admin.registration.details.index', compact('registration'));
    }

    /**
     * Show the form for editing the specified registration.
     */
    public function edit(int $id): View
    {
        $registration = Registration::findOrFail($id);

        $enrollments = Enrollment::with('course')
            ->latest()
            ->get();

        $rooms = Room::with(['course', 'classroom'])
            ->withCount('registrations')
            ->where(function ($query) use ($registration) {
                $query->where('status', 'Aberta')
                    ->orWhere('id', $registration->room_id);
            })
            ->orderBy('name')
            ->get();

        return view('admin.registration.edit.index', compact('registration', 'enrollments', 'rooms'));
    }

    /**
     * Update the specified registration in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $registration = Registration::findOrFail($id);

        $validated = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'academic_year' => ['required', 'string', 'max:20'],
            'registration_date' => ['required', 'date'],
            'status' => ['required', Rule::in(['Activa', 'Concluída', 'Trancada', 'Cancelada'])],
            'notes' => ['nullable', 'string'],
        ]);

        $enrollment = Enrollment::findOrFail($validated['enrollment_id']);
        $room = Room::withCount('registrations')->findOrFail($validated['room_id']);

        if ((int) $room->course_id !== (int) $enrollment->course_id) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma selecionada não pertence ao curso desta inscrição.']);
        }

        if ((int) $room->id !== (int) $registration->room_id && $room->isFull()) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma selecionada já atingiu a capacidade máxima.']);
        }

        $registration->update($validated);

        return redirect()->route('registration.index')
            ->with('success', 'Matrícula actualizada com sucesso.');
    }

    /**
     * Remove the specified registration from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $registration = Registration::findOrFail($id);
        $registration->delete();

        return redirect()->route('registration.index')
            ->with('success', 'Matrícula eliminada com sucesso.');
    }
}
