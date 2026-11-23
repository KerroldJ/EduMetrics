<?php

namespace App\Actions;

use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class BuildDashboardAnalytics
{
    /** @return array<string, mixed> */
    public function handle(EvaluationPeriod $period, string $interval): array
    {
        $students = [];
        $buckets = [];
        $teacherCounts = [];
        $submissionCount = 0;
        foreach (Evaluation::where('evaluation_period_id', $period->id)->select(['student_id', 'teacher_id', 'submitted_at'])->cursor() as $evaluation) {
            $date = CarbonImmutable::parse($evaluation->submitted_at)->setTimezone('Asia/Manila');
            $key = $this->bucketStart($date, $interval)->toDateString();
            $buckets[$key][$evaluation->student_id] = true;
            $students[$evaluation->student_id] = true;
            $teacherCounts[$evaluation->teacher_id] = ($teacherCounts[$evaluation->teacher_id] ?? 0) + 1;
            $submissionCount++;
        }

        $start = CarbonImmutable::parse($period->opens_at)->setTimezone('Asia/Manila');
        $end = CarbonImmutable::parse($period->closes_at)->setTimezone('Asia/Manila')->min(CarbonImmutable::now('Asia/Manila'))->max($start);
        $series = [];
        for ($date = $this->bucketStart($start, $interval); $date->lte($end); $date = match ($interval) {
            'weekly' => $date->addWeek(), 'monthly' => $date->addMonth(), default => $date->addDay(),
        }) {
            $series[] = ['date' => $date->toDateString(), 'label' => $date->format($interval === 'monthly' ? 'M Y' : 'M j'), 'students' => count($buckets[$date->toDateString()] ?? [])];
        }

        $totalStudents = User::where(function (Builder $query) use ($period): void {
            $query->where('school_year', $period->school_year)->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', 'Student')->where('guard_name', 'web'));
        })->orWhereIn('id', array_keys($students))->count();
        $teachers = User::whereIn('id', array_keys($teacherCounts))->get(['id', 'name'])
            ->map(fn (User $teacher): array => ['id' => $teacher->id, 'name' => $teacher->name, 'count' => $teacherCounts[$teacher->id]])
            ->sortBy([['count', 'desc'], ['name', 'asc']])->values()->all();

        return [
            'series' => $series,
            'submissionCount' => $submissionCount,
            'participation' => ['submitted' => count($students), 'pending' => $totalStudents - count($students), 'total' => $totalStudents],
            'teacherSubmissions' => $teachers,
        ];
    }

    private function bucketStart(CarbonImmutable $date, string $interval): CarbonImmutable
    {
        return match ($interval) {
            'weekly' => $date->startOfWeek(CarbonImmutable::MONDAY),
            'monthly' => $date->startOfMonth(),
            default => $date->startOfDay(),
        };
    }
}
