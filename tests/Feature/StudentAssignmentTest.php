<?php

use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Strand;
use App\Models\StudentAssignmentHistory;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function studentAssignmentScenario(): array
{
    test()->seed(DemoAccountSeeder::class);
    SchoolYear::factory()->create(['name' => '2026-2027']);
    Section::factory()->create(['name' => 'A']);
    Section::factory()->create(['name' => 'B']);
    $strand = Strand::factory()->create(['code' => 'OLD']);
    $nextStrand = Strand::factory()->create(['code' => 'NEW']);
    $admin = User::where('email', 'admin@edumetric.test')->firstOrFail();
    $student = User::where('email', 'student@edumetric.test')->firstOrFail();
    $student->forceFill(['strand_id' => $strand->id, 'school_year' => '2026-2027', 'grade_level' => 11, 'section' => 'A'])->save();
    $data = ['strand_id' => $nextStrand->id, 'school_year' => '2026-2027', 'grade_level' => 12, 'section' => 'B'];

    return compact('admin', 'student', 'strand', 'data');
}

test('students are assigned through their dedicated enrollment action without changing account details', function () {
    extract(studentAssignmentScenario());
    $password = $student->password;

    $this->actingAs($admin)->patch(route('users.enrollment.update', $student), [...$data, 'name' => 'Unwanted change', 'role' => 'Admin', 'is_active' => false])
        ->assertSessionHasNoErrors()->assertRedirectToRoute('users.index');

    $this->assertDatabaseHas('users', ['id' => $student->id, ...$data, 'name' => $student->name, 'is_active' => true]);
    expect($student->fresh()->password)->toBe($password);
    expect($student->fresh()->hasRole('Student'))->toBeTrue();
});

test('editing student account details preserves enrollment when assignment fields are absent', function () {
    extract(studentAssignmentScenario());

    $this->actingAs($admin)->put(route('users.update', $student), ['name' => 'Updated student', 'email' => $student->email, 'role' => 'Student', 'is_active' => true])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['id' => $student->id, 'name' => 'Updated student', 'strand_id' => $strand->id, 'school_year' => '2026-2027', 'grade_level' => 11, 'section' => 'A']);
});

test('invalid student placements preserve their original enrollment', function (string $field, mixed $value) {
    extract(studentAssignmentScenario());

    $this->actingAs($admin)->patch(route('users.enrollment.update', $student), [...$data, $field => $value])->assertSessionHasErrors($field);

    $this->assertDatabaseHas('users', ['id' => $student->id, 'strand_id' => $strand->id, 'grade_level' => 11, 'section' => 'A']);
    $this->assertDatabaseCount('student_assignment_histories', 0);
})->with(['strand' => ['strand_id', 999999], 'school year' => ['school_year', '2090-2091'], 'grade' => ['grade_level', 10], 'section' => ['section', 'Unknown']]);

test('student assignments require account management permission', function () {
    extract(studentAssignmentScenario());
    $manager = User::factory()->create();
    $manager->givePermissionTo('assignments.manage');

    $this->actingAs($manager)->patch(route('users.enrollment.update', $student), $data)->assertForbidden();
    $this->assertDatabaseHas('users', ['id' => $student->id, 'strand_id' => $strand->id, 'section' => 'A']);
});

test('the student enrollment action cannot change a teachers placement', function () {
    extract(studentAssignmentScenario());
    $teacher = User::where('email', 'teacher@edumetric.test')->firstOrFail();

    $this->actingAs($admin)->patch(route('users.enrollment.update', $teacher), $data)->assertForbidden();

    expect($teacher->fresh()->strand_id)->toBeNull();
});

test('moving a student archives their old placement and starts the new one', function () {
    $this->travelTo(now()->setTime(12, 0));
    extract(studentAssignmentScenario());

    $this->actingAs($admin)->patch(route('users.enrollment.update', $student), [...$data, 'action' => 'move'])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['id' => $student->id, ...$data]);
    $this->get(route('users.index', ['q' => $student->email]))->assertInertia(fn (Assert $page) => $page
        ->has('users.data.0.student_assignment_history', 1)
        ->where('users.data.0.student_assignment_history.0.strand_code', 'OLD')
        ->where('users.data.0.student_assignment_history.0.grade_level', 11)
        ->where('users.data.0.student_assignment_history.0.section', 'A')
        ->where('users.data.0.student_assignment_history.0.school_year', '2026-2027')
        ->where('users.data.0.student_assignment_history.0.ended_at', now()->toJSON())
        ->where('users.data.0.enrollment_started_at', now()->toJSON()));
});

test('correcting student placement does not add a move to history', function () {
    extract(studentAssignmentScenario());

    $this->actingAs($admin)->patch(route('users.enrollment.update', $student), [...$data, 'action' => 'correct'])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['id' => $student->id, ...$data]);
    $this->get(route('users.index', ['q' => $student->email]))->assertInertia(fn (Assert $page) => $page
        ->has('users.data.0.student_assignment_history', 0));
});

test('saving an unchanged placement does not create duplicate history', function () {
    extract(studentAssignmentScenario());

    $this->actingAs($admin)->patch(route('users.enrollment.update', $student), [...$student->only(['strand_id', 'school_year', 'grade_level', 'section']), 'action' => 'move'])->assertSessionHasNoErrors();

    $this->get(route('users.index', ['q' => $student->email]))->assertInertia(fn (Assert $page) => $page->has('users.data.0.student_assignment_history', 0));
});

test('unknown assignment actions are rejected without changing enrollment', function () {
    extract(studentAssignmentScenario());

    $this->actingAs($admin)->patch(route('users.enrollment.update', $student), [...$data, 'action' => 'unknown'])->assertSessionHasErrors('action');

    $this->assertDatabaseHas('users', ['id' => $student->id, 'strand_id' => $strand->id, 'section' => 'A']);
});

test('correcting the current assignment preserves earlier history and its start date', function () {
    extract(studentAssignmentScenario());
    $student->forceFill(['enrollment_started_at' => now()->subWeek()->startOfDay()])->save();
    $startedAt = $student->getRawOriginal('enrollment_started_at');
    $history = StudentAssignmentHistory::factory()->create(['student_id' => $student->id]);
    $originalHistory = $history->fresh()->getRawOriginal();

    $this->actingAs($admin)->patch(route('users.enrollment.update', $student), [...$data, 'action' => 'correct'])->assertSessionHasNoErrors();

    expect($history->fresh()->getRawOriginal())->toBe($originalHistory);
    expect($student->fresh()->getRawOriginal('enrollment_started_at'))->toBe($startedAt);
    $this->assertDatabaseCount('student_assignment_histories', 1);
});

test('each move preserves a separate placement snapshot with the original strand name', function () {
    $this->travelTo(now()->setTime(12, 0));
    extract(studentAssignmentScenario());
    $originalPlacement = $student->only(['strand_id', 'school_year', 'grade_level', 'section']);
    $this->actingAs($admin)->patch(route('users.enrollment.update', $student), [...$data, 'action' => 'move'])->assertSessionHasNoErrors();
    $firstHistory = StudentAssignmentHistory::firstOrFail();
    $strand->update(['code' => 'RENAMED']);
    $this->travel(1)->days();

    $this->patch(route('users.enrollment.update', $student), [...$originalPlacement, 'action' => 'move'])->assertSessionHasNoErrors();

    expect($firstHistory->fresh()->strand_code)->toBe('OLD');
    $this->assertDatabaseCount('student_assignment_histories', 2);
    $this->assertDatabaseHas('student_assignment_histories', ['student_id' => $student->id, 'strand_code' => 'NEW', 'section' => 'B', 'grade_level' => 12]);
});
