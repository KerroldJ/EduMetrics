export type DashboardInterval = 'daily' | 'weekly' | 'monthly';

export type DashboardPeriod = {
    id: number;
    name: string;
    school_year: string;
    status: string;
    opens_at: string;
    closes_at: string;
};

export type DashboardFilters = {
    period_id: number | null;
    interval: DashboardInterval;
};

export type DashboardAnalytics = {
    series: { date: string; label: string; students: number }[];
    submissionCount: number;
    participation: { submitted: number; pending: number; total: number };
    teacherSubmissions: { id: number; name: string; count: number }[];
};

export type DashboardOverview = {
    teacherCount: number;
    studentCount: number;
    accountCount: number;
    verifiedCount: number;
    recentAccounts: {
        id: number;
        name: string;
        email: string;
        verified: boolean;
        roles: string[];
    }[];
};

export type TeacherDashboardSummary = {
    periodId: number;
    period: string;
    schoolYear: string;
    count: number;
    score: number;
    scaleMax: number;
    templateName: string;
    criteria: { prompt: string; average: number }[];
    commentCount: number;
};

export type TeacherDashboardAssignment = {
    id: number;
    strandCode: string;
    strandName: string;
    schoolYear: string;
    gradeLevel: number | null;
    section: string | null;
};

export type TeacherDashboardOpenPeriod = {
    id: number;
    name: string;
    schoolYear: string;
    opensAt: string;
    closesAt: string;
};

export type TeacherDashboardData = {
    summaries: TeacherDashboardSummary[];
    assignments: TeacherDashboardAssignment[];
    openPeriods: TeacherDashboardOpenPeriod[];
};
