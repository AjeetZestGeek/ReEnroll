<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('loads the login page with a csrf token', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('name="_token"', false);
});

it('logs in with valid credentials', function () {
    $user = User::factory()->create([
        'password' => 'correct-password',
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid login credentials', function () {
    $user = User::factory()->create([
        'password' => 'correct-password',
    ]);

    $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('registers a student and ignores a requested admin role', function () {
    $this->post('/register', [
        'name' => 'New Student',
        'email' => 'new-student@example.com',
        'password' => 'correct-password',
        'password_confirmation' => 'correct-password',
        'role' => User::ROLE_ADMIN,
    ])->assertRedirect('/dashboard');

    $user = User::query()->where('email', 'new-student@example.com')->firstOrFail();

    expect($user->role)->toBe(User::ROLE_STUDENT);
    $this->assertAuthenticatedAs($user);
});

it('validates registration input on the server', function () {
    $this->from('/register')->post('/register', [])
        ->assertSessionHasErrors(['name', 'email', 'password']);
});

it('hashes passwords when registering', function () {
    $this->post('/register', [
        'name' => 'New Student',
        'email' => 'hash-test@example.com',
        'password' => 'correct-password',
        'password_confirmation' => 'correct-password',
    ]);

    $user = User::query()->where('email', 'hash-test@example.com')->firstOrFail();

    expect($user->password)
        ->not->toBe('correct-password');
    expect(Hash::check('correct-password', $user->password))->toBeTrue();
});

it('allows an authenticated user to access the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertOk();
});

it('redirects guests away from the dashboard', function () {
    $this->get('/dashboard')
        ->assertRedirect('/login');
});

it('redirects guests away from the admin dashboard', function () {
    $this->get('/admin')
        ->assertRedirect('/login');
});

it('logs out and invalidates the authenticated session', function () {
    $this->actingAs(User::factory()->create())
        ->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest();
});

it('allows admins to access the admin dashboard', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Admin dashboard');
});

it('forbids students from accessing the admin dashboard', function () {
    $student = User::factory()->create([
        'role' => User::ROLE_STUDENT,
    ]);

    $this->actingAs($student)
        ->get('/admin')
        ->assertForbidden();
});

it('sends a password reset notification and accepts the reset token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', [
        'email' => $user->email,
    ])->assertSessionHas('status');

    $resetToken = null;

    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        function (ResetPassword $notification) use (&$resetToken): bool {
            $resetToken = $notification->token;

            return true;
        },
    );

    $this->post('/reset-password', [
        'token' => $resetToken,
        'email' => $user->email,
        'password' => 'new-correct-password',
        'password_confirmation' => 'new-correct-password',
    ])->assertRedirect('/login');

    expect(Hash::check('new-correct-password', $user->refresh()->password))->toBeTrue();
});

it('rate limits repeated failed login attempts', function () {
    $user = User::factory()->create([
        'password' => 'correct-password',
    ]);

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ]);
    }

    $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->getBag('default')->first('email'))
        ->toContain('Too many login attempts');
});
