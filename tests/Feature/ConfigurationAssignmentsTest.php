<?php

use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Strand;
use App\Models\TeacherAssignment;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('legacy assignment links redirect to user management and preserve pagination', function () {
    $this->seed(DemoAccountSeeder::class);
    $admin = User::where('email', 'admin@edumetric.test')->firstOrFail();

    $this->actingAs($admin)->get(route('assignments.index', ['page' => 2]))
        ->assertRedirectToRoute('users.index', ['page' => 2]);
});

test('configuration has no assignments tab and user management includes teacher history', function () {
    $this->seed(DemoAccountSeeder::class);
    $admin = User::where('email', 'admin@edumetric.test')->firstOrFail();
    $teacher = User::where('email', 'teacher@edumetric.test')->firstOrFail();
    $strand = Strand::factory()->create(['code' => 'STEM']);
    Section::factory()->create(['name' => 'Newton']);
    SchoolYear::factory()->create(['name' => '2026-2027']);
    TeacherAssignment::factory()->count(21)->create(['teacher_id' => $teacher->id, 'strand_id' => $strand->id]);

    $this->actingAs($admin)->get(route('strands.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('availableTabs', ['school-years', 'strands', 'sections'])->missing('assignments')->missing('assignmentOptions'));
    $this->get(route('strands.index', ['tab' => 'assignments']))->assertRedirectToRoute('users.index');
    $this->get(route('users.index', ['q' => $teacher->email]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Users')->has('users.data', 1)->has('users.data.0.assignments', 21)
        ->where('users.data.0.assignments.0.strand.code', 'STEM')
        ->where('sections.0.name', 'Newton')->where('schoolYears.0.name', '2026-2027'));
});

test('assignment managers access teacher assignment controls without account management privileges', function () {
    $this->seed(DemoAccountSeeder::class);
    $manager = User::factory()->create();
    $manager->givePermissionTo('assignments.manage');
    Strand::factory()->create();

    $this->actingAs($manager)->get(route('strands.index'))->assertRedirectToRoute('users.index');
    $this->get(route('users.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('canManageUsers', false)->where('canManageAssignments', true)
        ->has('users.data', 1)->where('users.data.0.role', 'Teacher')->has('users.data.0.assignments'));
    $this->post(route('users.store'), [])->assertForbidden();
    $this->post(route('strands.store'), ['code' => 'STEM', 'name' => 'Science', 'is_active' => true])->assertForbidden();
});

test('strand managers cannot access assignment records or options', function () {
    $this->seed(DemoAccountSeeder::class);
    $manager = User::factory()->create();
    $manager->givePermissionTo('strands.manage');
    SchoolYear::factory()->create(['name' => '2026-2027']);
    $assignment = TeacherAssignment::factory()->create();

    $this->actingAs($manager)->get(route('strands.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeTab', 'school-years')->where('availableTabs', ['school-years', 'strands', 'sections'])
            ->has('strands')->has('sections')->has('schoolYears')
            ->missing('assignments')->missing('assignmentOptions'));
    $this->get(route('strands.index', ['tab' => 'assignments']))->assertForbidden();
    $this->get(route('assignments.index'))->assertForbidden();
    $this->patch(route('assignments.status', $assignment), ['is_active' => false])->assertForbidden();
    expect($assignment->fresh()->is_active)->toBeTrue();
});

test('assignment changes return to user management and keep replaced records', function () {
    $this->seed(DemoAccountSeeder::class);
    $manager = User::factory()->create();
    $manager->givePermissionTo('assignments.manage');
    $teacher = User::where('email', 'teacher@edumetric.test')->firstOrFail();
    $strand = Strand::factory()->create();
    SchoolYear::factory()->create(['name' => '2026-2027']);
    $data = ['teacher_id' => $teacher->id, 'strand_id' => $strand->id, 'school_year' => '2026-2027', 'grade_level' => null, 'section' => null, 'is_active' => true];

    $this->actingAs($manager)->post(route('assignments.store'), $data)
        ->assertSessionHasNoErrors()->assertRedirectToRoute('users.index');
    $assignment = TeacherAssignment::where('teacher_id', $teacher->id)->firstOrFail();
    expect($assignment->grade_level)->toBeNull()->and($assignment->section)->toBeNull();

    $this->put(route('assignments.update', $assignment), [...$data, 'grade_level' => 11])
        ->assertSessionHasNoErrors()->assertRedirectToRoute('users.index');
    expect($assignment->fresh()->grade_level)->toBeNull();
    expect($assignment->fresh()->is_active)->toBeFalse();
    $assignment = TeacherAssignment::where('teacher_id', $teacher->id)->where('is_active', true)->firstOrFail();
    expect($assignment->grade_level)->toBe(11);

    $this->patch(route('assignments.status', $assignment), ['is_active' => false])
        ->assertSessionHasNoErrors()->assertRedirectToRoute('users.index');
    expect($assignment->fresh()->is_active)->toBeFalse();
});
