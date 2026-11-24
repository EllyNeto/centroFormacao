<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class enrollmentController extends Controller
{
    /**
     * Display a listing of the enrollments.
     */
    public function index(): View
    {
        $enrollments = Enrollment::with(['course', 'payments'])
            ->latest()
            ->paginate(10);

        return view('admin.enrollment.list.index', compact('enrollments'));
    }

    /**
     * Show the form for creating a new enrollment.
     */
    public function create(): View
    {
        $courses = Course::where('status', true)
            ->orderBy('name')
            ->get();

        return view('admin.enrollment.create.index', compact('courses'));
    }

    /**
     * Store a newly created enrollment in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number_of_identify' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'shift' => ['required', Rule::in(['Manhã', 'Tarde', 'Pós-Laboral'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('enrollments', 'public');
        } else {
            unset($validated['image']);
        }

        $validated['status'] = 'Pendente';
        $validated['date'] = now();

        Enrollment::create($validated);

        return redirect()->route('enrollment.index')
            ->with('success', 'Inscrição registada com sucesso.');
    }

    /**
     * Display the specified enrollment.
     */
    public function show(int $id): View
    {
        $enrollment = Enrollment::with(['course', 'registrations.room', 'payments'])
            ->findOrFail($id);

        return view('admin.enrollment.details.index', compact('enrollment'));
    }

    /**
     * Show the form for editing the specified enrollment.
     */
    public function edit(int $id): View
    {
        $enrollment = Enrollment::findOrFail($id);

        $courses = Course::where('status', true)
            ->orWhere('id', $enrollment->course_id)
            ->orderBy('name')
            ->get();

        return view('admin.enrollment.edit.index', compact('enrollment', 'courses'));
    }

    /**
     * Update the specified enrollment in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $enrollment = Enrollment::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number_of_identify' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'shift' => ['required', Rule::in(['Manhã', 'Tarde', 'Pós-Laboral'])],
            'status' => ['required', Rule::in(['Pendente', 'Pago', 'Matriculado', 'Lista de Espera', 'Cancelado'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($request->hasFile('image')) {
            if ($enrollment->image && Storage::disk('public')->exists($enrollment->image)) {
                Storage::disk('public')->delete($enrollment->image);
            }

            $validated['image'] = $request->file('image')->store('enrollments', 'public');
        } else {
            unset($validated['image']);
        }

        $enrollment->update($validated);

        return redirect()->route('enrollment.index')
            ->with('success', 'Inscrição actualizada com sucesso.');
    }

    /**
     * Remove the specified enrollment from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $enrollment = Enrollment::findOrFail($id);

        if ($enrollment->registrations()->exists()) {
            return redirect()->route('enrollment.index')
                ->with('error', 'Não é possível eliminar esta inscrição pois existem matrículas associadas.');
        }

        if ($enrollment->payments()->exists()) {
            return redirect()->route('enrollment.index')
                ->with('error', 'Não é possível eliminar esta inscrição pois existem pagamentos associados.');
        }

        $enrollment->delete();

        return redirect()->route('enrollment.index')
            ->with('success', 'Inscrição eliminada com sucesso.');
    }
}
