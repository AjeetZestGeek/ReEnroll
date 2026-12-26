<form class="card card-body" method="POST" action="{{ $formAction }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="academic_session_id">Academic session</label>
            <select class="form-select" id="academic_session_id" name="academic_session_id" required>
                <option value="">Select a session</option>
                @foreach ($academicSessions as $academicSession)
                    <option value="{{ $academicSession->id }}" @selected((string) old('academic_session_id', $admissionCycle->academic_session_id) === (string) $academicSession->id)>
                        {{ $academicSession->name }}
                    </option>
                @endforeach
            </select>
            @error('academic_session_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="semester_id">Semester</label>
            <select class="form-select" id="semester_id" name="semester_id" required>
                <option value="">Select a semester</option>
                @foreach ($semesters as $semester)
                    <option value="{{ $semester->id }}" @selected((string) old('semester_id', $admissionCycle->semester_id) === (string) $semester->id)>
                        {{ $semester->name }}
                    </option>
                @endforeach
            </select>
            @error('semester_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="application_starts_at">Applications open</label>
            <input class="form-control" id="application_starts_at" name="application_starts_at" type="datetime-local" value="{{ old('application_starts_at', $admissionCycle->application_starts_at?->format('Y-m-d\\TH:i')) }}" required>
            @error('application_starts_at')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="application_ends_at">Applications close</label>
            <input class="form-control" id="application_ends_at" name="application_ends_at" type="datetime-local" value="{{ old('application_ends_at', $admissionCycle->application_ends_at?->format('Y-m-d\\TH:i')) }}" required>
            @error('application_ends_at')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" id="allows_backlog" name="allows_backlog" type="checkbox" value="1" @checked(old('allows_backlog', $admissionCycle->exists ? $admissionCycle->allows_backlog : true))>
        <label class="form-check-label" for="allows_backlog">Allow backlog / ex-regular applications</label>
    </div>

    <div class="mb-3">
        <label class="form-label" for="maximum_missed_cycles">Maximum missed cycles (blank means unlimited)</label>
        <input class="form-control" id="maximum_missed_cycles" name="maximum_missed_cycles" type="number" min="0" value="{{ old('maximum_missed_cycles', $admissionCycle->maximum_missed_cycles) }}">
        @error('maximum_missed_cycles')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div>
        <button class="btn btn-primary" type="submit">Save cycle</button>
        <a class="btn btn-link" href="{{ route('admin.admission-cycles.index') }}">Cancel</a>
    </div>
</form>
