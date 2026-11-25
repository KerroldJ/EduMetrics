export type TeacherAssignmentRecord = {
    id: number;
    teacher_id: number;
    strand_id: number;
    school_year: string;
    grade_level: number | null;
    section: string | null;
    is_active: boolean;
    created_at: string;
    ended_at: string | null;
    evaluations_count: number;
    strand: { id: number; name: string; code: string };
};

export type StudentAssignmentHistoryRecord = {
    id: number;
    student_id: number;
    strand_id: number | null;
    strand_code: string | null;
    strand_name: string | null;
    school_year: string | null;
    grade_level: number | null;
    section: string | null;
    started_at: string | null;
    ended_at: string;
};
