<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Strand;
use App\Models\StudentAssignmentHistory;
use App\Models\User;
use App\Rules\SchoolYear as SchoolYearRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', Rule::in(['Admin', 'Teacher', 'Student'])]]);
        $canManageUsers = $request->user()->can('users.manage');
        $canManageAssignments = $request->user()->can('assignments.manage');
        $query = User::query()->with('roles:id,name')->when($filters['q'] ?? null, fn (Builder $query, string $term): Builder => $query->where(fn (Builder $query): Builder => $query->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%')))->when($filters['role'] ?? null, fn (Builder $query, string $role): Builder => $query->whereHas('roles', fn (Builder $query): Builder => $query->where('name', $role)));

        if (! $canManageUsers) {
            $query->role('Teacher');
        }
        if ($canManageUsers) {
            $query->with(['studentAssignmentHistory' => fn (HasMany $history): HasMany => $history->orderByDesc('id')]);
        }
        if ($canManageAssignments) {
            $query->with(['teacherAssignments' => fn (HasMany $assignments): HasMany => $assignments->with('strand:id,name,code')->withCount('evaluations')->orderByDesc('id')]);
        }

        return Inertia::render('admin/Users', ['canManageUsers' => $canManageUsers, 'canManageAssignments' => $canManageAssignments, 'users' => $query->orderByDesc('id')->paginate(20)->withQueryString()->through(fn (User $user): array => [...$user->only(['id', 'name', 'email', 'strand_id', 'school_year', 'grade_level', 'section', 'school_id', 'mobile', 'is_active', 'is_approved', 'avatar']), 'role' => $user->getRoleNames()->first(), 'email_verified' => $user->hasVerifiedEmail(), ...($canManageUsers ? ['student_assignment_history' => $user->studentAssignmentHistory, 'enrollment_started_at' => $user->enrollment_started_at] : []), ...($canManageAssignments ? ['assignments' => $user->teacherAssignments] : [])]), 'strands' => Strand::orderBy('name')->get(['id', 'name', 'code', 'is_active']), 'filters' => $filters, 'sections' => Section::orderBy('name')->get(['id', 'name']), 'schoolYears' => SchoolYear::orderByDesc('name')->get(['id', 'name'])]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        Gate::authorize('roles.assign');
        $this->saveAccount($request);

        return to_route('users.index')->with('success', 'School account created.');
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('roles.assign');
        $this->saveAccount($request, $user);

        return to_route($request->user()->id === $user->id ? 'dashboard' : 'users.index')->with('success', 'Account updated.');
    }

    public function approve(User $user): RedirectResponse
    {
        Gate::authorize('roles.assign');
        $user->forceFill(['is_approved' => true])->save();

        return to_route('users.index')->with('success', 'Account approved. The user may now sign in if their account is active.');
    }

    public function updateEnrollment(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->hasRole('Student'), 403);
        $data = $request->validate([
            'action' => ['sometimes', Rule::in(['move', 'correct'])],
            'strand_id' => ['required', 'integer', Rule::exists('strands', 'id')->where('is_active', true)],
            'school_year' => ['required', new SchoolYearRule, Rule::exists('school_years', 'name')],
            'grade_level' => ['required', 'integer', Rule::in([11, 12])],
            'section' => ['required', 'string', 'max:80', Rule::exists('sections', 'name')],
        ]);
        $action = $data['action'] ?? 'move';
        unset($data['action']);
        DB::transaction(function () use ($user, $data, $action): void {
            $student = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($student->hasRole('Student'), 403);
            $changed = collect($data)->contains(fn ($value, $key): bool => (string) $student->getAttribute($key) !== (string) $value);
            if (! $changed) {
                return;
            }
            $previous = $student->only(['strand_id', 'school_year', 'grade_level', 'section']);
            $hasPrevious = collect($previous)->contains(fn ($value): bool => $value !== null && $value !== '');
            $changedAt = now();
            if ($action === 'move' && $hasPrevious) {
                $strand = Strand::find($student->strand_id);
                StudentAssignmentHistory::create([
                    ...$previous,
                    'student_id' => $student->id,
                    'strand_code' => $strand?->code,
                    'strand_name' => $strand?->name,
                    'started_at' => $student->enrollment_started_at,
                    'ended_at' => $changedAt,
                ]);
            }
            $student->forceFill([...$data, 'enrollment_started_at' => $action === 'move' || ! $hasPrevious ? $changedAt : $student->enrollment_started_at])->save();
        });

        return redirect()->back(fallback: route('users.index'))->with('success', 'Student assignment updated.');
    }

    private function saveAccount(SaveUserRequest $request, ?User $user = null): void
    {
        $data = $request->validated();
        $newPhotoPath = null;
        $oldPhotoPath = null;

        try {
            DB::transaction(function () use ($request, $data, $user, &$newPhotoPath, &$oldPhotoPath): void {
                if ($user) {
                    $admins = User::where('is_active', true)->where('is_approved', true)->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'Admin'))->orderBy('id')->lockForUpdate()->get();
                    $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                    if ($user->hasRole('Admin') && $user->is_active && $user->is_approved && ($data['role'] !== 'Admin' || ! $request->boolean('is_active')) && $admins->count() <= 1) {
                        throw ValidationException::withMessages(['role' => 'Keep at least one active administrator.']);
                    }
                } else {
                    $user = new User;
                }

                $fields = collect($data)->except(['role', 'password_confirmation', 'email_verified', 'photo', 'remove_photo'])->all();
                if ($user->exists && empty($fields['password'])) {
                    unset($fields['password']);
                }
                $emailChanged = $user->email !== $data['email'];
                $oldPhotoPath = $user->avatar_path;
                $photo = $request->file('photo');
                if ($photo instanceof UploadedFile) {
                    $newPhotoPath = $photo->store('profile-photos', 'public');
                    if ($newPhotoPath === false) {
                        throw ValidationException::withMessages(['photo' => 'The profile picture could not be saved. Please try again.']);
                    }
                    $fields['avatar_path'] = $newPhotoPath;
                } elseif ($request->boolean('remove_photo')) {
                    $fields['avatar_path'] = null;
                }
                $user->forceFill($fields);
                if (! $user->exists) {
                    $user->email_verified_at = $request->boolean('email_verified', true) ? now() : null;
                } elseif ($request->has('email_verified')) {
                    $user->email_verified_at = $request->boolean('email_verified') ? ($emailChanged ? now() : ($user->email_verified_at ?? now())) : null;
                } elseif ($emailChanged) {
                    $user->email_verified_at = null;
                }
                $user->save();
                $user->syncRoles([$data['role']]);
            });
        } catch (Throwable $exception) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }
            throw $exception;
        }

        if ($oldPhotoPath && ($newPhotoPath || $request->boolean('remove_photo'))) {
            Storage::disk('public')->delete($oldPhotoPath);
        }
    }
}
