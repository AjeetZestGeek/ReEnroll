<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveAdmissionCycleRequest;
use App\Models\AcademicSession;
use App\Models\AdmissionCycle;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdmissionCycleController extends Controller
{
    public function index(): View
    {
        return view('admin.admission-cycles.index', [
            'cycles' => AdmissionCycle::query()
                ->with(['academicSession', 'semester'])
                ->orderByDesc('application_starts_at')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.admission-cycles.create', $this->formData(new AdmissionCycle));
    }

    public function store(SaveAdmissionCycleRequest $request): RedirectResponse
    {
        AdmissionCycle::create($request->validated());

        return to_route('admin.admission-cycles.index')
            ->with('status', 'Re-enrollment cycle created.');
    }

    public function edit(AdmissionCycle $admissionCycle): View
    {
        return view('admin.admission-cycles.edit', $this->formData($admissionCycle));
    }

    public function update(
        SaveAdmissionCycleRequest $request,
        AdmissionCycle $admissionCycle,
    ): RedirectResponse
    {
        $admissionCycle->update($request->validated());

        return to_route('admin.admission-cycles.index')
            ->with('status', 'Re-enrollment cycle updated.');
    }

    /**
     * @return array{admissionCycle: AdmissionCycle, academicSessions: \Illuminate\Database\Eloquent\Collection, semesters: \Illuminate\Database\Eloquent\Collection}
     */
    private function formData(AdmissionCycle $admissionCycle): array
    {
        return [
            'admissionCycle' => $admissionCycle,
            'academicSessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'semesters' => Semester::query()->orderBy('sequence')->get(),
        ];
    }
}
