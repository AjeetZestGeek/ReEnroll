<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterReadmissionApplicationsRequest;
use App\Http\Requests\Admin\ReviewReadmissionApplicationRequest;
use App\Models\AcademicSession;
use App\Models\AdmissionHistory;
use App\Models\ReadmissionApplication;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReadmissionApplicationController extends Controller
{
    public function index(FilterReadmissionApplicationsRequest $request): View
    {
        $filters = $request->validated();
        $query = ReadmissionApplication::query()
            ->with(['student.user', 'admissionCycle.academicSession', 'admissionCycle.semester']);

        if (! empty($filters['academic_session_id'])) {
            $query->whereHas('admissionCycle', fn ($cycle) => $cycle
                ->where('academic_session_id', $filters['academic_session_id']));
        }

        if (! empty($filters['semester_id'])) {
            $query->whereHas('admissionCycle', fn ($cycle) => $cycle
                ->where('semester_id', $filters['semester_id']));
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return view('admin.applications.index', [
            'applications' => $query
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [ReadmissionApplication::STATUS_SUBMITTED])
                ->orderByDesc('submitted_at')
                ->paginate(15)
                ->withQueryString(),
            'filters' => $filters,
            'academicSessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'semesters' => Semester::query()->orderBy('sequence')->get(),
        ]);
    }

    public function show(ReadmissionApplication $readmissionApplication): View
    {
        return view('admin.applications.show', [
            'application' => $readmissionApplication->load([
                'student.user',
                'admissionCycle.academicSession',
                'admissionCycle.semester',
                'statusLogs.actor',
                'reviewer',
            ]),
        ]);
    }

    public function review(
        ReviewReadmissionApplicationRequest $request,
        ReadmissionApplication $readmissionApplication,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $readmissionApplication) {
            $application = ReadmissionApplication::query()
                ->with(['admissionCycle'])
                ->lockForUpdate()
                ->findOrFail($readmissionApplication->id);

            if ($application->status !== ReadmissionApplication::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => 'This application has already been reviewed.',
                ]);
            }

            $data = $request->validated();
            $previousStatus = $application->status;

            if ($data['status'] === ReadmissionApplication::STATUS_APPROVED) {
                $cycle = $application->admissionCycle;
                $alreadyAdmitted = AdmissionHistory::query()
                    ->where('student_id', $application->student_id)
                    ->where('academic_session_id', $cycle->academic_session_id)
                    ->where('semester_id', $cycle->semester_id)
                    ->exists();

                if ($alreadyAdmitted) {
                    throw ValidationException::withMessages([
                        'status' => 'An admission history already exists for this semester and session.',
                    ]);
                }

                AdmissionHistory::create([
                    'student_id' => $application->student_id,
                    'academic_session_id' => $cycle->academic_session_id,
                    'semester_id' => $cycle->semester_id,
                    'admission_cycle_id' => $cycle->id,
                    'readmission_application_id' => $application->id,
                    'category' => $application->category,
                    'recorded_by' => $request->user()->id,
                ]);
            }

            $application->update([
                'status' => $data['status'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_remarks' => $data['remarks'] ?? null,
            ]);

            $application->statusLogs()->create([
                'changed_by' => $request->user()->id,
                'from_status' => $previousStatus,
                'to_status' => $data['status'],
                'remarks' => $data['remarks'] ?? null,
            ]);
        });

        return to_route('admin.applications.show', $readmissionApplication)
            ->with('status', 'Application review saved.');
    }
}
