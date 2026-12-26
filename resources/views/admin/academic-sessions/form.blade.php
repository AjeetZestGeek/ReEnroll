<form class="card card-body" method="POST" action="{{ $formAction }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="mb-3">
        <label class="form-label" for="name">Session name</label>
        <input class="form-control" id="name" name="name" value="{{ old('name', $academicSession->name) }}" required maxlength="100">
        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="starts_on">Start date</label>
            <input class="form-control" id="starts_on" name="starts_on" type="date" value="{{ old('starts_on', $academicSession->starts_on?->format('Y-m-d')) }}" required>
            @error('starts_on')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="ends_on">End date</label>
            <input class="form-control" id="ends_on" name="ends_on" type="date" value="{{ old('ends_on', $academicSession->ends_on?->format('Y-m-d')) }}" required>
            @error('ends_on')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </div>

    <div>
        <button class="btn btn-primary" type="submit">Save session</button>
        <a class="btn btn-link" href="{{ route('admin.academic-sessions.index') }}">Cancel</a>
    </div>
</form>
