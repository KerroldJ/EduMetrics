<?php

use App\Models\Evaluation;
use App\Models\EvaluationForm;
use App\Models\EvaluationPeriod;
use App\Models\SchoolYear;
use App\Models\TeacherAssignment;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function dashboardAnalyticsScenario(): array
{
    test()->travelTo(now()->setDate(2026, 11, 23)->setTime(12, 0));
    test()->seed(DemoAccountSeeder::class);
    SchoolYear::factory()->create(['name' => '2026-2027']);
    $admin = User::where('email', 'admin@edumetric.test')->firstOrFail();
    $student = User::where('email', 'student@edumetric.test')->firstOrFail();
    $student->forceFill(['school_year' => '2026-2027'])->save();
    $secondStudent = User::factory()->create();
    $secondStudent->assignRole('Student');
    $secondStudent->forceFill(['school_year' => '2026-2027'])->save();
    $pendingStudent = User::factory()->create();
    $pendingStudent->assignRole('Student');
    $pendingStudent->forceFill(['school_year' => '2026-2027'])->save();
    $form = EvaluationForm::factory()->create();
    $period = EvaluationPeriod::factory()->create(['name' => 'Current semester', 'evaluation_form_id' => $form->id, 'status' => 'open', 'opens_at' => '2026-11-18 00:00:00', 'closes_at' => '2026-11-30 00:00:00']);
    $teachers = User::factory()->count(3)->sequence(['name' => 'Teacher A'], ['name' => 'Teacher B'], ['name' => 'Teacher C'])->create();
    foreach ($teachers as $teacher) {
        $teacher->assignRole('Teacher');
    }
    foreach ([[$student, $teachers[0], '2026-11-18 15:30:00'], [$student, $teachers[1], '2026-11-18 16:30:00'], [$secondStudent, $teachers[0], '2026-11-19 01:00:00'], [$student, $teachers[2], '2026-11-19 02:00:00']] as [$participant, $teacher, $submittedAt]) {
        $assignment = TeacherAssignment::factory()->create(['teacher_id' => $teacher->id]);
        Evaluation::factory()->create(['student_id' => $participant->id, 'teacher_id' => $teacher->id, 'teacher_assignment_id' => $assignment->id, 'evaluation_period_id' => $period->id, 'evaluation_form_id' => $form->id, 'submitted_at' => $submittedAt]);
    }

    return compact('admin', 'student', 'period', 'form');
}

test('admin charts default to the currently open period and count unique students in Philippine time', function () {
    extract(dashboardAnalyticsScenario());
    EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'status' => 'draft', 'opens_at' => '2026-12-01', 'closes_at' => '2026-12-31']);

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.period_id', $period->id)->where('filters.interval', 'daily')
        ->where('analytics.submissionCount', 4)->where('analytics.participation.submitted', 2)
        ->where('analytics.participation.pending', 1)->where('analytics.participation.total', 3)
        ->where('analytics.series.0.date', '2026-11-18')->where('analytics.series.0.students', 1)
        ->where('analytics.series.1.date', '2026-11-19')->where('analytics.series.1.students', 2)
        ->where('analytics.series.2.students', 0)->has('analytics.series', 6)
        ->where('analytics.teacherSubmissions.0.name', 'Teacher A')->where('analytics.teacherSubmissions.0.count', 2)
        ->missing('analytics.students')->missing('analytics.comments'));
});

test('weekly and monthly chart buckets count students once in each bucket', function (string $interval, string $date) {
    extract(dashboardAnalyticsScenario());

    $this->actingAs($admin)->get(route('dashboard', ['interval' => $interval]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.interval', $interval)->where('analytics.series.0.date', $date)
        ->where('analytics.series.0.students', 2));
})->with(['weekly' => ['weekly', '2026-11-16'], 'monthly' => ['monthly', '2026-11-01']]);

test('selecting a period filters every chart to that period', function () {
    extract(dashboardAnalyticsScenario());
    $otherPeriod = EvaluationPeriod::factory()->create(['evaluation_form_id' => $form->id, 'status' => 'closed', 'opens_at' => '2026-10-01', 'closes_at' => '2026-10-31']);

    $this->actingAs($admin)->get(route('dashboard', ['period_id' => $otherPeriod->id, 'interval' => 'monthly']))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('filters.period_id', $otherPeriod->id)->where('analytics.submissionCount', 0)
        ->where('analytics.participation.submitted', 0)->where('analytics.participation.pending', 3)
        ->where('analytics.series.0.students', 0)->has('analytics.teacherSubmissions', 0));
});

test('the latest scheduled period is selected when no period is currently open', function () {
    extract(dashboardAnalyticsScenario());
    $period->update(['status' => 'closed']);

    $this->actingAs($admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('filters.period_id', $period->id));
});

test('the admin dashboard has an empty state when no periods exist', function () {
    $this->seed(DemoAccountSeeder::class);
    $admin = User::where('email', 'admin@edumetric.test')->firstOrFail();

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('analytics', null)->where('filters.period_id', null)->has('evaluationPeriods', 0));
});

test('invalid dashboard filters are rejected', function (array $filters, string $field) {
    $this->seed(DemoAccountSeeder::class);
    $admin = User::where('email', 'admin@edumetric.test')->firstOrFail();

    $this->actingAs($admin)->get(route('dashboard', $filters))->assertSessionHasErrors($field);
})->with(['unknown period' => [['period_id' => 999999], 'period_id'], 'invalid interval' => [['interval' => 'yearly'], 'interval']]);

test('teachers cannot access administrative analytics through dashboard filters', function () {
    extract(dashboardAnalyticsScenario());
    $teacher = User::where('email', 'teacher@edumetric.test')->firstOrFail();

    $this->actingAs($teacher)->get(route('dashboard', ['period_id' => $period->id]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('audience', 'teacher')->where('analytics', null)->has('evaluationPeriods', 0));
});
