<?php

use App\Models\AcademicSession;
use App\Models\AdmissionCycle;
use App\Models\AdmissionHistory;
use App\Models\ReadmissionApplication;
use App\Models\Semester;
use App\Models\Student;
use App\Services\EligibilityService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-05-10 12:00:00');

    $this->student = Student::factory()->create();
    $this->lastSession = AcademicSession::factory()->create([
        'name' => '2024-2025',
        'starts_on' => '2024-01-01',
        'ends_on' => '2024-12-31',
    ]);
    $this->targetSession = AcademicSession::factory()->create([
        'name' => '2026-2027',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);
    $this->semester1 = Semester::factory()->create([
        'name' => 'Semester 1',
        'sequence' => 1,
    ]);
    $this->semester2 = Semester::factory()->create([
        'name' => 'Semester 2',
        'sequence' => 2,
    ]);
    $this->semester3 = Semester::factory()->create([
        'name' => 'Semester 3',
        'sequence' => 3,
    ]);
    $this->history = AdmissionHistory::factory()->create([
        'student_id' => $this->student->id,
        'academic_session_id' => $this->lastSession->id,
        'semester_id' => $this->semester1->id,
        'created_at' => '2024-12-01 12:00:00',
        'completed_at' => '2024-12-01 12:00:00',
    ]);
    $this->cycle = AdmissionCycle::factory()->create([
        'academic_session_id' => $this->targetSession->id,
        'semester_id' => $this->semester2->id,
        'application_starts_at' => '2026-05-01 00:00:00',
        'application_ends_at' => '2026-06-01 23:59:59',
        'allows_backlog' => true,
        'maximum_missed_cycles' => null,
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('allows an eligible student to apply regularly for the next semester', function () {
    $decision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($decision->eligible)->toBeTrue()
        ->and($decision->category)->toBe(ReadmissionApplication::CATEGORY_REGULAR)
        ->and($decision->requiredSemester->is($this->semester2))->toBeTrue()
        ->and($decision->missedCycles)->toBe(0);
});

it('classifies missed cycles as backlog and enforces the configured maximum', function () {
    $missedSession = AcademicSession::factory()->create([
        'name' => '2025-2026',
        'starts_on' => '2025-01-01',
        'ends_on' => '2025-12-31',
    ]);

    AdmissionCycle::factory()->create([
        'academic_session_id' => $missedSession->id,
        'semester_id' => $this->semester2->id,
        'application_starts_at' => '2025-03-01 00:00:00',
        'application_ends_at' => '2025-03-31 23:59:59',
    ]);

    $decision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($decision->eligible)->toBeTrue()
        ->and($decision->category)->toBe(ReadmissionApplication::CATEGORY_BACKLOG)
        ->and($decision->missedCycles)->toBe(1);

    $this->cycle->update(['maximum_missed_cycles' => 0]);

    $limitedDecision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($limitedDecision->eligible)->toBeFalse()
        ->and($limitedDecision->missedCycles)->toBe(1);
});

it('counts multiple missed sessions against the configured maximum', function () {
    Carbon::setTestNow('2027-05-10 12:00:00');

    $this->targetSession->update([
        'name' => '2027-2028',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);

    $session2025 = AcademicSession::factory()->create([
        'name' => '2025-2026',
        'starts_on' => '2025-01-01',
        'ends_on' => '2025-12-31',
    ]);
    $session2026 = AcademicSession::factory()->create([
        'name' => '2026-2027',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);

    foreach ([$session2025, $session2026] as $index => $session) {
        $year = 2025 + $index;

        AdmissionCycle::factory()->create([
            'academic_session_id' => $session->id,
            'semester_id' => $this->semester2->id,
            'application_starts_at' => "{$year}-05-01 00:00:00",
            'application_ends_at' => "{$year}-06-01 23:59:59",
        ]);
    }

    $this->cycle->update([
        'academic_session_id' => $this->targetSession->id,
        'application_starts_at' => '2027-05-01 00:00:00',
        'application_ends_at' => '2027-06-01 23:59:59',
        'maximum_missed_cycles' => 1,
    ]);

    $decision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($decision->eligible)->toBeFalse()
        ->and($decision->missedCycles)->toBe(2);
});

it('does not allow students to skip a semester', function () {
    $this->cycle->update(['semester_id' => $this->semester3->id]);

    $decision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($decision->eligible)->toBeFalse()
        ->and($decision->requiredSemester->is($this->semester2))->toBeTrue();
});

it('rejects a closed cycle', function () {
    $this->cycle->update(['application_ends_at' => '2026-05-09 23:59:59']);

    $decision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($decision->eligible)->toBeFalse()
        ->and($decision->message)->toContain('not open');
});

it('requires an initial admission history', function () {
    $this->history->delete();

    $decision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($decision->eligible)->toBeFalse()
        ->and($decision->message)->toContain('initial admission history');
});

it('requires a student with an incomplete semester to repeat it in a later session as backlog', function () {
    $this->history->update(['completed_at' => null]);

    $decision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($decision->eligible)->toBeFalse()
        ->and($decision->requiredSemester->is($this->semester1))->toBeTrue();

    $this->cycle->update(['semester_id' => $this->semester1->id]);

    $decision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($decision->eligible)->toBeTrue()
        ->and($decision->category)->toBe(ReadmissionApplication::CATEGORY_BACKLOG);
});

it('blocks another application while a student has one awaiting review', function () {
    ReadmissionApplication::factory()->create([
        'student_id' => $this->student->id,
        'admission_cycle_id' => $this->cycle->id,
    ]);

    $decision = app(EligibilityService::class)->evaluate($this->student, $this->cycle);

    expect($decision->eligible)->toBeFalse()
        ->and($decision->message)->toContain('awaiting review');
});
