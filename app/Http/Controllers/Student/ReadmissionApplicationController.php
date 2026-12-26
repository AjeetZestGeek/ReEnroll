<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SubmitReadmissionApplicationRequest;
use App\Models\AdmissionCycle;
use App\Models\ReadmissionApplication;
use App\Models\Student;
use App\Services\EligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReadmissionApplicationController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $student = $request->user()->student;

        if (! $student) {
            return to_route('student.profile')
                ->with('status', 'An administrator must create your student profile before you can apply.');
        }

        return view('student.applications.index', [
            'applications' => $student->readmissionApplications()
                ->with([
                    'admissionCycle.academicSession',
                    'admissionCycle.semester',
                    'statusLogs.actor',
                ])
                ->orderByDesc('submitted_at')
                ->paginate(15),
        ]);
    }

    public function create(Request $request, EligibilityService $eligibilityService): View|RedirectResponse
    {
        $student = $request->user()->student;

        if (! $student) {
            return to_route('student.profile')
                ->with('status', 'An administrator must create your student profile before you can apply.');
        }

        $availableCycles = AdmissionCycle::query()
            ->with(['academicSession', 'semester'])
            ->where('application_starts_at', '<=', now())
            ->where('application_ends_at', '>=', now())
            ->orderBy('application_starts_at')
            ->get();
        $decisions = $eligibilityService->evaluateMany($student, $availableCycles);
        $cycles = $availableCycles->values()->map(fn (AdmissionCycle $cycle, int $index) => [
            'cycle' => $cycle,
            'decision' => $decisions->get($index),
        ]);

        return view('student.applications.create', [
            'cycles' => $cycles,
        ]);
    }

    public function store(
        SubmitReadmissionApplicationRequest $request,
        EligibilityService $eligibilityService,
    ): RedirectResponse {
        $data = $request->validated();
        $application = DB::transaction(function () use ($request, $data, $eligibilityService) {
            $student = Student::query()
                ->lockForUpdate()
                ->where('user_id', $request->user()->id)
                ->first();

            if (! $student) {
                throw ValidationException::withMessages([
                    'admission_cycle_id' => 'An administrator must create your student profile before you can apply.',
                ]);
            }

            $cycle = AdmissionCycle::query()
                ->with(['academicSession', 'semester'])
                ->lockForUpdate()
                ->findOrFail($data['admission_cycle_id']);
            $decision = $eligibilityService->evaluate($student, $cycle);

            if (! $decision->eligible) {
                throw ValidationException::withMessages([
                    'admission_cycle_id' => $decision->message,
                ]);
            }

            $application = $student->readmissionApplications()->create([
                'admission_cycle_id' => $cycle->id,
                'category' => $decision->category,
                'status' => ReadmissionApplication::STATUS_SUBMITTED,
                'submitted_at' => now(),
            ]);

            $application->statusLogs()->create([
                'changed_by' => $request->user()->id,
                'from_status' => null,
                'to_status' => ReadmissionApplication::STATUS_SUBMITTED,
            ]);

            return $application;
        });

        return to_route('student.applications.index')
            ->with('status', 'Re-enrollment application submitted for review.');
    }
}
