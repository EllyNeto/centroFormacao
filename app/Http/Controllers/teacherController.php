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
        $normalizedBi = strtoupper((string) preg_replace('/\s+/', '', trim((string) $request->input('number_of_identify'))));
        $normalizedPhone = (string) preg_replace('/[\s\-]+/', '', trim((string) $request->input('phone')));
        $request->merge([
            'number_of_identify' => $normalizedBi,
            'phone' => $normalizedPhone,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number_of_identify' => ['required', 'string', 'max:50', 'regex:/^\d{9}[A-Z]{2}\d{3}$/', Rule::unique('teachers', 'number_of_identify')],
            'email' => ['required', 'email', 'max:255', Rule::unique('teachers', 'email')],
            'gender' => ['required', Rule::in(['Masculino', 'Feminino'])],
            'specialization' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^(?:\+?244|00244)?9\d{8}$/'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'number_of_identify.regex' => 'O número do BI deve seguir o formato angolano (ex.: 007654321LA045).',
            'phone.regex' => 'O número de telefone deve ser um contacto angolano válido (ex.: 923123456 ou +244923123456).',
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

        $normalizedBi = strtoupper((string) preg_replace('/\s+/', '', trim((string) $request->input('number_of_identify'))));
        $normalizedPhone = (string) preg_replace('/[\s\-]+/', '', trim((string) $request->input('phone')));
        $request->merge([
            'number_of_identify' => $normalizedBi,
            'phone' => $normalizedPhone,
        ]);

        $biRules = [
            'required',
            'string',
            'max:50',
            Rule::unique('teachers', 'number_of_identify')->ignore($teacher->id),
        ];
        if ($normalizedBi !== strtoupper((string) preg_replace('/\s+/', '', (string) $teacher->number_of_identify))) {
            $biRules[] = 'regex:/^\d{9}[A-Z]{2}\d{3}$/';
        }

        $phoneRules = ['required', 'string', 'max:30'];
        if ($normalizedPhone !== (string) preg_replace('/[\s\-]+/', '', (string) $teacher->phone)) {
            $phoneRules[] = 'regex:/^(?:\+?244|00244)?9\d{8}$/';
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number_of_identify' => $biRules,
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('teachers', 'email')->ignore($teacher->id),
            ],
            'gender' => ['required', Rule::in(['Masculino', 'Feminino'])],
            'specialization' => ['required', 'string', 'max:255'],
            'phone' => $phoneRules,
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'number_of_identify.regex' => 'O número do BI deve seguir o formato angolano (ex.: 007654321LA045).',
            'phone.regex' => 'O número de telefone deve ser um contacto angolano válido (ex.: 923123456 ou +244923123456).',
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
