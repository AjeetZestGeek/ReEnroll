<?php

use App\Models\AcademicSession;
use App\Models\AdmissionCycle;
use App\Models\AdmissionHistory;
use App\Models\ApplicationStatusLog;
use App\Models\ReadmissionApplication;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\EligibilityService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    Carbon::setTestNow('2026-12-26 12:00:00');
    config([
        'demo.seeding_enabled' => true,
        'demo.admin_password' => 'local-admin-password-2026',
        'demo.student_password' => 'local-student-password-2026',
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('seeds realistic demo scenarios idempotently with hashed development passwords', function () {
    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(AcademicSession::query()->count())->toBe(4)
        ->and(Semester::query()->count())->toBe(8)
        ->and(AdmissionCycle::query()->count())->toBe(6)
        ->and(User::query()->count())->toBe(6)
        ->and(Student::query()->count())->toBe(5)
        ->and(AdmissionHistory::query()->count())->toBe(6)
        ->and(ReadmissionApplication::query()->count())->toBe(3)
        ->and(ApplicationStatusLog::query()->count())->toBe(5);

    $admin = User::query()->where('email', 'admin.demo@reenroll.test')->firstOrFail();
    $rahul = Student::query()->whereHas('user', fn ($query) => $query
        ->where('email', 'rahul.sharma@reenroll.test'))->firstOrFail();
    $priya = Student::query()->whereHas('user', fn ($query) => $query
        ->where('email', 'priya.singh@reenroll.test'))->firstOrFail();
    $amit = Student::query()->whereHas('user', fn ($query) => $query
        ->where('email', 'amit.kumar@reenroll.test'))->firstOrFail();
    $neha = Student::query()->whereHas('user', fn ($query) => $query
        ->where('email', 'neha.verma@reenroll.test'))->firstOrFail();
    $vikash = Student::query()->whereHas('user', fn ($query) => $query
        ->where('email', 'vikash.gupta@reenroll.test'))->firstOrFail();

    expect($admin->role)->toBe(User::ROLE_ADMIN)
        ->and(Hash::check('local-admin-password-2026', $admin->password))->toBeTrue()
        ->and(Hash::check('local-student-password-2026', $rahul->user->password))->toBeTrue()
        ->and($rahul->user->role)->toBe(User::ROLE_STUDENT)
        ->and($admin->email_verified_at)->not->toBeNull();

    $currentSession = AcademicSession::query()
        ->where('name', 'Demo Current Session')
        ->firstOrFail();
    $semester2 = Semester::query()->where('sequence', 2)->firstOrFail();
    $semester3 = Semester::query()->where('sequence', 3)->firstOrFail();
    $semester2Cycle = AdmissionCycle::query()
        ->where('academic_session_id', $currentSession->id)
        ->where('semester_id', $semester2->id)
        ->firstOrFail();
    $semester3Cycle = AdmissionCycle::query()
        ->where('academic_session_id', $currentSession->id)
        ->where('semester_id', $semester3->id)
        ->firstOrFail();
    $expiredCycle = AdmissionCycle::query()
        ->whereHas('academicSession', fn ($query) => $query
            ->where('name', 'Demo History Session 3'))
        ->where('semester_id', $semester2->id)
        ->firstOrFail();
    $futureCycle = AdmissionCycle::query()
        ->where('academic_session_id', $currentSession->id)
        ->whereHas('semester', fn ($query) => $query->where('sequence', 4))
        ->firstOrFail();

    $eligibility = app(EligibilityService::class);
    $rahulDecision = $eligibility->evaluate($rahul, $semester2Cycle);
    $priyaDecision = $eligibility->evaluate($priya, $semester2Cycle);
    $amitDecision = $eligibility->evaluate($amit, $semester2Cycle);
    $vikashDecision = $eligibility->evaluate($vikash, $semester2Cycle);

    expect($rahulDecision->eligible)->toBeTrue()
        ->and($rahulDecision->category)->toBe(ReadmissionApplication::CATEGORY_REGULAR)
        ->and($priyaDecision->eligible)->toBeTrue()
        ->and($priyaDecision->category)->toBe(ReadmissionApplication::CATEGORY_BACKLOG)
        ->and($priyaDecision->missedCycles)->toBe(1)
        ->and($amitDecision->eligible)->toBeFalse()
        ->and($amitDecision->missedCycles)->toBe(2)
        ->and($vikashDecision->eligible)->toBeTrue()
        ->and($vikashDecision->requiredSemester->is($semester2))->toBeTrue()
        ->and($vikashDecision->category)->toBe(ReadmissionApplication::CATEGORY_BACKLOG)
        ->and($semester2Cycle->isOpen())->toBeTrue()
        ->and($semester2Cycle->allows_backlog)->toBeTrue()
        ->and($semester2Cycle->maximum_missed_cycles)->toBe(1)
        ->and($semester3Cycle->isOpen())->toBeTrue()
        ->and($semester3Cycle->allows_backlog)->toBeFalse()
        ->and($expiredCycle->application_ends_at->isPast())->toBeTrue()
        ->and($futureCycle->application_starts_at->isFuture())->toBeTrue()
        ->and($futureCycle->isOpen())->toBeFalse();

    $nehaApplication = $neha->readmissionApplications()
        ->where('admission_cycle_id', $semester3Cycle->id)
        ->firstOrFail();

    expect($nehaApplication->status)->toBe(ReadmissionApplication::STATUS_SUBMITTED)
        ->and($neha->readmissionApplications()->where('status', ReadmissionApplication::STATUS_APPROVED)->exists())->toBeTrue()
        ->and($neha->readmissionApplications()->where('status', ReadmissionApplication::STATUS_REJECTED)->exists())->toBeTrue();

    $approvedApplication = $neha->readmissionApplications()
        ->where('status', ReadmissionApplication::STATUS_APPROVED)
        ->firstOrFail();
    $rejectedApplication = $neha->readmissionApplications()
        ->where('status', ReadmissionApplication::STATUS_REJECTED)
        ->firstOrFail();

    expect($approvedApplication->admissionHistory)->not->toBeNull()
        ->and($rejectedApplication->admissionHistory)->toBeNull()
        ->and($approvedApplication->statusLogs()->count())->toBe(2)
        ->and($rejectedApplication->statusLogs()->count())->toBe(2);

    $this->actingAs($neha->user)
        ->post(route('student.applications.store'), [
            'admission_cycle_id' => $semester3Cycle->id,
        ])
        ->assertSessionHasErrors('admission_cycle_id');

    expect(ReadmissionApplication::query()->count())->toBe(3);
});

it('does not create a default account through the standard database seeder', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(Semester::query()->count())->toBe(8);
});

it('requires explicit opt-in before creating demo records', function () {
    config(['demo.seeding_enabled' => false]);

    expect(fn () => $this->seed(DemoDataSeeder::class))
        ->toThrow(RuntimeException::class, 'Enable REENROLL_DEMO_SEEDING');

    expect(User::query()->count())->toBe(0);
});

it('refuses to seed demo data outside local and testing environments', function () {
    $this->app->detectEnvironment(fn () => 'production');

    expect(fn () => app(DemoDataSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'only be seeded in local or testing');

    expect(User::query()->count())->toBe(0);
});
