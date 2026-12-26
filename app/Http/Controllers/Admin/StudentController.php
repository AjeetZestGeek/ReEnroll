<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateStudentRequest;
use App\Http\Requests\Admin\UpdateStudentRequest;
use App\Models\AcademicSession;
use App\Models\AdmissionHistory;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'category' => [
                'nullable',
                Rule::in([
                    AdmissionHistory::CATEGORY_REGULAR,
                    AdmissionHistory::CATEGORY_BACKLOG,
                ]),
            ],
        ]);
        $query = Student::query()
            ->with(['user', 'latestAdmissionHistory'])
            ->withCount('admissionHistories');

        if (! empty($filters['category'])) {
            $query->whereHas('latestAdmissionHistory', fn ($history) => $history
                ->where('category', $filters['category']));
        }

        return view('admin.students.index', [
            'students' => $query
                ->orderBy('admission_number')
                ->paginate(15)
                ->withQueryString(),
            'category' => $filters['category'] ?? '',
        ]);
    }

    public function create(): View
    {
        return view('admin.students.create', [
            'student' => new Student,
            'users' => User::query()
                ->where('role', User::ROLE_STUDENT)
                ->doesntHave('student')
                ->orderBy('name')
                ->get(),
            'academicSessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'semesters' => Semester::query()->orderBy('sequence')->get(),
        ]);
    }

    public function store(CreateStudentRequest $request): RedirectResponse
    {
        $student = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $student = Student::create([
                'user_id' => $data['user_id'],
                'admission_number' => $data['admission_number'],
                'phone' => $data['phone'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'program' => $data['program'],
                'department' => $data['department'],
            ]);

            AdmissionHistory::create([
                'student_id' => $student->id,
                'academic_session_id' => $data['academic_session_id'],
                'semester_id' => $data['semester_id'],
                'category' => AdmissionHistory::CATEGORY_INITIAL,
                'completed_at' => $data['completed_at'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);

            return $student;
        });

        return to_route('admin.students.show', $student)
            ->with('status', 'Student profile and initial admission history created.');
    }

    public function show(Student $student): View
    {
        return view('admin.students.show', [
            'student' => $student->load([
                'user',
                'admissionHistories' => fn ($query) => $query
                    ->with(['academicSession', 'semester', 'admissionCycle'])
                    ->orderBy('id'),
                'readmissionApplications' => fn ($query) => $query
                    ->with(['admissionCycle.academicSession', 'admissionCycle.semester'])
                    ->orderByDesc('submitted_at'),
            ]),
        ]);
    }

    public function edit(Student $student): View
    {
        return view('admin.students.edit', [
            'student' => $student->load('user'),
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        return to_route('admin.students.show', $student)
            ->with('status', 'Student profile updated.');
    }
}
