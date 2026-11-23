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
