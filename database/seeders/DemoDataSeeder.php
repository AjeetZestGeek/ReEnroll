<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\AdmissionCycle;
use App\Models\AdmissionHistory;
use App\Models\ApplicationStatusLog;
use App\Models\ReadmissionApplication;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('The demo dataset can only be seeded in local or testing environments.');
        }

        if (! config('demo.seeding_enabled')) {
            throw new RuntimeException('Enable REENROLL_DEMO_SEEDING in the local environment before seeding demo data.');
        }

        $adminPassword = $this->password('admin_password', 'REENROLL_DEMO_ADMIN_PASSWORD');
        $studentPassword = $this->password('student_password', 'REENROLL_DEMO_STUDENT_PASSWORD');

        DB::transaction(function () use ($adminPassword, $studentPassword): void {
            $this->call(AcademicFoundationSeeder::class);

            $semesters = Semester::query()
                ->whereIn('sequence', range(1, 8))
                ->get()
                ->keyBy('sequence');

            if ($semesters->count() !== 8) {
                throw new RuntimeException('The eight-semester catalog could not be prepared.');
            }

            $targetStart = $this->currentAcademicYearStart();
            $sessions = [
                'history_3' => $this->session('Demo History Session 3', $targetStart->subYears(3)),
                'history_2' => $this->session('Demo History Session 2', $targetStart->subYears(2)),
                'history_1' => $this->session('Demo History Session 1', $targetStart->subYear()),
                'current' => $this->session('Demo Current Session', $targetStart),
            ];

            $now = CarbonImmutable::now();
            $cycles = [
                'old_expired' => $this->cycle(
                    $sessions['history_3'],
                    $semesters->get(2),
                    CarbonImmutable::instance($sessions['history_3']->starts_on)->addMonths(7),
                    CarbonImmutable::instance($sessions['history_3']->starts_on)->addMonths(8),
                    true,
                ),
                'missed_1' => $this->cycle(
                    $sessions['history_2'],
                    $semesters->get(2),
                    CarbonImmutable::instance($sessions['history_2']->starts_on)->addMonths(2),
                    CarbonImmutable::instance($sessions['history_2']->starts_on)->addMonths(3),
                    true,
                ),
                'missed_2' => $this->cycle(
                    $sessions['history_1'],
                    $semesters->get(2),
                    CarbonImmutable::instance($sessions['history_1']->starts_on)->addMonths(2),
                    CarbonImmutable::instance($sessions['history_1']->starts_on)->addMonths(3),
                    true,
                ),
                'current_semester_2' => $this->cycle(
                    $sessions['current'],
                    $semesters->get(2),
                    $now->subDays(7)->setTime(9, 0),
                    $now->addDays(30)->setTime(17, 0),
                    true,
                    1,
                ),
                'current_semester_3' => $this->cycle(
                    $sessions['current'],
                    $semesters->get(3),
                    $now->subDays(7)->setTime(9, 0),
                    $now->addDays(30)->setTime(17, 0),
                    false,
                ),
                'future_semester_4' => $this->cycle(
                    $sessions['current'],
                    $semesters->get(4),
                    $now->addDays(14)->setTime(9, 0),
                    $now->addDays(44)->setTime(17, 0),
                    true,
                ),
            ];

            $admin = $this->demoUser(
                'ReEnroll Demo Admin',
                'admin.demo@reenroll.test',
                User::ROLE_ADMIN,
                $adminPassword,
            );

            $students = [
                'rahul' => $this->demoStudent(
                    'Rahul Sharma',
                    'rahul.sharma@reenroll.test',
                    'RN-DEMO-0001',
                    '555-0101',
                    '2001-03-18',
                    $studentPassword,
                ),
                'priya' => $this->demoStudent(
                    'Priya Singh',
                    'priya.singh@reenroll.test',
                    'RN-DEMO-0002',
                    '555-0102',
                    '2002-07-12',
                    $studentPassword,
                ),
                'amit' => $this->demoStudent(
                    'Amit Kumar',
                    'amit.kumar@reenroll.test',
                    'RN-DEMO-0003',
                    '555-0103',
                    '2001-11-04',
                    $studentPassword,
                ),
                'neha' => $this->demoStudent(
                    'Neha Verma',
                    'neha.verma@reenroll.test',
                    'RN-DEMO-0004',
                    '555-0104',
                    '2002-02-23',
                    $studentPassword,
                ),
                'vikash' => $this->demoStudent(
                    'Vikash Gupta',
                    'vikash.gupta@reenroll.test',
                    'RN-DEMO-0005',
                    '555-0105',
                    '2000-09-30',
                    $studentPassword,
                ),
            ];

            $this->history(
                $students['rahul'],
                $sessions['history_1'],
                $semesters->get(1),
                $admin,
                AdmissionHistory::CATEGORY_INITIAL,
                CarbonImmutable::instance($sessions['history_1']->starts_on)->addMonths(6),
            );
            $this->history(
                $students['priya'],
                $sessions['history_2'],
                $semesters->get(1),
                $admin,
                AdmissionHistory::CATEGORY_INITIAL,
                CarbonImmutable::instance($sessions['history_2']->starts_on)->addMonths(6),
            );
            $this->history(
                $students['amit'],
                $sessions['history_3'],
                $semesters->get(1),
                $admin,
                AdmissionHistory::CATEGORY_INITIAL,
                CarbonImmutable::instance($sessions['history_3']->starts_on)->addMonths(6),
            );
            $this->history(
                $students['vikash'],
                $sessions['history_1'],
                $semesters->get(2),
                $admin,
                AdmissionHistory::CATEGORY_INITIAL,
                null,
                createdAt: CarbonImmutable::instance($sessions['history_1']->starts_on)->addMonths(6),
            );

            $this->history(
                $students['neha'],
                $sessions['history_3'],
                $semesters->get(1),
                $admin,
                AdmissionHistory::CATEGORY_INITIAL,
                CarbonImmutable::instance($sessions['history_3']->starts_on)->addMonths(6),
            );

            $rejectedAt = CarbonImmutable::instance($cycles['old_expired']->application_starts_at)->addDays(8);
            $rejectedApplication = $this->application(
                $students['neha'],
                $cycles['old_expired'],
                ReadmissionApplication::CATEGORY_REGULAR,
                ReadmissionApplication::STATUS_REJECTED,
                CarbonImmutable::instance($cycles['old_expired']->application_starts_at)->addDay(),
                $admin,
                $rejectedAt,
                'Previous application was not approved.',
            );
            $this->statusLog(
                $rejectedApplication,
                $students['neha']->user,
                null,
                ReadmissionApplication::STATUS_SUBMITTED,
                null,
                CarbonImmutable::instance($rejectedApplication->submitted_at),
            );
            $this->statusLog(
                $rejectedApplication,
                $admin,
                ReadmissionApplication::STATUS_SUBMITTED,
                ReadmissionApplication::STATUS_REJECTED,
                $rejectedApplication->review_remarks,
                $rejectedAt,
            );

            $approvedAt = CarbonImmutable::instance($cycles['missed_1']->application_starts_at)->addDays(8);
            $approvedApplication = $this->application(
                $students['neha'],
                $cycles['missed_1'],
                ReadmissionApplication::CATEGORY_REGULAR,
                ReadmissionApplication::STATUS_APPROVED,
                CarbonImmutable::instance($cycles['missed_1']->application_starts_at)->addDay(),
                $admin,
                $approvedAt,
                'Approved for the next semester.',
            );
            $this->statusLog(
                $approvedApplication,
                $students['neha']->user,
                null,
                ReadmissionApplication::STATUS_SUBMITTED,
                null,
                CarbonImmutable::instance($approvedApplication->submitted_at),
            );
            $this->statusLog(
                $approvedApplication,
                $admin,
                ReadmissionApplication::STATUS_SUBMITTED,
                ReadmissionApplication::STATUS_APPROVED,
                $approvedApplication->review_remarks,
                $approvedAt,
            );
            $this->history(
                $students['neha'],
                $sessions['history_2'],
                $semesters->get(2),
                $admin,
                AdmissionHistory::CATEGORY_REGULAR,
                CarbonImmutable::instance($sessions['history_2']->starts_on)->addMonths(10),
                $cycles['missed_1'],
                $approvedApplication,
                $approvedAt,
            );

            $submittedAt = CarbonImmutable::instance($cycles['current_semester_3']->application_starts_at)->addHour();
            $submittedApplication = $this->application(
                $students['neha'],
                $cycles['current_semester_3'],
                ReadmissionApplication::CATEGORY_REGULAR,
                ReadmissionApplication::STATUS_SUBMITTED,
                $submittedAt,
            );
            $this->statusLog(
                $submittedApplication,
                $students['neha']->user,
                null,
                ReadmissionApplication::STATUS_SUBMITTED,
                null,
                $submittedAt,
            );
        });
    }

    private function password(string $key, string $environmentVariable): string
    {
        $password = config("demo.{$key}");

        if (! is_string($password) || strlen($password) < 16) {
            throw new InvalidArgumentException("Set {$environmentVariable} to a unique password of at least 16 characters in the local .env file.");
        }

        return $password;
    }

    private function currentAcademicYearStart(): CarbonImmutable
    {
        $now = CarbonImmutable::now();
        $startYear = $now->month >= 7 ? $now->year : $now->year - 1;

        return CarbonImmutable::create($startYear, 7, 1, 0, 0, 0, $now->getTimezone());
    }

    private function session(string $name, CarbonImmutable $startsOn): AcademicSession
    {
        $existing = AcademicSession::query()->where('name', $name)->first();

        if ($existing) {
            return $existing;
        }

        for ($dayOffset = 0; $dayOffset <= 31; $dayOffset++) {
            $candidateStart = $startsOn->addDays($dayOffset);
            $startDate = $candidateStart->toDateString();

            if (! AcademicSession::query()->whereDate('starts_on', $startDate)->exists()) {
                return AcademicSession::query()->create([
                    'name' => $name,
                    'starts_on' => $startDate,
                    'ends_on' => $candidateStart->addYear()->subDay()->toDateString(),
                ]);
            }
        }

        throw new RuntimeException("A unique start date could not be found for demo session {$name}.");
    }

    private function cycle(
        AcademicSession $session,
        Semester $semester,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        bool $allowsBacklog,
        ?int $maximumMissedCycles = null,
    ): AdmissionCycle {
        return AdmissionCycle::query()->firstOrCreate(
            [
                'academic_session_id' => $session->id,
                'semester_id' => $semester->id,
            ],
            [
                'application_starts_at' => $startsAt,
                'application_ends_at' => $endsAt,
                'allows_backlog' => $allowsBacklog,
                'maximum_missed_cycles' => $maximumMissedCycles,
            ],
        );
    }

    private function demoUser(string $name, string $email, string $role, string $password): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'role' => $role,
            ],
        );

        if ($user->name !== $name || $user->role !== $role) {
            throw new RuntimeException("The existing demo account {$email} has unexpected identity or role data.");
        }

        if (! Hash::check($password, $user->password)) {
            throw new RuntimeException("The configured demo password does not match the existing account {$email}.");
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }

    private function demoStudent(
        string $name,
        string $email,
        string $admissionNumber,
        string $phone,
        string $dateOfBirth,
        string $password,
    ): Student {
        $user = $this->demoUser($name, $email, User::ROLE_STUDENT, $password);
        $student = Student::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'admission_number' => $admissionNumber,
                'phone' => $phone,
                'date_of_birth' => $dateOfBirth,
                'program' => 'Bachelor of Computer Applications',
                'department' => 'Computer Science',
            ],
        );

        if ($student->admission_number !== $admissionNumber) {
            throw new RuntimeException("The existing demo student profile for {$email} has a different admission number.");
        }

        return $student;
    }

    private function history(
        Student $student,
        AcademicSession $session,
        Semester $semester,
        User $recorder,
        string $category,
        ?CarbonImmutable $completedAt,
        ?AdmissionCycle $cycle = null,
        ?ReadmissionApplication $application = null,
        ?CarbonImmutable $createdAt = null,
    ): AdmissionHistory {
        $history = AdmissionHistory::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_session_id' => $session->id,
                'semester_id' => $semester->id,
            ],
            [
                'admission_cycle_id' => $cycle?->id,
                'readmission_application_id' => $application?->id,
                'recorded_by' => $recorder->id,
                'category' => $category,
                'completed_at' => $completedAt,
            ],
        );

        if ($history->wasRecentlyCreated && $createdAt !== null) {
            $history->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }

        return $history;
    }

    private function application(
        Student $student,
        AdmissionCycle $cycle,
        string $category,
        string $status,
        CarbonImmutable $submittedAt,
        ?User $reviewer = null,
        ?CarbonImmutable $reviewedAt = null,
        ?string $remarks = null,
    ): ReadmissionApplication {
        return ReadmissionApplication::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'admission_cycle_id' => $cycle->id,
            ],
            [
                'category' => $category,
                'status' => $status,
                'submitted_at' => $submittedAt,
                'reviewed_by' => $reviewer?->id,
                'reviewed_at' => $reviewedAt,
                'review_remarks' => $remarks,
            ],
        );
    }

    private function statusLog(
        ReadmissionApplication $application,
        User $actor,
        ?string $fromStatus,
        string $toStatus,
        ?string $remarks,
        CarbonImmutable $occurredAt,
    ): void {
        $log = ApplicationStatusLog::query()->firstOrNew([
            'readmission_application_id' => $application->id,
            'changed_by' => $actor->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
        ]);

        if (! $log->exists) {
            $log->forceFill([
                'remarks' => $remarks,
                'created_at' => $occurredAt,
            ])->save();
        }
    }
}
