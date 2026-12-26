<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AdmissionCycle;
use App\Models\User;
use App\Services\EligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function index(Request $request, EligibilityService $eligibilityService): View|RedirectResponse
    {
        if ($request->user()->hasRole(User::ROLE_ADMIN)) {
            return to_route('admin.dashboard');
        }

        $student = $request->user()->student()
            ->with([
                'admissionHistories.academicSession',
                'admissionHistories.semester',
            ])
            ->first();
        $history = $student?->admissionHistories
            ->sortBy(fn ($record) => sprintf(
                '%s-%04d',
                $record->academicSession->starts_on->toDateString(),
                $record->semester->sequence,
            ))
            ->values() ?? collect();
        $cycles = $student
            ? AdmissionCycle::query()
                ->with(['academicSession', 'semester'])
                ->where('application_starts_at', '<=', now())
                ->where('application_ends_at', '>=', now())
                ->orderBy('application_starts_at')
                ->get()
            : collect();
        $decisions = $student ? $eligibilityService->evaluateMany($student, $cycles) : collect();
        $openCycles = $cycles->values()->map(fn (AdmissionCycle $cycle, int $index) => [
            'cycle' => $cycle,
            'decision' => $decisions->get($index),
        ]);
        $applications = $student
            ? $student->readmissionApplications()
                ->with(['admissionCycle.academicSession', 'admissionCycle.semester'])
                ->orderByDesc('submitted_at')
                ->limit(3)
                ->get()
            : collect();

        return view('student.dashboard', [
            'student' => $student,
            'history' => $history,
            'latestHistory' => $history->last(),
            'lastCompletedHistory' => $history->filter(fn ($record) => $record->completed_at !== null)->last(),
            'openCycles' => $openCycles,
            'currentCycle' => $openCycles->first()['cycle'] ?? null,
            'applications' => $applications,
        ]);
    }

    public function profile(Request $request): View
    {
        return view('student.profile', [
            'student' => $request->user()->student()
                ->with(['admissionHistories.academicSession', 'admissionHistories.semester'])
                ->first(),
        ]);
    }
}
