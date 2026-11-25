<?php

use App\Models\Evaluation;
use App\Models\EvaluationForm;
use App\Models\EvaluationPeriod;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Strand;
use App\Models\TeacherAssignment;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function assignmentHistoryScenario(): array
{
    test()->freezeTime();
    test()->seed(DemoAccountSeeder::class);
    SchoolYear::factory()->create(['name' => '2026-2027']);
    Section::factory()->create(['name' => 'A']);
    Section::factory()->create(['name' => 'B']);
    $admin = User::where('email', 'admin@edumetric.test')->firstOrFail();
    $teacher = User::where('email', 'teacher@edumetric.test')->firstOrFail();
    $student = User::where('email', 'student@edumetric.test')->firstOrFail();
    $strand = Strand::factory()->create(['code' => 'OLD']);
    $newStrand = Strand::factory()->create(['code' => 'NEW']);
    $student->forceFill(['strand_id' => $strand->id, 'school_year' => '2026-2027', 'section' => 'A', 'grade_level' => 11])->save();
    $assignment = TeacherAssignment::factory()->create(['teacher_id' => $teacher->id, 'strand_id' => $strand->id, 'school_year' => '2026-2027', 'section' => 'A', 'grade_level' => 11]);
    $payload = ['teacher_id' => $teacher->id, 'strand_id' => $newStrand->id, 'school_year' => '2026-2027', 'section' => 'B', 'grade_level' => 12, 'is_active' => true];

    return compact('admin', 'teacher', 'student', 'strand', 'newStrand', 'assignment', 'payload');
}

test('moving a teacher creates a new assignment and preserves the old evaluation and its context', function () {
    extract(assignmentHistoryScenario());
    $form = EvaluationForm::factory()->create();
    $criterion = $form->criteria()->create(['prompt' => 'Explains clearly', 'weight' => 1, 'position' => 1]);
    $period = EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'status' => 'open']);
    $this->actingAs($student)->post(route('evaluations.store', $period), ['assignment_id' => $assignment->id, 'ratings' => [$criterion->id => 4], 'comment' => 'Helpful lessons'])->assertSessionHasNoErrors();
    $original = Evaluation::firstOrFail()->getRawOriginal();

    $this->actingAs($admin)->put(route('assignments.update', $assignment), $payload)->assertSessionHasNoErrors()->assertRedirectToRoute('users.index');

    expect($assignment->fresh()->strand_id)->toBe($strand->id);
    expect($assignment->fresh()->section)->toBe('A');
    expect($assignment->fresh()->grade_level)->toBe(11);
    expect($assignment->fresh()->is_active)->toBeFalse();
    expect($assignment->fresh()->ended_at)->not->toBeNull();
    $this->assertDatabaseHas('teacher_assignments', [...$payload, 'ended_at' => null]);
    expect(Evaluation::firstOrFail()->getRawOriginal())->toBe($original);
    $this->assertDatabaseHas('evaluation_responses', ['evaluation_criterion_id' => $criterion->id, 'rating' => 4]);
    $this->actingAs($student)->get(route('evaluations.create', ['period' => $period->id, 'assignment' => $assignment->id]))->assertForbidden();
});

test('assignment history is preserved even before evaluations have been submitted', function () {
    extract(assignmentHistoryScenario());

    $this->actingAs($admin)->put(route('assignments.update', $assignment), $payload)->assertSessionHasNoErrors();

    expect($assignment->fresh()->strand_id)->toBe($strand->id);
    expect($assignment->fresh()->is_active)->toBeFalse();
    $this->assertDatabaseCount('teacher_assignments', 2);
});

test('user management includes teacher assignment history and evaluation counts', function () {
    extract(assignmentHistoryScenario());

    $this->actingAs($admin)->get(route('users.index', ['q' => $teacher->email]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('users.data', 1)->has('users.data.0.assignments', 1)
        ->where('users.data.0.assignments.0.strand.code', 'OLD')->where('users.data.0.assignments.0.section', 'A')
        ->where('users.data.0.assignments.0.evaluations_count', 0)->has('users.data.0.assignments.0.created_at')
        ->where('users.data.0.assignments.0.ended_at', null));
});

test('failed reassignment leaves the current assignment active', function () {
    extract(assignmentHistoryScenario());

    $this->actingAs($admin)->put(route('assignments.update', $assignment), [...$payload, 'strand_id' => 999999])->assertSessionHasErrors('strand_id');

    expect($assignment->fresh()->is_active)->toBeTrue();
    $this->assertDatabaseCount('teacher_assignments', 1);
});

test('assignment history cannot be edited or reactivated in place', function () {
    extract(assignmentHistoryScenario());
    $this->actingAs($admin)->patch(route('assignments.status', $assignment), ['is_active' => false])->assertSessionHasNoErrors();

    $this->patch(route('assignments.status', $assignment), ['is_active' => true])->assertSessionHasErrors('assignment');
    $this->put(route('assignments.update', $assignment), $payload)->assertSessionHasErrors('assignment');

    expect($assignment->fresh()->is_active)->toBeFalse();
    expect($assignment->fresh()->strand_id)->toBe($strand->id);
    $this->assertDatabaseCount('teacher_assignments', 1);
});

test('the same current teacher assignment cannot be added twice', function () {
    extract(assignmentHistoryScenario());
    $data = $assignment->only(['teacher_id', 'strand_id', 'school_year', 'section', 'grade_level', 'is_active']);

    $this->actingAs($admin)->post(route('assignments.store'), $data)->assertSessionHasErrors('assignment');

    $this->assertDatabaseCount('teacher_assignments', 1);
});

test('users without assignment permission receive no assignment history and cannot reassign teachers', function () {
    extract(assignmentHistoryScenario());
    $manager = User::factory()->create();
    $manager->givePermissionTo('users.manage');

    $this->actingAs($manager)->get(route('users.index', ['q' => $teacher->email]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('canManageAssignments', false)->missing('users.data.0.assignments'));
    $this->put(route('assignments.update', $assignment), $payload)->assertForbidden();

    expect($assignment->fresh()->is_active)->toBeTrue();
    $this->assertDatabaseCount('teacher_assignments', 1);
});
