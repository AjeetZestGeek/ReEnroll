<form method="POST" action="{{ $action }}" class="card">
    @csrf
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="user_id" class="form-label">Registered student account</label>
                <select id="user_id" name="user_id" class="form-select" required>
                    <option value="">Choose an account</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label for="admission_number" class="form-label">Admission number</label>
                <input id="admission_number" name="admission_number" value="{{ old('admission_number') }}" class="form-control" maxlength="50" required>
            </div>
            <div class="col-md-6">
                <label for="program" class="form-label">Program</label>
                <input id="program" name="program" value="{{ old('program') }}" class="form-control" maxlength="150" required>
            </div>
            <div class="col-md-6">
                <label for="department" class="form-label">Department</label>
                <input id="department" name="department" value="{{ old('department') }}" class="form-control" maxlength="150" required>
            </div>
            <div class="col-md-6">
                <label for="phone" class="form-label">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone') }}" class="form-control" maxlength="30">
            </div>
            <div class="col-md-6">
                <label for="date_of_birth" class="form-label">Date of birth</label>
                <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label for="academic_session_id" class="form-label">Initial academic session</label>
                <select id="academic_session_id" name="academic_session_id" class="form-select" required>
                    <option value="">Choose a session</option>
                    @foreach ($academicSessions as $session)
                        <option value="{{ $session->id }}" @selected(old('academic_session_id') == $session->id)>{{ $session->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label for="semester_id" class="form-label">Initial semester</label>
                <select id="semester_id" name="semester_id" class="form-select" required>
                    <option value="">Choose a semester</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected(old('semester_id') == $semester->id)>{{ $semester->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label for="completed_at" class="form-label">Semester completion date (optional)</label>
                <input id="completed_at" type="date" name="completed_at" value="{{ old('completed_at') }}" class="form-control">
                <div class="form-text">Leave blank if the student still needs to complete this semester.</div>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button class="btn btn-primary" type="submit">Create profile</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.students.index') }}">Cancel</a>
    </div>
</form>
