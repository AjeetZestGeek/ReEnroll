<?php

namespace App\Services;

use App\Models\AdmissionCycle;
use App\Models\AdmissionHistory;
use App\Models\ReadmissionApplication;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Support\Collection;

class EligibilityService
{
    public function evaluate(Student $student, AdmissionCycle $cycle): EligibilityDecision
    {
        return $this->evaluateMany($student, collect([$cycle]))->first();
    }

    /**
     * @param  Collection<int, AdmissionCycle>  $cycles
     * @return Collection<int, EligibilityDecision>
     */
    public function evaluateMany(Student $student, Collection $cycles): Collection
    {
        $cycles = $cycles->values();

        if ($cycles->isEmpty()) {
            return collect();
        }

        $cycles->each(fn (AdmissionCycle $cycle) => $cycle->loadMissing(['academicSession', 'semester']));

        $histories = $student->admissionHistories()
            ->with(['academicSession', 'semester'])
            ->get();
        $latestHistory = $histories
            ->sortBy(fn (AdmissionHistory $history) => sprintf(
                '%s-%04d-%08d',
                $history->academicSession->starts_on->toDateString(),
                $history->semester->sequence,
                $history->id,
            ))
            ->last();
        $applications = $student->readmissionApplications()
            ->get(['id', 'admission_cycle_id', 'status']);
        $hasPendingApplication = $applications->contains(
            fn (ReadmissionApplication $application) => $application->status === ReadmissionApplication::STATUS_SUBMITTED,
        );
        $submittedCycleIds = $applications
            ->pluck('admission_cycle_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $isRepeatingSemester = $latestHistory !== null && $latestHistory->completed_at === null;
        $requiredSemester = $latestHistory
            ? ($isRepeatingSemester
                ? $latestHistory->semester
                : Semester::query()
                    ->where('sequence', '>', $latestHistory->semester->sequence)
                    ->orderBy('sequence')
                    ->first())
            : null;
        $eligibleSince = $latestHistory?->completed_at ?? $latestHistory?->created_at;
        $possibleMissedCycles = collect();

        if ($latestHistory && $eligibleSince) {
            $latestTargetSessionStart = $cycles
                ->map(fn (AdmissionCycle $cycle) => $cycle->academicSession->starts_on)
                ->max();
            $latestTargetApplicationStart = $cycles
                ->map(fn (AdmissionCycle $cycle) => $cycle->application_starts_at)
                ->max();

            $possibleMissedCycles = AdmissionCycle::query()
                ->with('academicSession')
                ->whereIn('semester_id', $cycles->pluck('semester_id')->unique())
                ->whereNotIn('id', $cycles->pluck('id'))
                ->where('application_starts_at', '>', $eligibleSince)
                ->where('application_starts_at', '<', $latestTargetApplicationStart)
                ->where('application_ends_at', '<', now())
                ->whereDoesntHave('admissionHistories', fn ($query) => $query
                    ->where('student_id', $student->id))
                ->whereHas('academicSession', fn ($query) => $query
                    ->where('starts_on', '>', $latestHistory->academicSession->starts_on)
                    ->where('starts_on', '<', $latestTargetSessionStart))
                ->get();
        }

        return $cycles->map(function (AdmissionCycle $cycle) use (
            $histories,
            $latestHistory,
            $requiredSemester,
            $eligibleSince,
            $hasPendingApplication,
            $submittedCycleIds,
            $possibleMissedCycles,
            $isRepeatingSemester,
        ): EligibilityDecision {
            if (! $cycle->isOpen()) {
                return new EligibilityDecision(false, null, 'The application cycle is not open.');
            }

            if ($hasPendingApplication) {
                return new EligibilityDecision(false, null, 'You already have an application awaiting review.');
            }

            if (in_array((int) $cycle->id, $submittedCycleIds, true)) {
                return new EligibilityDecision(false, null, 'An application already exists for this cycle.');
            }

            if (! $latestHistory) {
                return new EligibilityDecision(false, null, 'An initial admission history must be recorded before applying.');
            }

            if ($cycle->academicSession->starts_on->lt($latestHistory->academicSession->starts_on)) {
                return new EligibilityDecision(false, null, 'The selected cycle predates your latest admission history.');
            }

            if (! $requiredSemester) {
                return new EligibilityDecision(false, null, 'There is no later configured semester for this student.');
            }

            if ((int) $cycle->semester_id !== (int) $requiredSemester->id) {
                return new EligibilityDecision(
                    false,
                    null,
                    "The next eligible semester is {$requiredSemester->name}.",
                    $requiredSemester,
                );
            }

            if ($cycle->application_starts_at->lessThanOrEqualTo($eligibleSince)) {
                return new EligibilityDecision(false, null, 'The cycle opened before your latest admission record was eligible.');
            }

            $alreadyAdmitted = $histories->contains(fn (AdmissionHistory $history) => (
                (int) $history->academic_session_id === (int) $cycle->academic_session_id
                && (int) $history->semester_id === (int) $cycle->semester_id
            ));

            if ($alreadyAdmitted) {
                return new EligibilityDecision(false, null, 'Admission history already exists for this semester and session.');
            }

            $missedCycles = $possibleMissedCycles
                ->filter(fn (AdmissionCycle $missedCycle) => (
                    (int) $missedCycle->semester_id === (int) $cycle->semester_id
                    && $missedCycle->application_starts_at->lt($cycle->application_starts_at)
                    && $missedCycle->academicSession->starts_on->lt($cycle->academicSession->starts_on)
                ))
                ->count();
            $isBacklog = $missedCycles > 0
                || ($isRepeatingSemester
                    && $cycle->academicSession->starts_on->gt($latestHistory->academicSession->starts_on));

            if ($isBacklog && ! $cycle->allows_backlog) {
                return new EligibilityDecision(false, null, 'This cycle does not accept backlog or ex-regular applications.');
            }

            if ($cycle->maximum_missed_cycles !== null && $missedCycles > $cycle->maximum_missed_cycles) {
                return new EligibilityDecision(
                    false,
                    null,
                    'The number of missed cycles exceeds this cycle’s configured limit.',
                    $requiredSemester,
                    $missedCycles,
                );
            }

            return new EligibilityDecision(
                true,
                $isBacklog ? ReadmissionApplication::CATEGORY_BACKLOG : ReadmissionApplication::CATEGORY_REGULAR,
                'You are eligible to apply for this cycle.',
                $requiredSemester,
                $missedCycles,
            );
        });
    }
}
