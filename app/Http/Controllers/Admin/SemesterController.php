<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveSemesterRequest;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(): View
    {
        return view('admin.semesters.index', [
            'semesters' => Semester::query()->orderBy('sequence')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.semesters.create', [
            'semester' => new Semester,
        ]);
    }

    public function store(SaveSemesterRequest $request): RedirectResponse
    {
        Semester::create($request->validated());

        return to_route('admin.semesters.index')
            ->with('status', 'Semester created.');
    }

    public function edit(Semester $semester): View
    {
        return view('admin.semesters.edit', compact('semester'));
    }

    public function update(
        SaveSemesterRequest $request,
        Semester $semester,
    ): RedirectResponse
    {
        $semester->update($request->validated());

        return to_route('admin.semesters.index')
            ->with('status', 'Semester updated.');
    }
}
