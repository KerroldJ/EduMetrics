<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    ChartNoAxesCombined,
    ChevronLeft,
    ChevronRight,
    Search,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { dashboard } from '@/routes';
import { index as assignments } from '@/routes/assignments';
import { index as forms } from '@/routes/forms';
import { index as periodsRoute } from '@/routes/periods';
import { index as reports } from '@/routes/reports';
import { index as strands } from '@/routes/strands';
import type {
    DashboardAnalytics,
    DashboardFilters,
    DashboardInterval,
    DashboardOverview,
    DashboardPeriod,
} from '@/types/dashboard';

const props = defineProps<{
    periods: DashboardPeriod[];
    filters: DashboardFilters;
    analytics: DashboardAnalytics | null;
    overview: DashboardOverview | null;
    activity: Record<string, number>;
}>();

const searchQuery = defineModel<string>('search', { default: '' });

const busy = ref(false);
const activePoint = ref<number | null>(null);
const selectedCalendarDate = ref<string | null>(null);
const pieMode = ref<'participation' | 'accounts'>(
    props.analytics && props.analytics.participation.total > 0
        ? 'participation'
        : 'accounts',
);

const intervals: { value: DashboardInterval; label: string }[] = [
    { value: 'daily', label: 'Daily' },
    { value: 'weekly', label: 'Weekly' },
    { value: 'monthly', label: 'Monthly' },
];

const selectedPeriod = computed(() =>
    props.periods.find((period) => period.id === props.filters.period_id),
);

// Fallback 7-day timeline when no evaluation period exists yet so the line graph always renders
const fallbackSeries = computed(() => {
    const today = new Date();
    return Array.from({ length: 7 }, (_, index) => {
        const d = new Date(today);
        d.setDate(today.getDate() - (6 - index));
        const iso = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        const label = d.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
        });
        return { date: iso, label, students: 0 };
    });
});

const series = computed(() =>
    props.analytics?.series.length
        ? props.analytics.series
        : fallbackSeries.value,
);

const participation = computed(
    () =>
        props.analytics?.participation ?? {
            submitted: 0,
            pending: props.overview?.studentCount ?? 0,
            total: props.overview?.studentCount ?? 0,
        },
);

const submissionCount = computed(
    () =>
        props.analytics?.submissionCount ?? props.activity.submissionCount ?? 0,
);

const teacherSubmissions = computed(
    () => props.analytics?.teacherSubmissions ?? [],
);

type XY = { x: number; y: number };

function smoothLinePath(pts: XY[], minY: number, maxY: number): string {
    if (pts.length === 0) return '';
    if (pts.length === 1)
        return `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
    if (pts.length === 2) {
        return `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)} L ${pts[1].x.toFixed(1)} ${pts[1].y.toFixed(1)}`;
    }

    const clamp = (val: number) => Math.max(minY, Math.min(maxY, val));
    let d = `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;

    for (let i = 0; i < pts.length - 1; i++) {
        const p0 = pts[Math.max(0, i - 1)];
        const p1 = pts[i];
        const p2 = pts[i + 1];
        const p3 = pts[Math.min(pts.length - 1, i + 2)];

        const cp1x = p1.x + (p2.x - p0.x) / 6;
        const cp1y = clamp(p1.y + (p2.y - p0.y) / 6);
        const cp2x = p2.x - (p3.x - p1.x) / 6;
        const cp2y = clamp(p2.y - (p3.y - p1.y) / 6);

        d += ` C ${cp1x.toFixed(1)} ${cp1y.toFixed(1)}, ${cp2x.toFixed(1)} ${cp2y.toFixed(1)}, ${p2.x.toFixed(1)} ${p2.y.toFixed(1)}`;
    }

    return d;
}

function smoothAreaPath(pts: XY[], minY: number, baselineY: number): string {
    if (pts.length === 0) return '';
    const line = smoothLinePath(pts, minY, baselineY);
    if (pts.length === 1) {
        return `${line} L ${pts[0].x.toFixed(1)} ${baselineY} Z`;
    }
    return `${line} L ${pts.at(-1)!.x.toFixed(1)} ${baselineY} L ${pts[0].x.toFixed(1)} ${baselineY} Z`;
}

// --- Main dual smooth spline line graph ---
const chartWidth = 520;
const chartTop = 22;
const chartBaseline = 158;
const chartLeft = 34;
const chartRight = 504;

const targetPacePerBucket = computed(() => {
    const total = participation.value.total;
    const count = Math.max(1, series.value.length);
    return total > 0 ? Math.max(1, Math.round(total / count)) : 0;
});

const splineCeiling = computed(() => {
    const maxStudents = Math.max(
        0,
        ...series.value.map((point) => point.students),
    );
    const maxVal = Math.max(maxStudents, targetPacePerBucket.value, 4);
    return Math.ceil(maxVal / 4) * 4;
});

const splinePoints = computed(() => {
    const list = series.value;
    if (list.length === 0) return [];
    const spanX = chartRight - chartLeft;
    const spanY = chartBaseline - chartTop;

    return list.map((point, index) => {
        const x =
            list.length === 1
                ? chartLeft + spanX / 2
                : chartLeft + (index * spanX) / (list.length - 1);
        const y =
            chartBaseline - (point.students / splineCeiling.value) * spanY;

        const prev = list[Math.max(0, index - 1)].students;
        const next = list[Math.min(list.length - 1, index + 1)].students;
        const rolling = (prev + point.students + next) / 3;
        const paceValue =
            rolling > 0
                ? (rolling + targetPacePerBucket.value) / 2
                : targetPacePerBucket.value * 0.65;
        const paceY =
            chartBaseline -
            (Math.min(splineCeiling.value, paceValue) / splineCeiling.value) *
                spanY;

        return {
            ...point,
            x,
            y,
            paceValue: Math.round(paceValue),
            paceY,
        };
    });
});

const primarySplineLine = computed(() =>
    smoothLinePath(
        splinePoints.value.map((p) => ({ x: p.x, y: p.y })),
        chartTop,
        chartBaseline,
    ),
);
const primarySplineArea = computed(() =>
    smoothAreaPath(
        splinePoints.value.map((p) => ({ x: p.x, y: p.y })),
        chartTop,
        chartBaseline,
    ),
);
const secondarySplineLine = computed(() =>
    smoothLinePath(
        splinePoints.value.map((p) => ({ x: p.x, y: p.paceY })),
        chartTop,
        chartBaseline,
    ),
);
const secondarySplineArea = computed(() =>
    smoothAreaPath(
        splinePoints.value.map((p) => ({ x: p.x, y: p.paceY })),
        chartTop,
        chartBaseline,
    ),
);

const splineTicks = computed(() =>
    Array.from({ length: 4 }, (_, index) => ({
        value: Math.round((splineCeiling.value * index) / 3),
        y: chartBaseline - (index * (chartBaseline - chartTop)) / 3,
    })),
);

const highlightedPoint = computed(() =>
    activePoint.value === null ? null : splinePoints.value[activePoint.value],
);

// --- Participation metrics & circular gauge ---
const participationRate = computed(() =>
    participation.value.total
        ? Math.round(
              (participation.value.submitted / participation.value.total) * 100,
          )
        : 0,
);

const gaugeRadius = 64;
const gaugeCircumference = 2 * Math.PI * gaugeRadius;
const gaugeFilled = computed(
    () => (participationRate.value / 100) * gaugeCircumference,
);

// --- Account mix ---
const accountMix = computed(() => {
    const students = props.overview?.studentCount ?? 0;
    const teachers = props.overview?.teacherCount ?? 0;
    const total = Math.max(
        props.overview?.accountCount ?? 0,
        students + teachers,
    );
    const admins = Math.max(0, total - students - teachers);
    const denom = Math.max(1, total);

    return {
        total,
        students,
        teachers,
        admins,
        studentPct: Math.round((students / denom) * 100),
        teacherPct: Math.round((teachers / denom) * 100),
        adminPct: Math.max(
            0,
            100 -
                Math.round((students / denom) * 100) -
                Math.round((teachers / denom) * 100),
        ),
    };
});

// --- True Filled Pie Graph (Participation or Accounts) ---
type PieSliceInput = {
    label: string;
    value: number;
    color: string;
};

const rawPieSlices = computed<PieSliceInput[]>(() => {
    if (pieMode.value === 'participation') {
        return [
            {
                label: 'Submitted',
                value: participation.value.submitted,
                color: '#5856d6',
            },
            {
                label: 'Pending',
                value: participation.value.pending,
                color: '#ee8b60',
            },
        ];
    }

    return [
        {
            label: 'Students',
            value: accountMix.value.students,
            color: '#5856d6',
        },
        {
            label: 'Teachers',
            value: accountMix.value.teachers,
            color: '#8f92f2',
        },
        {
            label: 'Staff',
            value: accountMix.value.admins,
            color: '#ee8b60',
        },
    ];
});

const pieTotal = computed(() =>
    rawPieSlices.value.reduce((sum, slice) => sum + slice.value, 0),
);

const pieGeometry = computed(() => {
    const total = pieTotal.value;
    const cx = 75;
    const cy = 75;
    const r = 60;

    if (total === 0) return [];

    let currentAngle = -Math.PI / 2;

    return rawPieSlices.value
        .filter((slice) => slice.value > 0)
        .map((slice) => {
            const fraction = slice.value / total;
            const pct = Math.round(fraction * 100);
            const startAngle = currentAngle;
            const endAngle = startAngle + fraction * Math.PI * 2;
            const midAngle = (startAngle + endAngle) / 2;
            currentAngle = endAngle;

            const isFullCircle = fraction >= 0.999;
            let path = '';
            if (!isFullCircle) {
                const x1 = cx + r * Math.cos(startAngle);
                const y1 = cy + r * Math.sin(startAngle);
                const x2 = cx + r * Math.cos(endAngle);
                const y2 = cy + r * Math.sin(endAngle);
                const largeArc = fraction > 0.5 ? 1 : 0;
                path = `M ${cx} ${cy} L ${x1.toFixed(2)} ${y1.toFixed(2)} A ${r} ${r} 0 ${largeArc} 1 ${x2.toFixed(2)} ${y2.toFixed(2)} Z`;
            }

            const labelRadius = isFullCircle ? 0 : r * 0.58;
            const lx = cx + labelRadius * Math.cos(midAngle);
            const ly = cy + labelRadius * Math.sin(midAngle);

            return {
                ...slice,
                pct,
                isFullCircle,
                path,
                lx,
                ly,
            };
        });
});

// --- Setup & readiness progress bars ---
const readinessBars = computed(() => {
    const accountTotal = Math.max(1, props.overview?.accountCount ?? 1);
    const verifiedPct = props.overview
        ? Math.round((props.overview.verifiedCount / accountTotal) * 100)
        : 0;

    const teacherTotal = Math.max(1, props.overview?.teacherCount ?? 1);
    const assignedPct = Math.min(
        100,
        Math.round(
            ((props.activity.assignmentCount ?? 0) / teacherTotal) * 100,
        ),
    );

    const setupParts = [
        (props.activity.strandCount ?? 0) > 0,
        (props.activity.formCount ?? 0) > 0,
        (props.activity.openPeriodCount ?? 0) > 0,
        (props.activity.assignmentCount ?? 0) > 0,
    ];
    const setupPct = Math.round(
        (setupParts.filter(Boolean).length / setupParts.length) * 100,
    );

    return [
        {
            label: 'Verified accounts',
            detail: `${props.overview?.verifiedCount ?? 0}/${props.overview?.accountCount ?? 0}`,
            pct: verifiedPct,
            color: 'bg-[#6366e8]',
        },
        {
            label: 'Teacher assignments',
            detail: `${props.activity.assignmentCount ?? 0} active`,
            pct: assignedPct,
            color: 'bg-[#ee8b60]',
        },
        {
            label: 'Portal readiness',
            detail: `${setupParts.filter(Boolean).length}/4 ready`,
            pct: setupPct,
            color: 'bg-[#4f54c8]',
        },
    ];
});

// --- Dual mini wave charts (Activity pulse) ---
function buildWavePoints(
    values: number[],
    width: number,
    top: number,
    bottom: number,
): XY[] {
    const safe =
        values.length >= 2 ? values : [0, ...(values.length ? values : [0]), 0];
    const maxVal = Math.max(1, ...safe);
    return safe.map((val, idx) => ({
        x: (idx * width) / (safe.length - 1),
        y: bottom - (val / maxVal) * (bottom - top),
    }));
}

const pulseSubmissionWave = computed(() => {
    const vals = series.value.slice(-8).map((p) => p.students);
    const pts = buildWavePoints(vals, 220, 10, 62);
    const ptsAlt = buildWavePoints(
        vals.map((v, i) => Math.max(0, v * 0.65 + (i % 2 === 0 ? 0.35 : 0.1))),
        220,
        18,
        62,
    );
    return {
        area: smoothAreaPath(pts, 8, 62),
        line: smoothLinePath(pts, 8, 62),
        areaAlt: smoothAreaPath(ptsAlt, 14, 62),
    };
});

const pulseTeacherWave = computed(() => {
    const vals = teacherSubmissions.value.slice(0, 8).map((t) => t.count);
    const pts = buildWavePoints(vals, 220, 10, 62);
    const ptsAlt = buildWavePoints(
        vals.map((v) => v * 0.58),
        220,
        18,
        62,
    );
    return {
        area: smoothAreaPath(pts, 8, 62),
        line: smoothLinePath(pts, 8, 62),
        areaAlt: smoothAreaPath(ptsAlt, 14, 62),
    };
});

// --- Top evaluated teachers (filtered by search) ---
const filteredTeachers = computed(() => {
    const list = teacherSubmissions.value;
    const q = searchQuery.value.trim().toLowerCase();
    const matched = q
        ? list.filter((t) => t.name.toLowerCase().includes(q))
        : list;
    return matched.slice(0, 4);
});

const largestTeacherCount = computed(() =>
    Math.max(1, ...teacherSubmissions.value.map((t) => t.count)),
);

function teacherBarSegments(count: number) {
    const totalPct = Math.max(
        12,
        Math.round((count / largestTeacherCount.value) * 100),
    );
    const seg1 = Math.round(totalPct * 0.48);
    const seg2 = Math.round(totalPct * 0.32);
    const seg3 = Math.max(4, totalPct - seg1 - seg2);
    return { seg1, seg2, seg3 };
}

// --- Recent cadence grouped coral bar chart ---
const cadenceBuckets = computed(() => {
    const recent = series.value.slice(-7);
    if (recent.length === 0) return [];
    const avg =
        recent.reduce((sum, item) => sum + item.students, 0) / recent.length;
    const maxVal = Math.max(1, avg, ...recent.map((r) => r.students));

    return recent.map((item) => ({
        date: item.date,
        label: item.label,
        shortLabel: item.label.length > 6 ? item.label.slice(0, 6) : item.label,
        students: item.students,
        primaryPct: Math.max(8, Math.round((item.students / maxVal) * 100)),
        benchmarkPct: Math.max(14, Math.round(((avg || 0.5) / maxVal) * 82)),
    }));
});

// --- Interactive Calendar Widget ---
function initialCalendarDate(): Date {
    if (selectedPeriod.value?.opens_at) {
        const parsed = new Date(selectedPeriod.value.opens_at);
        if (!Number.isNaN(parsed.getTime())) return parsed;
    }
    return new Date();
}

const calendarAnchor = ref<Date>(initialCalendarDate());

watch(
    () => selectedPeriod.value?.id,
    () => {
        calendarAnchor.value = initialCalendarDate();
        selectedCalendarDate.value = null;
    },
);

const calendarMonthLabel = computed(() =>
    calendarAnchor.value.toLocaleDateString('en-US', {
        month: 'long',
        year: 'numeric',
    }),
);

function shiftMonth(delta: number) {
    const current = calendarAnchor.value;
    calendarAnchor.value = new Date(
        current.getFullYear(),
        current.getMonth() + delta,
        1,
    );
}

const seriesByDate = computed(() => {
    const map = new Map<string, number>();
    for (const point of series.value) {
        if (point.students > 0) {
            map.set(point.date, point.students);
        }
    }
    return map;
});

const periodOpenDate = computed(
    () => selectedPeriod.value?.opens_at?.slice(0, 10) ?? null,
);
const periodCloseDate = computed(
    () => selectedPeriod.value?.closes_at?.slice(0, 10) ?? null,
);

const todayIso = new Date().toISOString().slice(0, 10);

const calendarCells = computed(() => {
    const year = calendarAnchor.value.getFullYear();
    const month = calendarAnchor.value.getMonth();
    const firstWeekday = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    const cells: {
        key: string;
        day: number | null;
        iso: string | null;
        submissions: number;
        isBoundary: boolean;
        boundaryLabel: string | null;
        isToday: boolean;
    }[] = [];

    for (let i = 0; i < firstWeekday; i++) {
        cells.push({
            key: `empty-${i}`,
            day: null,
            iso: null,
            submissions: 0,
            isBoundary: false,
            boundaryLabel: null,
            isToday: false,
        });
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const isOpen = iso === periodOpenDate.value;
        const isClose = iso === periodCloseDate.value;
        cells.push({
            key: iso,
            day,
            iso,
            submissions: seriesByDate.value.get(iso) ?? 0,
            isBoundary: isOpen || isClose,
            boundaryLabel: isOpen
                ? 'Period opens'
                : isClose
                  ? 'Period closes'
                  : null,
            isToday: iso === todayIso,
        });
    }

    return cells;
});

const selectedCalendarSummary = computed(() => {
    if (!selectedCalendarDate.value) return null;
    const cell = calendarCells.value.find(
        (c) => c.iso === selectedCalendarDate.value,
    );
    if (!cell || !cell.iso) return null;
    const parts: string[] = [];
    if (cell.boundaryLabel) parts.push(cell.boundaryLabel);
    if (cell.submissions > 0) {
        parts.push(
            `${cell.submissions} ${cell.submissions === 1 ? 'student' : 'students'} submitted`,
        );
    }
    return {
        date: cell.iso,
        text: parts.length ? parts.join(' · ') : 'No scheduled milestones',
    };
});

watch(series, () => {
    activePoint.value = null;
});

watch(
    () => props.analytics,
    (next) => {
        if (next && next.participation.total > 0) {
            pieMode.value = 'participation';
        }
    },
);

function filter(periodId: number | null, interval: DashboardInterval) {
    if (busy.value || periodId === null) return;
    router.get(
        dashboard.url(),
        { period_id: periodId, interval },
        {
            only: ['analytics', 'filters', 'evaluationPeriods'],
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                busy.value = true;
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}

function changePeriod(event: Event) {
    filter(
        Number((event.target as HTMLSelectElement).value),
        props.filters.interval,
    );
}

function changeInterval(event: Event) {
    filter(
        props.filters.period_id,
        (event.target as HTMLSelectElement).value as DashboardInterval,
    );
}
</script>

<template>
    <div
        class="rounded-[28px] border border-indigo-100/80 bg-[#f2f4fc]/95 p-4 shadow-[0_20px_55px_-28px_rgba(79,70,229,0.22)] sm:p-6 dark:border-slate-800/90 dark:bg-slate-900/55 dark:shadow-none"
        :aria-busy="busy"
    >
        <div class="flex min-w-0 flex-col gap-5">
            <!-- Compact notice when no evaluation period exists yet -->
            <div
                v-if="!analytics"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-indigo-200/70 bg-white/90 px-4 py-3 text-sm shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div
                    class="flex items-center gap-2.5 text-slate-600 dark:text-slate-300"
                >
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-[#eef0fd] text-[#5457c9] dark:bg-indigo-950 dark:text-indigo-300"
                    >
                        <ChartNoAxesCombined
                            class="size-4"
                            aria-hidden="true"
                        />
                    </span>
                    <span class="text-xs sm:text-sm">
                        No evaluation periods yet — create one to start plotting
                        live student submission trends.
                    </span>
                </div>
                <Link
                    :href="periodsRoute()"
                    class="inline-flex h-8 shrink-0 items-center justify-center rounded-full bg-[#5457c9] px-4 text-xs font-medium text-white transition-colors hover:bg-[#4649b8]"
                >
                    Create period
                </Link>
            </div>

            <!-- UPPER BENTO SECTION -->
            <div class="grid min-w-0 grid-cols-1 gap-5 lg:grid-cols-12">
                <!-- LEFT 6 COLS: [KPI + Calendar] on top, [Line Graph] below -->
                <div class="flex min-w-0 flex-col gap-5 lg:col-span-6">
                    <div class="grid min-w-0 grid-cols-1 gap-5 sm:grid-cols-2">
                        <!-- Card 1: KPI Stack -->
                        <section
                            class="flex flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                            aria-label="Key evaluation metrics"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <h2
                                    class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                                >
                                    Evaluations
                                </h2>
                                <label for="dashboard-interval" class="sr-only">
                                    Chart interval
                                </label>
                                <select
                                    id="dashboard-interval"
                                    :value="filters.interval"
                                    :disabled="busy || !analytics"
                                    class="rounded-full border border-indigo-100 bg-[#f6f7fe] px-3 py-1 text-xs font-medium text-[#5457c9] transition-colors outline-none hover:border-indigo-200 focus-visible:ring-2 focus-visible:ring-[#5856d6]/30 disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-indigo-300"
                                    @change="changeInterval"
                                >
                                    <option
                                        v-for="item in intervals"
                                        :key="item.value"
                                        :value="item.value"
                                    >
                                        {{ item.label }}
                                    </option>
                                </select>
                            </div>

                            <div class="mt-4">
                                <div class="flex items-center gap-2">
                                    <ArrowUp
                                        class="size-5 text-[#5856d6] dark:text-indigo-400"
                                        aria-hidden="true"
                                    />
                                    <span
                                        class="text-3xl font-semibold tracking-tight text-slate-800 tabular-nums dark:text-white"
                                    >
                                        {{ submissionCount.toLocaleString() }}
                                    </span>
                                </div>
                                <p
                                    class="mt-1.5 text-xs leading-5 text-slate-400"
                                >
                                    Submitted evaluations across
                                    {{
                                        participation.submitted.toLocaleString()
                                    }}
                                    participating students.
                                </p>
                            </div>

                            <div
                                class="my-4 h-px bg-indigo-50 dark:bg-slate-800"
                            />

                            <div>
                                <div class="flex items-center gap-2">
                                    <ArrowDown
                                        class="size-5 text-[#ee8b60] dark:text-orange-400"
                                        aria-hidden="true"
                                    />
                                    <span
                                        class="text-3xl font-semibold tracking-tight text-slate-800 tabular-nums dark:text-white"
                                    >
                                        {{
                                            participation.pending.toLocaleString()
                                        }}
                                    </span>
                                </div>
                                <p
                                    class="mt-1.5 text-xs leading-5 text-slate-400"
                                >
                                    Enrolled students who have not submitted
                                    yet.
                                </p>
                            </div>
                        </section>

                        <!-- Card 2: Interactive Calendar -->
                        <section
                            class="flex flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                            aria-label="Evaluation schedule calendar"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <button
                                    type="button"
                                    class="flex size-7 items-center justify-center rounded-full text-slate-400 transition-colors hover:bg-indigo-50 hover:text-[#5856d6] dark:hover:bg-slate-800"
                                    aria-label="Previous month"
                                    @click="shiftMonth(-1)"
                                >
                                    <ChevronLeft
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </button>
                                <h2
                                    class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                                >
                                    {{ calendarMonthLabel }}
                                </h2>
                                <button
                                    type="button"
                                    class="flex size-7 items-center justify-center rounded-full text-slate-400 transition-colors hover:bg-indigo-50 hover:text-[#5856d6] dark:hover:bg-slate-800"
                                    aria-label="Next month"
                                    @click="shiftMonth(1)"
                                >
                                    <ChevronRight
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </button>
                            </div>

                            <div
                                class="mt-3 grid grid-cols-7 gap-y-1 text-center text-[10px] font-medium tracking-wide text-slate-400 lowercase"
                            >
                                <span>sun</span>
                                <span>mon</span>
                                <span>tue</span>
                                <span>wed</span>
                                <span>thu</span>
                                <span>fri</span>
                                <span>sat</span>
                            </div>

                            <div
                                class="mt-2 grid grid-cols-7 gap-y-1 text-center text-xs"
                            >
                                <template
                                    v-for="cell in calendarCells"
                                    :key="cell.key"
                                >
                                    <span v-if="!cell.day" class="h-7" />
                                    <button
                                        v-else
                                        type="button"
                                        class="mx-auto flex size-7 items-center justify-center rounded-full text-xs transition-colors"
                                        :class="
                                            cell.isBoundary
                                                ? 'bg-[#ee8b60]/12 font-semibold text-[#d36738] ring-1 ring-[#ee8b60] dark:bg-orange-500/15 dark:text-orange-300'
                                                : cell.submissions > 0
                                                  ? 'bg-[#5856d6]/10 font-semibold text-[#4846c2] ring-1 ring-[#5856d6] dark:bg-indigo-500/20 dark:text-indigo-300'
                                                  : cell.isToday
                                                    ? 'bg-slate-100 font-semibold text-slate-900 dark:bg-slate-800 dark:text-white'
                                                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                                        "
                                        @click="
                                            selectedCalendarDate =
                                                selectedCalendarDate ===
                                                cell.iso
                                                    ? null
                                                    : cell.iso
                                        "
                                    >
                                        {{ cell.day }}
                                    </button>
                                </template>
                            </div>

                            <p
                                class="mt-3 truncate text-center text-[11px] text-slate-400"
                            >
                                <template v-if="selectedCalendarSummary">
                                    {{ selectedCalendarSummary.date }} ·
                                    {{ selectedCalendarSummary.text }}
                                </template>
                                <template v-else>
                                    <span
                                        class="mr-1.5 inline-block size-2 rounded-full bg-[#5856d6]"
                                    />Activity
                                    <span
                                        class="mr-1.5 ml-3 inline-block size-2 rounded-full bg-[#ee8b60]"
                                    />Period dates
                                </template>
                            </p>
                        </section>
                    </div>

                    <!-- Card 3: Dual Smooth Spline LINE GRAPH -->
                    <section
                        class="flex flex-1 flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] sm:p-6 dark:bg-slate-900 dark:ring-slate-800"
                        aria-labelledby="submission-trend-title"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-3"
                        >
                            <div>
                                <h2
                                    id="submission-trend-title"
                                    class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                                >
                                    Student submission trend
                                </h2>
                                <p
                                    class="mt-0.5 text-xs text-slate-400"
                                    aria-live="polite"
                                >
                                    {{
                                        highlightedPoint
                                            ? `${highlightedPoint.label}: ${highlightedPoint.students} students submitted`
                                            : selectedPeriod
                                              ? `${selectedPeriod.name} · ${filters.interval} line graph`
                                              : '7-day baseline · waiting for evaluation period'
                                    }}
                                </p>
                            </div>

                            <div v-if="periods.length" class="min-w-0">
                                <label for="dashboard-period" class="sr-only">
                                    Evaluation period
                                </label>
                                <select
                                    id="dashboard-period"
                                    :value="filters.period_id"
                                    :disabled="busy"
                                    class="max-w-52 truncate rounded-full border border-indigo-100 bg-[#f6f7fe] px-3.5 py-1.5 text-xs font-medium text-[#5457c9] transition-colors outline-none hover:border-indigo-200 focus-visible:ring-2 focus-visible:ring-[#5856d6]/30 dark:border-slate-700 dark:bg-slate-800 dark:text-indigo-300"
                                    @change="changePeriod"
                                >
                                    <option
                                        v-for="period in periods"
                                        :key="period.id"
                                        :value="period.id"
                                    >
                                        {{ period.name }} ·
                                        {{ period.school_year }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 overflow-x-auto">
                            <svg
                                :viewBox="`0 0 ${chartWidth} 186`"
                                class="w-full min-w-[380px]"
                                role="img"
                                aria-labelledby="trend-chart-title trend-chart-description"
                            >
                                <title id="trend-chart-title">
                                    Student submission line graph
                                </title>
                                <desc id="trend-chart-description">
                                    {{ filters.interval }} unique student
                                    submissions for
                                    {{
                                        selectedPeriod?.name ??
                                        'the current school year'
                                    }}. Total participating students:
                                    {{ participation.submitted }}.
                                </desc>
                                <defs>
                                    <linearGradient
                                        id="bento-indigo-area"
                                        x1="0"
                                        x2="0"
                                        y1="0"
                                        y2="1"
                                    >
                                        <stop
                                            offset="0%"
                                            stop-color="#5856d6"
                                            stop-opacity="0.22"
                                        />
                                        <stop
                                            offset="100%"
                                            stop-color="#5856d6"
                                            stop-opacity="0.01"
                                        />
                                    </linearGradient>
                                    <linearGradient
                                        id="bento-coral-area"
                                        x1="0"
                                        x2="0"
                                        y1="0"
                                        y2="1"
                                    >
                                        <stop
                                            offset="0%"
                                            stop-color="#ee8b60"
                                            stop-opacity="0.18"
                                        />
                                        <stop
                                            offset="100%"
                                            stop-color="#ee8b60"
                                            stop-opacity="0.01"
                                        />
                                    </linearGradient>
                                </defs>

                                <g
                                    v-for="tick in splineTicks"
                                    :key="tick.value"
                                >
                                    <line
                                        :x1="chartLeft"
                                        :x2="chartRight"
                                        :y1="tick.y"
                                        :y2="tick.y"
                                        class="stroke-indigo-100/80 dark:stroke-slate-800"
                                        stroke-width="1"
                                    />
                                    <text
                                        :x="chartLeft - 8"
                                        :y="tick.y + 3"
                                        text-anchor="end"
                                        class="fill-slate-400 text-[10px]"
                                    >
                                        {{ tick.value }}
                                    </text>
                                </g>

                                <path
                                    v-if="secondarySplineArea"
                                    :d="secondarySplineArea"
                                    fill="url(#bento-coral-area)"
                                />
                                <path
                                    v-if="secondarySplineLine"
                                    :d="secondarySplineLine"
                                    fill="none"
                                    stroke="#ee8b60"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                />

                                <path
                                    v-if="primarySplineArea"
                                    :d="primarySplineArea"
                                    fill="url(#bento-indigo-area)"
                                />
                                <path
                                    v-if="primarySplineLine"
                                    :d="primarySplineLine"
                                    fill="none"
                                    stroke="#5856d6"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                />

                                <g
                                    v-for="(point, index) in splinePoints"
                                    :key="point.date"
                                >
                                    <circle
                                        :cx="point.x"
                                        :cy="point.y"
                                        :r="activePoint === index ? 5.5 : 3.5"
                                        tabindex="0"
                                        role="img"
                                        :aria-label="`${point.label}: ${point.students} students`"
                                        class="cursor-pointer fill-white stroke-[#5856d6] stroke-2 outline-none dark:fill-slate-900 dark:stroke-indigo-400"
                                        @mouseenter="activePoint = index"
                                        @mouseleave="activePoint = null"
                                        @focus="activePoint = index"
                                        @blur="activePoint = null"
                                    >
                                        <title>
                                            {{ point.label }}:
                                            {{ point.students }} students
                                        </title>
                                    </circle>
                                    <text
                                        v-if="
                                            splinePoints.length <= 7 ||
                                            index === 0 ||
                                            index === splinePoints.length - 1 ||
                                            index %
                                                Math.ceil(
                                                    splinePoints.length / 5,
                                                ) ===
                                                0
                                        "
                                        :x="point.x"
                                        y="178"
                                        text-anchor="middle"
                                        class="fill-slate-400 text-[10px]"
                                    >
                                        {{ point.label }}
                                    </text>
                                </g>
                            </svg>
                        </div>

                        <div
                            class="mt-2 flex flex-wrap items-center justify-center gap-6 text-xs text-slate-500 dark:text-slate-400"
                        >
                            <span class="flex items-center gap-2">
                                <span
                                    class="h-0.5 w-6 rounded-full bg-[#5856d6]"
                                />
                                Unique students
                            </span>
                            <span class="flex items-center gap-2">
                                <span
                                    class="h-0.5 w-6 rounded-full bg-[#ee8b60]"
                                />
                                Target pace
                            </span>
                        </div>
                    </section>
                </div>

                <!-- MIDDLE-RIGHT 3 COLS: [Readiness Bars] + [Participation Ring Gauge] -->
                <div class="flex min-w-0 flex-col gap-5 lg:col-span-3">
                    <!-- Card 4: Horizontal Progress Bars -->
                    <section
                        class="rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                        aria-label="Portal readiness"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                            >
                                Portal readiness
                            </h2>
                            <div class="flex items-center gap-2 text-[11px]">
                                <Link
                                    :href="strands()"
                                    class="font-medium text-[#5856d6] hover:underline dark:text-indigo-400"
                                >
                                    Strands
                                </Link>
                                <span class="text-slate-300 dark:text-slate-700"
                                    >·</span
                                >
                                <Link
                                    :href="assignments()"
                                    class="font-medium text-[#5856d6] hover:underline dark:text-indigo-400"
                                >
                                    Assign
                                </Link>
                            </div>
                        </div>

                        <ul class="mt-4 flex flex-col gap-3.5">
                            <li
                                v-for="bar in readinessBars"
                                :key="bar.label"
                                class="space-y-1.5"
                            >
                                <div
                                    class="h-2.5 w-full overflow-hidden rounded-full bg-[#e9ecfa] dark:bg-slate-800"
                                >
                                    <div
                                        :class="[
                                            'h-full rounded-full transition-all duration-500',
                                            bar.color,
                                        ]"
                                        :style="{
                                            width: `${Math.max(8, bar.pct)}%`,
                                        }"
                                    />
                                </div>
                                <div
                                    class="flex items-center justify-between text-[11px] text-slate-400"
                                >
                                    <span>{{ bar.label }}</span>
                                    <span
                                        class="font-medium text-slate-600 tabular-nums dark:text-slate-300"
                                    >
                                        {{ bar.detail }}
                                    </span>
                                </div>
                            </li>
                        </ul>
                    </section>

                    <!-- Card 5: Circular Participation Gauge -->
                    <section
                        class="flex flex-1 flex-col items-center justify-between rounded-3xl bg-white p-6 text-center shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                        aria-labelledby="participation-title"
                    >
                        <div class="w-full text-left">
                            <h2
                                id="participation-title"
                                class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                            >
                                Participation rate
                            </h2>
                            <p class="mt-0.5 text-xs text-slate-400">
                                Students completing evaluations
                            </p>
                        </div>

                        <div class="my-4 flex items-center justify-center">
                            <svg
                                viewBox="0 0 160 160"
                                class="size-40"
                                role="img"
                                :aria-label="`${participationRate}% participation: ${participation.submitted} of ${participation.total} students submitted`"
                            >
                                <defs>
                                    <linearGradient
                                        id="gauge-indigo-grad"
                                        x1="0%"
                                        y1="0%"
                                        x2="100%"
                                        y2="100%"
                                    >
                                        <stop
                                            offset="0%"
                                            stop-color="#4e51c6"
                                        />
                                        <stop
                                            offset="100%"
                                            stop-color="#9b9df3"
                                        />
                                    </linearGradient>
                                </defs>
                                <circle
                                    cx="80"
                                    cy="80"
                                    :r="gaugeRadius"
                                    fill="none"
                                    stroke-width="11"
                                    class="stroke-[#eceefa] dark:stroke-slate-800"
                                />
                                <circle
                                    cx="80"
                                    cy="80"
                                    :r="gaugeRadius"
                                    fill="none"
                                    stroke="url(#gauge-indigo-grad)"
                                    stroke-width="11"
                                    stroke-linecap="round"
                                    :stroke-dasharray="`${gaugeFilled} ${gaugeCircumference}`"
                                    transform="rotate(-90 80 80)"
                                />
                                <text
                                    x="80"
                                    y="88"
                                    text-anchor="middle"
                                    class="fill-slate-800 text-[32px] font-semibold tabular-nums dark:fill-white"
                                >
                                    {{ participationRate }}%
                                </text>
                            </svg>
                        </div>

                        <div class="w-full">
                            <p class="text-xs leading-5 text-slate-400">
                                {{ participation.submitted }} of
                                {{ participation.total }} enrolled students have
                                submitted.
                            </p>
                            <Link
                                :href="analytics ? reports() : forms()"
                                class="mt-4 inline-flex h-10 w-full items-center justify-center rounded-full bg-gradient-to-r from-[#5053c9] to-[#696ce4] px-5 text-xs font-medium text-white shadow-sm shadow-indigo-500/25 transition-all hover:from-[#4346b8] hover:to-[#5b5ed6] hover:shadow-md"
                            >
                                {{
                                    analytics
                                        ? 'Review reports'
                                        : 'Set up templates'
                                }}
                            </Link>
                        </div>
                    </section>
                </div>

                <!-- FAR-RIGHT 3 COLS: [Search Pill] + [Dual Activity Waves] + [Account Mix Bar] -->
                <div class="flex min-w-0 flex-col gap-5 lg:col-span-3">
                    <!-- Card 6: Pill Search Input -->
                    <div
                        class="relative flex items-center rounded-full bg-white p-1.5 shadow-[0_10px_28px_-14px_rgba(79,70,229,0.16)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                    >
                        <label for="dashboard-quick-search" class="sr-only">
                            Search teachers or school accounts
                        </label>
                        <input
                            id="dashboard-quick-search"
                            v-model="searchQuery"
                            type="search"
                            placeholder="Search teachers or accounts..."
                            class="w-full bg-transparent pr-2 pl-4 text-xs text-slate-700 outline-none placeholder:text-slate-400 dark:text-slate-200"
                        />
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#5457c9] text-white shadow-xs"
                            aria-hidden="true"
                        >
                            <Search class="size-3.5" />
                        </span>
                    </div>

                    <!-- Card 7: Dual Stacked Area Wave Charts -->
                    <section
                        class="flex flex-1 flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                        aria-label="Activity pulse"
                    >
                        <div>
                            <h2
                                class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                            >
                                Activity pulse
                            </h2>
                            <p class="mt-0.5 text-xs text-slate-400">
                                Submissions &amp; teacher distribution
                            </p>
                        </div>

                        <div class="mt-4 space-y-4">
                            <div>
                                <div
                                    class="mb-1 flex items-center justify-between text-[10px] text-slate-400"
                                >
                                    <span>Submission rhythm</span>
                                    <span class="tabular-nums">
                                        {{ series.length }} buckets
                                    </span>
                                </div>
                                <svg
                                    viewBox="0 0 220 66"
                                    class="h-16 w-full"
                                    aria-hidden="true"
                                >
                                    <defs>
                                        <linearGradient
                                            id="pulse-indigo"
                                            x1="0"
                                            x2="0"
                                            y1="0"
                                            y2="1"
                                        >
                                            <stop
                                                offset="0%"
                                                stop-color="#6265e0"
                                                stop-opacity="0.55"
                                            />
                                            <stop
                                                offset="100%"
                                                stop-color="#6265e0"
                                                stop-opacity="0.06"
                                            />
                                        </linearGradient>
                                    </defs>
                                    <path
                                        :d="pulseSubmissionWave.areaAlt"
                                        fill="#a5a7f6"
                                        fill-opacity="0.35"
                                    />
                                    <path
                                        :d="pulseSubmissionWave.area"
                                        fill="url(#pulse-indigo)"
                                    />
                                    <path
                                        :d="pulseSubmissionWave.line"
                                        fill="none"
                                        stroke="#5856d6"
                                        stroke-width="1.5"
                                    />
                                </svg>
                            </div>

                            <div>
                                <div
                                    class="mb-1 flex items-center justify-between text-[10px] text-slate-400"
                                >
                                    <span>Teacher volume</span>
                                    <span class="tabular-nums">
                                        {{ teacherSubmissions.length }}
                                        teachers
                                    </span>
                                </div>
                                <svg
                                    viewBox="0 0 220 66"
                                    class="h-16 w-full"
                                    aria-hidden="true"
                                >
                                    <defs>
                                        <linearGradient
                                            id="pulse-coral"
                                            x1="0"
                                            x2="0"
                                            y1="0"
                                            y2="1"
                                        >
                                            <stop
                                                offset="0%"
                                                stop-color="#ee8b60"
                                                stop-opacity="0.58"
                                            />
                                            <stop
                                                offset="100%"
                                                stop-color="#ee8b60"
                                                stop-opacity="0.08"
                                            />
                                        </linearGradient>
                                    </defs>
                                    <path
                                        :d="pulseTeacherWave.areaAlt"
                                        fill="#f8c6ad"
                                        fill-opacity="0.45"
                                    />
                                    <path
                                        :d="pulseTeacherWave.area"
                                        fill="url(#pulse-coral)"
                                    />
                                    <path
                                        :d="pulseTeacherWave.line"
                                        fill="none"
                                        stroke="#ee8b60"
                                        stroke-width="1.5"
                                    />
                                </svg>
                            </div>
                        </div>
                    </section>

                    <!-- Card 8: Account Mix Segmented Bar -->
                    <section
                        class="rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                        aria-label="Account mix"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2
                                class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                            >
                                Account mix
                            </h2>
                            <span class="text-xs text-slate-400 tabular-nums">
                                {{ accountMix.total }} total
                            </span>
                        </div>

                        <div
                            class="mt-3.5 flex h-3 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                        >
                            <div
                                class="h-full bg-[#5457c9] transition-all duration-500"
                                :style="{ width: `${accountMix.studentPct}%` }"
                            />
                            <div
                                class="h-full bg-[#a7aaf4] transition-all duration-500"
                                :style="{ width: `${accountMix.teacherPct}%` }"
                            />
                            <div
                                class="h-full bg-[#ee8b60] transition-all duration-500"
                                :style="{ width: `${accountMix.adminPct}%` }"
                            />
                        </div>

                        <div
                            class="mt-3.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400"
                        >
                            <span class="flex items-center gap-1.5">
                                <span class="size-2 rounded-xs bg-[#5457c9]" />
                                Students ({{ accountMix.students }})
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="size-2 rounded-xs bg-[#a7aaf4]" />
                                Teachers ({{ accountMix.teachers }})
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="size-2 rounded-xs bg-[#ee8b60]" />
                                Staff ({{ accountMix.admins }})
                            </span>
                        </div>
                    </section>
                </div>
            </div>

            <!-- BOTTOM BENTO ROW: [Horizontal Stacked Bars 5] + [Coral Bar Chart 4] + [Pie Graph 3] -->
            <div class="grid min-w-0 grid-cols-1 gap-5 lg:grid-cols-12">
                <!-- Card 9: Horizontal Multi-Tone Stacked Bars (Top Evaluated Teachers) -->
                <section
                    class="flex flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] sm:p-6 lg:col-span-5 dark:bg-slate-900 dark:ring-slate-800"
                    aria-labelledby="teacher-chart-title"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2
                            id="teacher-chart-title"
                            class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                        >
                            Evaluations by teacher
                        </h2>
                        <span class="text-xs text-slate-400 tabular-nums">
                            {{ submissionCount }} total
                        </span>
                    </div>

                    <ol v-if="filteredTeachers.length" class="mt-5 space-y-4">
                        <li
                            v-for="teacher in filteredTeachers"
                            :key="teacher.id"
                            class="grid grid-cols-[minmax(88px,112px)_1fr_auto] items-center gap-3"
                        >
                            <span
                                class="truncate text-xs font-medium text-slate-600 dark:text-slate-300"
                                :title="teacher.name"
                            >
                                {{ teacher.name }}
                            </span>
                            <div
                                class="flex h-3.5 w-full items-center overflow-hidden rounded-full bg-[#f1f3fc] dark:bg-slate-800"
                                role="img"
                                :aria-label="`${teacher.name}: ${teacher.count} evaluations`"
                            >
                                <div
                                    class="h-full bg-[#4e51c6]"
                                    :style="{
                                        width: `${teacherBarSegments(teacher.count).seg1}%`,
                                    }"
                                />
                                <div
                                    class="h-full bg-[#7779e8]"
                                    :style="{
                                        width: `${teacherBarSegments(teacher.count).seg2}%`,
                                    }"
                                />
                                <div
                                    class="h-full rounded-r-full bg-[#b4b6f8]"
                                    :style="{
                                        width: `${teacherBarSegments(teacher.count).seg3}%`,
                                    }"
                                />
                            </div>
                            <span
                                class="text-xs font-semibold text-slate-700 tabular-nums dark:text-slate-200"
                            >
                                {{ teacher.count }}
                            </span>
                        </li>
                    </ol>
                    <div
                        v-else
                        class="flex min-h-36 flex-col items-center justify-center gap-2 text-center text-xs text-slate-400"
                    >
                        <ChartNoAxesCombined
                            class="size-7 text-indigo-200 dark:text-slate-700"
                            aria-hidden="true"
                        />
                        <p>
                            {{
                                searchQuery.trim()
                                    ? 'No teachers match your search.'
                                    : 'Teacher totals will appear after students submit.'
                            }}
                        </p>
                    </div>

                    <div
                        class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-indigo-50 pt-3.5 text-[11px] text-slate-400 dark:border-slate-800"
                    >
                        <div class="flex items-center gap-3">
                            <span class="flex items-center gap-1.5">
                                <span class="size-2 rounded-xs bg-[#4e51c6]" />
                                Core
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="size-2 rounded-xs bg-[#7779e8]" />
                                Peer
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="size-2 rounded-xs bg-[#b4b6f8]" />
                                Recent
                            </span>
                        </div>
                        <span v-if="teacherSubmissions.length > 4">
                            Top 4 of {{ teacherSubmissions.length }}
                        </span>
                    </div>
                </section>

                <!-- Card 10: Coral Grouped Vertical Bar Chart -->
                <section
                    class="flex flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] sm:p-6 lg:col-span-4 dark:bg-slate-900 dark:ring-slate-800"
                    aria-label="Recent submission cadence"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2
                            class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                        >
                            Submission cadence
                        </h2>
                        <span class="text-xs text-slate-400">
                            Last {{ cadenceBuckets.length }}
                            {{ filters.interval }}
                        </span>
                    </div>

                    <div
                        v-if="cadenceBuckets.length"
                        class="mt-5 flex h-40 items-end justify-between gap-2 pt-3"
                    >
                        <div
                            v-for="bucket in cadenceBuckets"
                            :key="bucket.date"
                            class="flex h-full flex-1 flex-col items-center justify-end gap-2"
                        >
                            <div
                                class="flex h-full w-full items-end justify-center gap-1"
                                :title="`${bucket.label}: ${bucket.students} students`"
                            >
                                <div
                                    class="w-2.5 rounded-t-md bg-[#ee8b60] transition-all duration-300"
                                    :style="{
                                        height: `${bucket.primaryPct}%`,
                                    }"
                                />
                                <div
                                    class="w-2.5 rounded-t-md bg-[#f8c8b0] transition-all duration-300 dark:bg-orange-400/35"
                                    :style="{
                                        height: `${bucket.benchmarkPct}%`,
                                    }"
                                />
                            </div>
                            <span class="truncate text-[10px] text-slate-400">
                                {{ bucket.shortLabel }}
                            </span>
                        </div>
                    </div>
                    <div
                        v-else
                        class="flex h-40 items-center justify-center text-xs text-slate-400"
                    >
                        No bucket activity yet.
                    </div>
                </section>

                <!-- Card 11: Filled PIE GRAPH (with Participation / Accounts toggle) -->
                <section
                    class="flex flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] sm:p-6 lg:col-span-3 dark:bg-slate-900 dark:ring-slate-800"
                    aria-label="Distribution pie graph"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2
                            class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                        >
                            {{
                                pieMode === 'participation'
                                    ? 'Participation pie'
                                    : 'Accounts pie'
                            }}
                        </h2>
                        <div
                            class="flex items-center rounded-full bg-[#f4f5fe] p-0.5 text-[10px] font-medium dark:bg-slate-800"
                            role="group"
                            aria-label="Pie chart dataset"
                        >
                            <button
                                type="button"
                                class="rounded-full px-2 py-0.5 transition-colors"
                                :class="
                                    pieMode === 'participation'
                                        ? 'bg-[#5457c9] text-white'
                                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'
                                "
                                @click="pieMode = 'participation'"
                            >
                                Status
                            </button>
                            <button
                                type="button"
                                class="rounded-full px-2 py-0.5 transition-colors"
                                :class="
                                    pieMode === 'accounts'
                                        ? 'bg-[#5457c9] text-white'
                                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'
                                "
                                @click="pieMode = 'accounts'"
                            >
                                Users
                            </button>
                        </div>
                    </div>

                    <div class="my-3 flex items-center justify-center">
                        <svg
                            viewBox="0 0 150 150"
                            class="size-36 drop-shadow-[0_6px_14px_rgba(88,86,214,0.16)]"
                            role="img"
                            :aria-label="`${pieMode === 'participation' ? 'Participation' : 'Accounts'} pie graph`"
                        >
                            <circle
                                v-if="pieGeometry.length === 0"
                                cx="75"
                                cy="75"
                                r="60"
                                class="fill-slate-100 dark:fill-slate-800"
                            />
                            <template v-else>
                                <g
                                    v-for="slice in pieGeometry"
                                    :key="slice.label"
                                >
                                    <circle
                                        v-if="slice.isFullCircle"
                                        cx="75"
                                        cy="75"
                                        r="60"
                                        :fill="slice.color"
                                    >
                                        <title>
                                            {{ slice.label }}:
                                            {{ slice.value }} ({{ slice.pct }}%)
                                        </title>
                                    </circle>
                                    <path
                                        v-else
                                        :d="slice.path"
                                        :fill="slice.color"
                                        class="stroke-white stroke-2 transition-opacity hover:opacity-90 dark:stroke-slate-900"
                                    >
                                        <title>
                                            {{ slice.label }}:
                                            {{ slice.value }} ({{ slice.pct }}%)
                                        </title>
                                    </path>
                                    <text
                                        v-if="slice.pct >= 12"
                                        :x="slice.lx"
                                        :y="slice.ly + 4"
                                        text-anchor="middle"
                                        class="pointer-events-none fill-white text-[11px] font-semibold tabular-nums"
                                    >
                                        {{ slice.pct }}%
                                    </text>
                                </g>
                            </template>
                        </svg>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-[11px] text-slate-500 dark:text-slate-400"
                    >
                        <span
                            v-for="slice in rawPieSlices"
                            :key="slice.label"
                            class="flex items-center gap-1.5"
                        >
                            <span
                                class="size-2 rounded-full"
                                :style="{ backgroundColor: slice.color }"
                            />
                            {{ slice.label }} ({{ slice.value }})
                        </span>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>
