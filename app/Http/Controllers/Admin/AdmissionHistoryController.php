<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompleteAdmissionHistoryRequest;
use App\Models\AdmissionHistory;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdmissionHistoryController extends Controller
{
    public function complete(
        CompleteAdmissionHistoryRequest $request,
        Student $student,
        AdmissionHistory $admissionHistory,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $student, $admissionHistory) {
            $history = $student->admissionHistories()
                ->with('academicSession')
                ->lockForUpdate()
                ->find($admissionHistory->id);

            if (! $history) {
                abort(404);
            }

            if ($history->completed_at !== null) {
                throw ValidationException::withMessages([
                    'completed_at' => 'This admission record is already marked complete.',
                ]);
            }

            $completedAt = Carbon::parse($request->validated('completed_at'));

            if ($completedAt->lt($history->academicSession->starts_on)) {
                throw ValidationException::withMessages([
                    'completed_at' => 'Completion cannot be dated before the academic session began.',
                ]);
            }

            $history->update(['completed_at' => $completedAt]);
        });

        return to_route('admin.students.show', $student)
            ->with('status', 'Semester completion recorded; admission history was preserved.');
    }
}
