<?php

namespace App\Http\Controllers;

use App\Http\Requests\Enrollment\StoreEnrollmentRequest;
use App\Http\Requests\Enrollment\UpdateEnrollmentRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\PaymentEnrollmentSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class enrollmentController extends Controller
{
    public function __construct(
        private readonly PaymentEnrollmentSyncService $syncService,
    ) {}

    public function index(): View
    {
        $enrollments = Enrollment::with(['course', 'payments'])
            ->latest()
            ->paginate(10);

        return view('admin.enrollment.list.index', compact('enrollments'));
    }

    public function create(): View
    {
        $courses = Course::where('status', true)
            ->orderBy('name')
            ->get();

        return view('admin.enrollment.create.index', compact('courses'));
    }

    public function store(StoreEnrollmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $course = Course::findOrFail($validated['course_id']);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('enrollments', 'public');
        } else {
            unset($validated['image']);
        }

        // Snapshot fixo do valor contratado do curso (protege saldos futuros contra alterações de preço).
        $hasCustomFee = isset($validated['course_fee']) && $validated['course_fee'] !== null && $validated['course_fee'] !== '';
        $hasDiscount = isset($validated['discount_amount']) && Enrollment::toCents($validated['discount_amount']) > 0;

        $validated['course_fee'] = $hasCustomFee
            ? Enrollment::fromCents(Enrollment::toCents($validated['course_fee']))
            : Enrollment::fromCents(Enrollment::toCents($course->value));
        $validated['discount_amount'] = $hasDiscount
            ? Enrollment::fromCents(Enrollment::toCents($validated['discount_amount']))
            : 0.00;
        $validated['discount_reason'] = $validated['discount_reason'] ?? null;

        if (($hasCustomFee || $hasDiscount) && $request->user()?->isAdmin()) {
            $validated['fee_updated_by'] = $request->user()->id;
            $validated['fee_updated_at'] = now();
        }

        $validated['status'] = 'Pendente';
        $validated['date'] = now();

        Enrollment::create($validated);

        return redirect()->route('enrollment.index')
            ->with('success', 'Inscrição registada com sucesso.');
    }

    public function show(int $id): View
    {
        $enrollment = Enrollment::with(['course', 'registrations.room', 'payments', 'feeUpdatedBy'])
            ->findOrFail($id);

        return view('admin.enrollment.details.index', compact('enrollment'));
    }

    public function edit(int $id): View
    {
        $enrollment = Enrollment::with(['course', 'payments', 'feeUpdatedBy'])->findOrFail($id);

        $courses = Course::where('status', true)
            ->orWhere('id', $enrollment->course_id)
            ->orderBy('name')
            ->get();

        return view('admin.enrollment.edit.index', compact('enrollment', 'courses'));
    }

    public function update(UpdateEnrollmentRequest $request, int $id): RedirectResponse
    {
        $enrollment = Enrollment::with(['course', 'payments', 'registrations'])->findOrFail($id);
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            if ($enrollment->image && Storage::disk('public')->exists($enrollment->image)) {
                Storage::disk('public')->delete($enrollment->image);
            }

            $validated['image'] = $request->file('image')->store('enrollments', 'public');
        } else {
            unset($validated['image']);
        }

        $previousFeeCents = $enrollment->courseValueCents();
        $previousDiscountCents = $enrollment->discountCents();
        $financialChanged = false;

        if ($request->user()?->isAdmin()) {
            if (array_key_exists('course_fee', $validated) && $validated['course_fee'] !== null && $validated['course_fee'] !== '') {
                $newFeeCents = Enrollment::toCents($validated['course_fee']);
                $validated['course_fee'] = Enrollment::fromCents($newFeeCents);
                if ($newFeeCents !== $previousFeeCents) {
                    $financialChanged = true;
                }
            } else {
                unset($validated['course_fee']);
            }

            if (array_key_exists('discount_amount', $validated) && $validated['discount_amount'] !== null && $validated['discount_amount'] !== '') {
                $newDiscountCents = Enrollment::toCents($validated['discount_amount']);
                $validated['discount_amount'] = Enrollment::fromCents($newDiscountCents);
                if ($newDiscountCents !== $previousDiscountCents) {
                    $financialChanged = true;
                }
            } else {
                unset($validated['discount_amount']);
            }

            if ($financialChanged) {
                $validated['fee_updated_by'] = $request->user()->id;
                $validated['fee_updated_at'] = now();
            }
        } else {
            unset($validated['course_fee'], $validated['discount_amount'], $validated['discount_reason']);
        }

        $enrollment->update($validated);

        if ($financialChanged) {
            $this->syncService->syncAfterPaymentChange($enrollment);
        }

        return redirect()->route('enrollment.index')
            ->with('success', 'Inscrição actualizada com sucesso.');
    }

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
