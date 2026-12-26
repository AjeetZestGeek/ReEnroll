<form class="card card-body" method="POST" action="{{ $formAction }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="mb-3">
        <label class="form-label" for="name">Semester name</label>
        <input class="form-control" id="name" name="name" value="{{ old('name', $semester->name) }}" required maxlength="100">
        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label" for="sequence">Semester sequence</label>
        <input class="form-control" id="sequence" name="sequence" type="number" min="1" value="{{ old('sequence', $semester->sequence) }}" required>
        @error('sequence')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div>
        <button class="btn btn-primary" type="submit">Save semester</button>
        <a class="btn btn-link" href="{{ route('admin.semesters.index') }}">Cancel</a>
    </div>
</form>
