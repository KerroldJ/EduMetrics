<?php

namespace Database\Factories;

use App\Models\StudentAssignmentHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StudentAssignmentHistory> */
class StudentAssignmentHistoryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['student_id' => User::factory(), 'strand_id' => null, 'strand_code' => 'STEM', 'strand_name' => 'Science, Technology, Engineering and Mathematics', 'school_year' => '2026-2027', 'grade_level' => 11, 'section' => 'A', 'started_at' => now()->subMonth(), 'ended_at' => now()];
    }
}
