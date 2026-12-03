<?php

namespace App\Http\Controllers;

use App\Actions\BuildDashboardAnalytics;
use App\Models\Evaluation;
use App\Models\EvaluationForm;
use App\Models\EvaluationPeriod;
use App\Models\Strand;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, BuildDashboardAnalytics $buildAnalytics): Response|RedirectResponse
    {
        $user = $request->user();
        $audience = match (true) {
            $user->can('users.manage') => 'admin',
            $user->can('results.view-own') => 'teacher',
            $user->can('evaluations.submit') => 'student',
            default => 'member',
        };

        if ($audience === 'student') {
            return to_route('evaluations.index');
        }

        $activity = [];
        $evaluationPeriods = collect();
        $selectedPeriod = null;
        $interval = 'daily';
        $analytics = null;
        $teacherDashboard = null;
        if ($audience === 'admin') {
            $request->validate(['period_id' => ['nullable', 'integer', Rule::exists('evaluation_periods', 'id')], 'interval' => ['nullable', Rule::in(['daily', 'weekly', 'monthly'])]]);
            $interval = $request->input('interval') ?: 'daily';
            $evaluationPeriods = EvaluationPeriod::orderByDesc('opens_at')->orderByDesc('id')->get(['id', 'name', 'school_year', 'status', 'opens_at', 'closes_at']);
            $selectedPeriod = $request->filled('period_id')
                ? $evaluationPeriods->firstWhere('id', $request->integer('period_id'))
                : ($evaluationPeriods->first(fn (EvaluationPeriod $period): bool => $period->isOpen()) ?? $evaluationPeriods->first());
            $analytics = $selectedPeriod ? $buildAnalytics->handle($selectedPeriod, $interval) : null;
            $activity = [
                'strandCount' => Strand::where('is_active', true)->count(),
                'assignmentCount' => TeacherAssignment::where('is_active', true)->count(),
                'formCount' => EvaluationForm::where('is_active', true)->whereHas('criteria')->count(),
                'openPeriodCount' => EvaluationPeriod::where('status', 'open')->where('opens_at', '<=', now())->where('closes_at', '>', now())->count(),
                'submissionCount' => Evaluation::count(),
            ];
        } elseif ($audience === 'teacher') {
            $summaries = Evaluation::summaries(teacherId: $user->id, releasedOnly: true);
            $activity = ['releasedCount' => count($summaries)];
            $assignments = TeacherAssignment::where('teacher_id', $user->id)
                ->where('is_active', true)
                ->whereHas('strand', fn (Builder $query): Builder => $query->where('is_active', true))
                ->with('strand:id,code,name')
                ->orderByDesc('school_year')
                ->orderBy('section')
                ->get(['id', 'strand_id', 'school_year', 'grade_level', 'section'])
                ->map(fn (TeacherAssignment $assignment): array => [
                    'id' => (int) $assignment->id,
                    'strandCode' => $assignment->strand->code,
                    'strandName' => $assignment->strand->name,
                    'schoolYear' => $assignment->school_year,
                    'gradeLevel' => $assignment->grade_level,
                    'section' => $assignment->section,
                ])
                ->values()
                ->all();
            $openPeriods = EvaluationPeriod::where('status', 'open')
                ->where('opens_at', '<=', now())
                ->where('closes_at', '>', now())
                ->orderBy('closes_at')
                ->get(['id', 'name', 'school_year', 'opens_at', 'closes_at'])
                ->map(fn (EvaluationPeriod $period): array => [
                    'id' => (int) $period->id,
                    'name' => $period->name,
                    'schoolYear' => $period->school_year,
                    'opensAt' => $period->opens_at->toDateString(),
                    'closesAt' => $period->closes_at->toDateString(),
                ])
                ->values()
                ->all();
            $teacherDashboard = [
                'summaries' => array_map(fn (array $summary): array => [
                    'periodId' => $summary['period_id'],
                    'period' => $summary['period'],
                    'schoolYear' => $summary['school_year'],
                    'count' => $summary['count'],
                    'score' => $summary['score'],
                    'scaleMax' => $summary['scale_max'],
                    'templateName' => $summary['template_name'],
                    'criteria' => $summary['criteria'],
                    'commentCount' => count($summary['comments']),
                ], $summaries),
                'assignments' => $assignments,
                'openPeriods' => $openPeriods,
            ];
        }

        return Inertia::render('Dashboard', [
            'audience' => $audience,
            'evaluationPeriods' => $evaluationPeriods,
            'filters' => ['period_id' => $selectedPeriod?->id, 'interval' => $interval],
            'analytics' => $analytics,
            'teacherDashboard' => $teacherDashboard,
            'activity' => $activity,
            'roleLabel' => $user->getRoleNames()->first() ?? 'Access pending',
            'overview' => $audience === 'admin' ? [
                'teacherCount' => User::query()->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'Teacher')->where('guard_name', 'web'))->count(),
                'studentCount' => User::query()->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'Student')->where('guard_name', 'web'))->count(),
                'accountCount' => User::query()->count(),
                'verifiedCount' => User::query()->whereNotNull('email_verified_at')->count(),
                'recentAccounts' => User::query()
                    ->select(['id', 'name', 'email', 'email_verified_at'])
                    ->with('roles:id,name')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get()
                    ->map(fn (User $account): array => [
                        'id' => $account->id,
                        'name' => $account->name,
                        'email' => $account->email,
                        'verified' => $account->hasVerifiedEmail(),
                        'roles' => $account->getRoleNames()->values()->all(),
                    ]),
            ] : null,
        ]);
    }
}
