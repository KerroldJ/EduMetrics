<?php

namespace App\Models;

use Database\Factories\StudentAssignmentHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'strand_id', 'strand_code', 'strand_name', 'school_year', 'grade_level', 'section', 'started_at', 'ended_at'])]
class StudentAssignmentHistory extends Model
{
    /** @use HasFactory<StudentAssignmentHistoryFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['grade_level' => 'integer', 'started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
