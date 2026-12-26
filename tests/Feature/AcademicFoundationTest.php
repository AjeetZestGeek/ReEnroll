<?php

use App\Models\AcademicSession;
use App\Models\AdmissionCycle;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\AcademicFoundationSeeder;

it('allows an admin to create an academic session', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.academic-sessions.store'), [
            'name' => '2027-2028',
            'starts_on' => '2027-07-01',
            'ends_on' => '2028-06-30',
        ])
        ->assertRedirect(route('admin.academic-sessions.index'));

    $academicSession = AcademicSession::query()
        ->where('name', '2027-2028')
        ->firstOrFail();

    expect($academicSession->starts_on->toDateString())->toBe('2027-07-01')
        ->and($academicSession->ends_on->toDateString())->toBe('2028-06-30');
});

it('rejects an academic session whose end is before its start', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $this->actingAs($admin)
        ->from(route('admin.academic-sessions.create'))
        ->post(route('admin.academic-sessions.store'), [
            'name' => 'Invalid session',
            'starts_on' => '2027-07-01',
            'ends_on' => '2027-06-30',
        ])
        ->assertSessionHasErrors('ends_on');
});

it('denies students access to academic configuration', function () {
    $student = User::factory()->create([
        'role' => User::ROLE_STUDENT,
    ]);

    $this->actingAs($student)
        ->get(route('admin.academic-sessions.index'))
        ->assertForbidden();
});

it('allows admins to configure semester sequence', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.semesters.store'), [
            'name' => 'Semester 3',
            'sequence' => 3,
        ])
        ->assertRedirect(route('admin.semesters.index'));

    $this->assertDatabaseHas('semesters', [
        'name' => 'Semester 3',
        'sequence' => 3,
    ]);
});

it('allows admins to configure a cycle and its backlog rule', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);
    $academicSession = AcademicSession::factory()->create();
    $semester = Semester::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.admission-cycles.store'), [
            'academic_session_id' => $academicSession->id,
            'semester_id' => $semester->id,
            'application_starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'application_ends_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'allows_backlog' => '1',
            'maximum_missed_cycles' => '2',
        ])
        ->assertRedirect(route('admin.admission-cycles.index'));

    $this->assertDatabaseHas('admission_cycles', [
        'academic_session_id' => $academicSession->id,
        'semester_id' => $semester->id,
        'allows_backlog' => true,
        'maximum_missed_cycles' => 2,
    ]);
});

it('rejects duplicate cycles for the same session and semester', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);
    $cycle = AdmissionCycle::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.admission-cycles.create'))
        ->post(route('admin.admission-cycles.store'), [
            'academic_session_id' => $cycle->academic_session_id,
            'semester_id' => $cycle->semester_id,
            'application_starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'application_ends_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'allows_backlog' => true,
            'maximum_missed_cycles' => null,
        ])
        ->assertSessionHasErrors('academic_session_id');
});

it('seeds the semester catalog idempotently', function () {
    $this->seed(AcademicFoundationSeeder::class);
    $this->seed(AcademicFoundationSeeder::class);

    expect(Semester::query()->count())->toBe(8);
});
