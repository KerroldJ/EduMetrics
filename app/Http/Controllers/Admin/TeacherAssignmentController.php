<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveTeacherAssignmentRequest;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherAssignmentController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return to_route('users.index', $request->query());
    }

    public function store(SaveTeacherAssignmentRequest $request): RedirectResponse
    {
        $this->save($request);

        return redirect()->back(fallback: route('users.index'))->with('success', 'Teacher assigned.');
    }

    public function update(SaveTeacherAssignmentRequest $request, TeacherAssignment $assignment): RedirectResponse
    {
        $this->save($request, $assignment);

        return redirect()->back(fallback: route('users.index'))->with('success', 'Assignment updated.');
    }

    private function save(SaveTeacherAssignmentRequest $request, ?TeacherAssignment $assignment = null): void
    {
        DB::transaction(function () use ($request, $assignment): void {
            if ($assignment) {
                $assignment = TeacherAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
                if (! $assignment->is_active) {
                    throw ValidationException::withMessages(['assignment' => 'Past assignments cannot be changed. Create a new assignment instead.']);
                }
                if ((int) $assignment->teacher_id !== $request->integer('teacher_id')) {
                    throw ValidationException::withMessages(['teacher_id' => 'Create a separate assignment for another teacher.']);
                }
            }
            $teacher = User::whereKey($request->integer('teacher_id'))->lockForUpdate()->firstOrFail();
            if (! $teacher->hasRole('Teacher') || ! $teacher->is_active) {
                throw ValidationException::withMessages(['teacher_id' => 'Choose an active Teacher account.']);
            }
            if ($request->boolean('is_active') && TeacherAssignment::where('teacher_id', $teacher->id)
                ->where('id', '!=', $assignment?->id ?? 0)
                ->where('is_active', true)
                ->where('strand_id', $request->integer('strand_id'))
                ->where('school_year', $request->validated('school_year'))
                ->where('grade_level', $request->validated('grade_level'))
                ->where('section', $request->validated('section'))->exists()) {
                throw ValidationException::withMessages(['assignment' => 'This teacher already has an active assignment for this strand, school year, grade, and section.']);
            }
            $changed = $assignment && collect($request->safe()->except('is_active'))->contains(fn ($value, $key): bool => (string) $assignment->getAttribute($key) !== (string) $value);
            if ($changed) {
                $assignment->update(['is_active' => false, 'ended_at' => now()]);
                $assignment = null;
            }
            $data = $request->validated();
            $data['ended_at'] = $request->boolean('is_active') ? null : ($assignment?->ended_at ?? now());
            ($assignment ?? new TeacherAssignment)->fill($data)->save();
        });
    }

    public function status(Request $request, TeacherAssignment $assignment): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $assignment): void {
            $assignment = TeacherAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            if ($request->boolean('is_active') && ! $assignment->is_active) {
                throw ValidationException::withMessages(['assignment' => 'Past assignments cannot be reactivated. Create a new assignment instead.']);
            }
            $assignment->update(['is_active' => $request->boolean('is_active'), 'ended_at' => $request->boolean('is_active') ? null : ($assignment->ended_at ?? now())]);
        });

        return redirect()->back(fallback: route('users.index'))->with('success', 'Assignment status updated.');
    }
}
