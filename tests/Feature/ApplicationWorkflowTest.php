<?php

use App\Models\AcademicSession;
use App\Models\AdmissionCycle;
use App\Models\AdmissionHistory;
use App\Models\ReadmissionApplication;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\EligibilityService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    Carbon::setTestNow('2026-05-10 12:00:00');

    $this->studentUser = User::factory()->create([
        'role' => User::ROLE_STUDENT,
    ]);
    $this->admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);
    $this->student = Student::factory()->create([
        'user_id' => $this->studentUser->id,
    ]);
    $this->lastSession = AcademicSession::factory()->create([
        'name' => '2025-2026',
        'starts_on' => '2025-01-01',
        'ends_on' => '2025-12-31',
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
    $this->history = AdmissionHistory::factory()->create([
        'student_id' => $this->student->id,
        'academic_session_id' => $this->lastSession->id,
        'semester_id' => $this->semester1->id,
        'created_at' => '2025-12-01 12:00:00',
        'completed_at' => '2025-12-01 12:00:00',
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

it('allows an administrator to create a student profile with initial history', function () {
    $unlinkedUser = User::factory()->create([
        'role' => User::ROLE_STUDENT,
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.students.store'), [
            'user_id' => $unlinkedUser->id,
            'admission_number' => 'RN-10001',
            'phone' => '555-0100',
            'date_of_birth' => '2005-04-12',
            'program' => 'Computer Science',
            'department' => 'Computing',
            'academic_session_id' => $this->lastSession->id,
            'semester_id' => $this->semester1->id,
            'completed_at' => '2025-12-01',
        ])
        ->assertRedirect();

    $profile = Student::query()->where('user_id', $unlinkedUser->id)->firstOrFail();

    expect($profile->admissionHistories)->toHaveCount(1)
        ->and($profile->admissionHistories->first()->category)->toBe(AdmissionHistory::CATEGORY_INITIAL)
        ->and($profile->admissionHistories->first()->recorded_by)->toBe($this->admin->id);
});

it('shows only open eligibility and accepts an eligible application once', function () {
    $this->actingAs($this->studentUser)
        ->get(route('student.applications.create'))
        ->assertOk()
        ->assertSee($this->semester2->name);

    $payload = ['admission_cycle_id' => $this->cycle->id];

    $this->post(route('student.applications.store'), $payload)
        ->assertRedirect(route('student.applications.index'));

    $application = ReadmissionApplication::query()->firstOrFail();

    expect($application->category)->toBe(ReadmissionApplication::CATEGORY_REGULAR)
        ->and($application->status)->toBe(ReadmissionApplication::STATUS_SUBMITTED)
        ->and($application->statusLogs)->toHaveCount(1);

    $this->from(route('student.applications.create'))
        ->post(route('student.applications.store'), $payload)
        ->assertSessionHasErrors('admission_cycle_id');

    expect(ReadmissionApplication::query()->count())->toBe(1);
});

it('rejects an application that skips the next configured semester', function () {
    $semester3 = Semester::factory()->create([
        'name' => 'Semester 3',
        'sequence' => 3,
    ]);
    $cycle = AdmissionCycle::factory()->create([
        'academic_session_id' => $this->targetSession->id,
        'semester_id' => $semester3->id,
        'application_starts_at' => '2026-05-01 00:00:00',
        'application_ends_at' => '2026-06-01 23:59:59',
    ]);

    $this->actingAs($this->studentUser)
        ->from(route('student.applications.create'))
        ->post(route('student.applications.store'), ['admission_cycle_id' => $cycle->id])
        ->assertSessionHasErrors('admission_cycle_id');

    expect(ReadmissionApplication::query()->count())->toBe(0);
});

it('does not let a student skip a semester after missing its earlier cycle', function () {
    $this->lastSession->update([
        'name' => '2024-2025',
        'starts_on' => '2024-01-01',
        'ends_on' => '2024-12-31',
    ]);
    $this->history->update([
        'created_at' => '2024-12-01 12:00:00',
        'completed_at' => '2024-12-01 12:00:00',
    ]);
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
    $semester3 = Semester::factory()->create([
        'name' => 'Semester 3',
        'sequence' => 3,
    ]);
    $cycle = AdmissionCycle::factory()->create([
        'academic_session_id' => $this->targetSession->id,
        'semester_id' => $semester3->id,
        'application_starts_at' => '2026-05-01 00:00:00',
        'application_ends_at' => '2026-06-01 23:59:59',
    ]);

    $this->actingAs($this->studentUser)
        ->from(route('student.applications.create'))
        ->post(route('student.applications.store'), ['admission_cycle_id' => $cycle->id])
        ->assertSessionHasErrors('admission_cycle_id');

    expect(ReadmissionApplication::query()->count())->toBe(0);
});

it('classifies a submitted application after a missed cycle as backlog', function () {
    $this->lastSession->update([
        'name' => '2024-2025',
        'starts_on' => '2024-01-01',
        'ends_on' => '2024-12-31',
    ]);
    $this->history->update([
        'created_at' => '2024-12-01 12:00:00',
        'completed_at' => '2024-12-01 12:00:00',
    ]);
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

    $this->actingAs($this->studentUser)
        ->post(route('student.applications.store'), ['admission_cycle_id' => $this->cycle->id])
        ->assertRedirect(route('student.applications.index'));

    expect(ReadmissionApplication::query()->firstOrFail()->category)
        ->toBe(ReadmissionApplication::CATEGORY_BACKLOG);
});

it('submits a backlog application after multiple missed eligible cycles', function () {
    Carbon::setTestNow('2027-05-10 12:00:00');
    $this->lastSession->update([
        'name' => '2024-2025',
        'starts_on' => '2024-01-01',
        'ends_on' => '2024-12-31',
    ]);
    $this->history->update([
        'created_at' => '2024-12-01 12:00:00',
        'completed_at' => '2024-12-01 12:00:00',
    ]);
    $this->targetSession->update([
        'name' => '2027-2028',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);

    foreach ([2025, 2026] as $year) {
        $session = AcademicSession::factory()->create([
            'name' => "{$year}-".($year + 1),
            'starts_on' => "{$year}-01-01",
            'ends_on' => "{$year}-12-31",
        ]);
        AdmissionCycle::factory()->create([
            'academic_session_id' => $session->id,
            'semester_id' => $this->semester2->id,
            'application_starts_at' => "{$year}-03-01 00:00:00",
            'application_ends_at' => "{$year}-03-31 23:59:59",
        ]);
    }

    $this->cycle->update([
        'academic_session_id' => $this->targetSession->id,
        'application_starts_at' => '2027-05-01 00:00:00',
        'application_ends_at' => '2027-06-01 23:59:59',
        'maximum_missed_cycles' => 2,
    ]);

    $this->actingAs($this->studentUser)
        ->post(route('student.applications.store'), ['admission_cycle_id' => $this->cycle->id])
        ->assertRedirect(route('student.applications.index'));

    expect(ReadmissionApplication::query()->firstOrFail()->category)
        ->toBe(ReadmissionApplication::CATEGORY_BACKLOG);
});

it('rejects applications after a cycle closes', function () {
    $this->cycle->update(['application_ends_at' => '2026-05-09 23:59:59']);

    $this->actingAs($this->studentUser)
        ->from(route('student.applications.create'))
        ->post(route('student.applications.store'), ['admission_cycle_id' => $this->cycle->id])
        ->assertSessionHasErrors('admission_cycle_id');

    expect(ReadmissionApplication::query()->count())->toBe(0);
});

it('rejects applications before a cycle opens', function () {
    $this->cycle->update(['application_starts_at' => '2026-05-11 00:00:00']);

    $this->actingAs($this->studentUser)
        ->from(route('student.applications.create'))
        ->post(route('student.applications.store'), ['admission_cycle_id' => $this->cycle->id])
        ->assertSessionHasErrors('admission_cycle_id');

    expect(ReadmissionApplication::query()->count())->toBe(0);
});

it('rejects a second application for a cycle even after the first was rejected', function () {
    ReadmissionApplication::factory()->create([
        'student_id' => $this->student->id,
        'admission_cycle_id' => $this->cycle->id,
        'status' => ReadmissionApplication::STATUS_REJECTED,
    ]);

    $this->actingAs($this->studentUser)
        ->from(route('student.applications.create'))
        ->post(route('student.applications.store'), ['admission_cycle_id' => $this->cycle->id])
        ->assertSessionHasErrors('admission_cycle_id');

    expect(ReadmissionApplication::query()->count())->toBe(1);
});

it('rate limits repeated re-admission submissions', function () {
    $this->actingAs($this->studentUser);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->post(route('student.applications.store'), [
            'admission_cycle_id' => 999999,
        ])->assertSessionHasErrors('admission_cycle_id');
    }

    $this->post(route('student.applications.store'), [
        'admission_cycle_id' => 999999,
    ])->assertTooManyRequests();
});

it('records approval and appends a new admission history row', function () {
    $this->actingAs($this->studentUser)
        ->post(route('student.applications.store'), ['admission_cycle_id' => $this->cycle->id])
        ->assertRedirect();

    $application = ReadmissionApplication::query()->firstOrFail();

    $this->actingAs($this->admin)
        ->patch(route('admin.applications.review', $application), [
            'status' => ReadmissionApplication::STATUS_APPROVED,
            'remarks' => 'Approved.',
        ])
        ->assertRedirect(route('admin.applications.show', $application));

    $application->refresh();

    expect($application->status)->toBe(ReadmissionApplication::STATUS_APPROVED)
        ->and($application->statusLogs)->toHaveCount(2)
        ->and($this->student->admissionHistories()->count())->toBe(2)
        ->and($this->student->admissionHistories()->where('readmission_application_id', $application->id)->exists())->toBeTrue();
});

it('records rejection without changing admission history', function () {
    $this->actingAs($this->studentUser)
        ->post(route('student.applications.store'), ['admission_cycle_id' => $this->cycle->id])
        ->assertRedirect();

    $application = ReadmissionApplication::query()->firstOrFail();

    $this->actingAs($this->admin)
        ->patch(route('admin.applications.review', $application), [
            'status' => ReadmissionApplication::STATUS_REJECTED,
            'remarks' => 'Required documents are missing.',
        ])
        ->assertRedirect(route('admin.applications.show', $application));

    expect($application->fresh()->status)->toBe(ReadmissionApplication::STATUS_REJECTED)
        ->and($this->student->admissionHistories()->count())->toBe(1)
        ->and($application->statusLogs()->count())->toBe(2);
});

it('allows an administrator to record semester completion without removing admission history', function () {
    $this->history->update(['completed_at' => null]);

    $this->actingAs($this->admin)
        ->patch(route('admin.students.admission-histories.complete', [$this->student, $this->history]), [
            'completed_at' => '2025-12-01',
        ])
        ->assertRedirect(route('admin.students.show', $this->student));

    $this->history->refresh();

    expect($this->student->admissionHistories()->count())->toBe(1)
        ->and($this->history->completed_at->toDateString())->toBe('2025-12-01')
        ->and(app(EligibilityService::class)->evaluate($this->student, $this->cycle)->eligible)->toBeTrue();
});

it('filters administrative applications by session semester category and status', function () {
    $this->studentUser->update(['name' => 'Visible Applicant']);
    $visibleApplication = ReadmissionApplication::factory()->create([
        'student_id' => $this->student->id,
        'admission_cycle_id' => $this->cycle->id,
        'category' => ReadmissionApplication::CATEGORY_REGULAR,
        'status' => ReadmissionApplication::STATUS_SUBMITTED,
    ]);
    $otherUser = User::factory()->create([
        'name' => 'Hidden Applicant',
        'role' => User::ROLE_STUDENT,
    ]);
    $otherStudent = Student::factory()->create(['user_id' => $otherUser->id]);
    ReadmissionApplication::factory()->create([
        'student_id' => $otherStudent->id,
        'admission_cycle_id' => $this->cycle->id,
        'category' => ReadmissionApplication::CATEGORY_BACKLOG,
        'status' => ReadmissionApplication::STATUS_REJECTED,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.applications.index', [
            'academic_session_id' => $this->targetSession->id,
            'semester_id' => $this->semester2->id,
            'category' => ReadmissionApplication::CATEGORY_REGULAR,
            'status' => ReadmissionApplication::STATUS_SUBMITTED,
        ]))
        ->assertOk()
        ->assertSee('Visible Applicant')
        ->assertDontSee('Hidden Applicant')
        ->assertSee(route('admin.applications.show', $visibleApplication));
});

it('filters students by the category of their latest admission-history record', function () {
    $this->history->update(['category' => AdmissionHistory::CATEGORY_REGULAR]);
    $backlogUser = User::factory()->create(['role' => User::ROLE_STUDENT]);
    $backlogStudent = Student::factory()->create([
        'user_id' => $backlogUser->id,
        'admission_number' => 'RN-BACKLOG-01',
    ]);
    AdmissionHistory::factory()->create([
        'student_id' => $backlogStudent->id,
        'academic_session_id' => $this->targetSession->id,
        'semester_id' => $this->semester2->id,
        'category' => AdmissionHistory::CATEGORY_BACKLOG,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.students.index', ['category' => AdmissionHistory::CATEGORY_REGULAR]))
        ->assertOk()
        ->assertSee($this->student->admission_number)
        ->assertDontSee($backlogStudent->admission_number);

    $this->get(route('admin.students.index', ['category' => AdmissionHistory::CATEGORY_BACKLOG]))
        ->assertOk()
        ->assertSee($backlogStudent->admission_number)
        ->assertDontSee($this->student->admission_number);
});

it('allows an administrator to assign roles without allowing self-demotion', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.users.index'))
        ->assertOk();

    $this->patch(route('admin.users.role.update', $this->studentUser), [
        'role' => User::ROLE_ADMIN,
    ])->assertRedirect(route('admin.users.index'));

    expect($this->studentUser->fresh()->role)->toBe(User::ROLE_ADMIN);

    $this->from(route('admin.users.index'))
        ->patch(route('admin.users.role.update', $this->admin), [
            'role' => User::ROLE_STUDENT,
        ])
        ->assertSessionHasErrors('role');

    expect($this->admin->fresh()->role)->toBe(User::ROLE_ADMIN);
});

it('does not expose another student’s application through student pages', function () {
    $otherUser = User::factory()->create([
        'name' => 'Other Student',
        'role' => User::ROLE_STUDENT,
    ]);
    $otherStudent = Student::factory()->create(['user_id' => $otherUser->id]);
    $otherSession = AcademicSession::factory()->create([
        'name' => 'Other Academic Session',
        'starts_on' => '2030-01-01',
        'ends_on' => '2030-12-31',
    ]);
    $otherCycle = AdmissionCycle::factory()->create([
        'academic_session_id' => $otherSession->id,
        'semester_id' => $this->semester2->id,
        'application_starts_at' => '2030-01-01 00:00:00',
        'application_ends_at' => '2030-02-01 00:00:00',
    ]);
    ReadmissionApplication::factory()->create([
        'student_id' => $otherStudent->id,
        'admission_cycle_id' => $otherCycle->id,
    ]);

    $this->actingAs($this->studentUser)
        ->get(route('student.applications.index'))
        ->assertOk()
        ->assertSee('You have not submitted an application.')
        ->assertDontSee($otherSession->name);
});

it('requires a reason when an administrator rejects an application', function () {
    $application = ReadmissionApplication::factory()->create([
        'student_id' => $this->student->id,
        'admission_cycle_id' => $this->cycle->id,
    ]);

    $this->actingAs($this->admin)
        ->from(route('admin.applications.show', $application))
        ->patch(route('admin.applications.review', $application), [
            'status' => ReadmissionApplication::STATUS_REJECTED,
        ])
        ->assertSessionHasErrors('remarks');

    expect($application->fresh()->status)->toBe(ReadmissionApplication::STATUS_SUBMITTED);
});

it('prevents students and guests from accessing administrative application routes', function () {
    $this->actingAs($this->studentUser)
        ->get(route('admin.applications.index'))
        ->assertForbidden();

    $this->patch(route('admin.users.role.update', $this->studentUser), [
        'role' => User::ROLE_ADMIN,
    ])->assertForbidden();

    expect($this->studentUser->fresh()->role)->toBe(User::ROLE_STUDENT);

    auth()->logout();

    $this->get(route('admin.applications.index'))
        ->assertRedirect(route('login'));
});

it('shows accurate administrative dashboard counts', function () {
    ReadmissionApplication::factory()->create([
        'student_id' => $this->student->id,
        'admission_cycle_id' => $this->cycle->id,
        'category' => ReadmissionApplication::CATEGORY_REGULAR,
        'status' => ReadmissionApplication::STATUS_APPROVED,
    ]);

    $backlogUser = User::factory()->create(['role' => User::ROLE_STUDENT]);
    $backlogStudent = Student::factory()->create(['user_id' => $backlogUser->id]);
    $earlierSession = AcademicSession::factory()->create([
        'name' => '2024-2025',
        'starts_on' => '2024-01-01',
        'ends_on' => '2024-12-31',
    ]);
    AdmissionHistory::factory()->create([
        'student_id' => $backlogStudent->id,
        'academic_session_id' => $earlierSession->id,
        'semester_id' => $this->semester1->id,
        'category' => AdmissionHistory::CATEGORY_BACKLOG,
    ]);
    AdmissionHistory::factory()->create([
        'student_id' => $backlogStudent->id,
        'academic_session_id' => $this->targetSession->id,
        'semester_id' => $this->semester2->id,
        'category' => AdmissionHistory::CATEGORY_BACKLOG,
    ]);
    $transitionUser = User::factory()->create(['role' => User::ROLE_STUDENT]);
    $transitionStudent = Student::factory()->create(['user_id' => $transitionUser->id]);
    AdmissionHistory::factory()->create([
        'student_id' => $transitionStudent->id,
        'academic_session_id' => $earlierSession->id,
        'semester_id' => $this->semester1->id,
        'category' => AdmissionHistory::CATEGORY_BACKLOG,
    ]);
    AdmissionHistory::factory()->create([
        'student_id' => $transitionStudent->id,
        'academic_session_id' => $this->targetSession->id,
        'semester_id' => $this->semester2->id,
        'category' => AdmissionHistory::CATEGORY_REGULAR,
    ]);
    ReadmissionApplication::factory()->create([
        'student_id' => $backlogStudent->id,
        'admission_cycle_id' => $this->cycle->id,
        'category' => ReadmissionApplication::CATEGORY_BACKLOG,
        'status' => ReadmissionApplication::STATUS_APPROVED,
    ]);

    foreach ([
        [ReadmissionApplication::CATEGORY_REGULAR, ReadmissionApplication::STATUS_SUBMITTED],
        [ReadmissionApplication::CATEGORY_REGULAR, ReadmissionApplication::STATUS_REJECTED],
    ] as [$category, $status]) {
        $user = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $student = Student::factory()->create(['user_id' => $user->id]);
        ReadmissionApplication::factory()->create([
            'student_id' => $student->id,
            'admission_cycle_id' => $this->cycle->id,
            'category' => $category,
            'status' => $status,
        ]);
    }

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            'Total students',
            '5',
            'Approved regular re-admissions',
            '1',
            'Backlog / ex-regular students',
            '1',
            'Pending applications',
            '1',
            'Approved applications',
            '2',
            'Rejected applications',
            '1',
        ]);
});

it('keeps student dashboard query count stable as open cycles increase', function () {
    $this->actingAs($this->studentUser);
    DB::enableQueryLog();
    DB::flushQueryLog();

    $this->get(route('student.dashboard'))->assertOk();
    $dashboardBaseCount = count(DB::getQueryLog());
    DB::flushQueryLog();

    $this->get(route('student.applications.create'))->assertOk();
    $applicationBaseCount = count(DB::getQueryLog());
    DB::flushQueryLog();

    foreach ([3, 4, 5] as $sequence) {
        $semester = Semester::factory()->create([
            'name' => "Semester {$sequence}",
            'sequence' => $sequence,
        ]);
        AdmissionCycle::factory()->create([
            'academic_session_id' => $this->targetSession->id,
            'semester_id' => $semester->id,
            'application_starts_at' => '2026-05-01 00:00:00',
            'application_ends_at' => '2026-06-01 23:59:59',
        ]);
    }

    DB::flushQueryLog();
    $this->get(route('student.dashboard'))->assertOk();
    $dashboardExpandedCount = count(DB::getQueryLog());
    DB::flushQueryLog();

    $this->get(route('student.applications.create'))->assertOk();
    $applicationExpandedCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($dashboardExpandedCount)->toBeLessThanOrEqual($dashboardBaseCount + 1)
        ->and($applicationExpandedCount)->toBeLessThanOrEqual($applicationBaseCount + 1);
});

it('renders the student and administrator profile and application pages', function () {
    $application = ReadmissionApplication::factory()->create([
        'student_id' => $this->student->id,
        'admission_cycle_id' => $this->cycle->id,
    ]);

    $this->actingAs($this->admin);

    foreach ([
        route('admin.dashboard'),
        route('admin.students.index'),
        route('admin.students.create'),
        route('admin.students.show', $this->student),
        route('admin.students.edit', $this->student),
        route('admin.applications.index'),
        route('admin.applications.show', $application),
        route('admin.users.index'),
    ] as $url) {
        $this->get($url)->assertOk();
    }

    $this->actingAs($this->studentUser);

    $this->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Current eligibility and available cycles')
        ->assertSee('Last completed cycle:')
        ->assertSee('Not eligible')
        ->assertSee('awaiting review');

    foreach ([
        route('student.profile'),
        route('student.applications.index'),
        route('student.applications.create'),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});
