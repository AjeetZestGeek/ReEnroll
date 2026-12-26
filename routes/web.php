<?php

use App\Http\Controllers\Admin\AcademicSessionController;
use App\Http\Controllers\Admin\AdmissionCycleController;
use App\Http\Controllers\Admin\AdmissionHistoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ReadmissionApplicationController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\ReadmissionApplicationController as StudentReadmissionApplicationController;
use App\Http\Controllers\Student\StudentDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [StudentDashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('academic-sessions', AcademicSessionController::class)
            ->except(['show', 'destroy'])
            ->parameters(['academic-sessions' => 'academicSession']);
        Route::resource('semesters', SemesterController::class)
            ->except(['show', 'destroy']);
        Route::resource('admission-cycles', AdmissionCycleController::class)
            ->except(['show', 'destroy'])
            ->parameters(['admission-cycles' => 'admissionCycle']);
        Route::resource('students', StudentController::class)->except(['destroy']);
        Route::patch('students/{student}/admission-histories/{admissionHistory}', [AdmissionHistoryController::class, 'complete'])
            ->middleware('throttle:20,1')
            ->name('students.admission-histories.complete');
        Route::get('users', [UserRoleController::class, 'index'])->name('users.index');
        Route::patch('users/{user}/role', [UserRoleController::class, 'update'])
            ->middleware('throttle:10,1')
            ->name('users.role.update');
        Route::get('applications', [ReadmissionApplicationController::class, 'index'])
            ->name('applications.index');
        Route::get('applications/{readmissionApplication}', [ReadmissionApplicationController::class, 'show'])
            ->name('applications.show');
        Route::patch('applications/{readmissionApplication}', [ReadmissionApplicationController::class, 'review'])
            ->middleware('throttle:20,1')
            ->name('applications.review');
    });

Route::prefix('student')
    ->name('student.')
    ->middleware(['auth', 'role:student'])
    ->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [StudentDashboardController::class, 'profile'])->name('profile');
        Route::get('/applications', [StudentReadmissionApplicationController::class, 'index'])
            ->name('applications.index');
        Route::get('/applications/create', [StudentReadmissionApplicationController::class, 'create'])
            ->name('applications.create');
        Route::post('/applications', [StudentReadmissionApplicationController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('applications.store');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
