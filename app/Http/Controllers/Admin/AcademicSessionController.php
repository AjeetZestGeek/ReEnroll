<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveAcademicSessionRequest;
use App\Models\AcademicSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AcademicSessionController extends Controller
{
    public function index(): View
    {
        return view('admin.academic-sessions.index', [
            'academicSessions' => AcademicSession::query()
                ->orderByDesc('starts_on')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.academic-sessions.create', [
            'academicSession' => new AcademicSession,
        ]);
    }

    public function store(SaveAcademicSessionRequest $request): RedirectResponse
    {
        AcademicSession::create($request->validated());

        return to_route('admin.academic-sessions.index')
            ->with('status', 'Academic session created.');
    }

    public function edit(AcademicSession $academicSession): View
    {
        return view('admin.academic-sessions.edit', compact('academicSession'));
    }

    public function update(
        SaveAcademicSessionRequest $request,
        AcademicSession $academicSession,
    ): RedirectResponse
    {
        $academicSession->update($request->validated());

        return to_route('admin.academic-sessions.index')
            ->with('status', 'Academic session updated.');
    }
}
