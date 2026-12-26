<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionHistory;
use App\Models\ReadmissionApplication;
use App\Models\Student;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'totalStudents' => Student::query()->count(),
            'regularReadmissions' => ReadmissionApplication::query()
                ->where('category', ReadmissionApplication::CATEGORY_REGULAR)
                ->where('status', ReadmissionApplication::STATUS_APPROVED)
                ->count(),
            'backlogStudents' => Student::query()
                ->whereHas('latestAdmissionHistory', fn ($query) => $query
                    ->where('category', AdmissionHistory::CATEGORY_BACKLOG))
                ->count(),
            'pendingApplications' => ReadmissionApplication::query()
                ->where('status', ReadmissionApplication::STATUS_SUBMITTED)
                ->count(),
            'approvedApplications' => ReadmissionApplication::query()
                ->where('status', ReadmissionApplication::STATUS_APPROVED)
                ->count(),
            'rejectedApplications' => ReadmissionApplication::query()
                ->where('status', ReadmissionApplication::STATUS_REJECTED)
                ->count(),
        ]);
    }
}
