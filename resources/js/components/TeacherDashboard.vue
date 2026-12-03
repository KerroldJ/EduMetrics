<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowUp,
    BookOpen,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    FileCheck2,
    LockKeyhole,
    MessageSquareText,
    Sparkles,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { edit } from '@/routes/profile';
import { index as results } from '@/routes/results';
import type { TeacherDashboardData } from '@/types/dashboard';

const props = defineProps<{
    userName: string;
    roleLabel: string;
    data: TeacherDashboardData;
}>();

const activePoint = ref<number | null>(null);
const selectedCalendarDate = ref<string | null>(null);
const pieMode = ref<'results' | 'classes'>(
    props.data.summaries.length > 0 ? 'results' : 'classes',
);

const summariesAsc = computed(() => [...props.data.summaries].reverse());

const totalResponses = computed(() =>
    props.data.summaries.reduce((sum, item) => sum + item.count, 0),
);

const totalComments = computed(() =>
    props.data.summaries.reduce((sum, item) => sum + item.commentCount, 0),
);

const latestSummary = computed(() => props.data.summaries[0] ?? null);

const overallScorePercent = computed(() => {
    if (!props.data.summaries.length) return 0;
    const avgRatio =
        props.data.summaries.reduce(
            (sum, item) => sum + item.score / Math.max(1, item.scaleMax),
            0,
        ) / props.data.summaries.length;
    return Math.round(avgRatio * 100);
});

const overallAverageDisplay = computed(() => {
    if (!props.data.summaries.length) return '—';
    const avg =
        props.data.summaries.reduce((sum, item) => sum + item.score, 0) /
        props.data.summaries.length;
    return avg.toFixed(2);
});

const primaryScaleMax = computed(() => latestSummary.value?.scaleMax ?? 5);

// --- Smooth Line Graph (Score % across released periods) ---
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

const chartWidth = 520;
const chartTop = 22;
const chartBaseline = 158;
const chartLeft = 36;
const chartRight = 504;

const trendSeries = computed(() => {
    if (summariesAsc.value.length > 0) {
        return summariesAsc.value.map((item) => ({
            key: String(item.periodId),
            label:
                item.period.length > 14
                    ? `${item.period.slice(0, 12)}…`
                    : item.period,
            fullLabel: `${item.period} (${item.schoolYear})`,
            score: item.score,
            scaleMax: item.scaleMax,
            pct: Math.round((item.score / Math.max(1, item.scaleMax)) * 100),
            count: item.count,
        }));
    }

    return [
        {
            key: 'q1',
            label: 'Term 1',
            fullLabel: 'Term 1 (awaiting release)',
            score: 0,
            scaleMax: 5,
            pct: 0,
            count: 0,
        },
        {
            key: 'q2',
            label: 'Term 2',
            fullLabel: 'Term 2 (awaiting release)',
            score: 0,
            scaleMax: 5,
            pct: 0,
            count: 0,
        },
        {
            key: 'q3',
            label: 'Term 3',
            fullLabel: 'Term 3 (awaiting release)',
            score: 0,
            scaleMax: 5,
            pct: 0,
            count: 0,
        },
        {
            key: 'q4',
            label: 'Term 4',
            fullLabel: 'Term 4 (awaiting release)',
            score: 0,
            scaleMax: 5,
            pct: 0,
            count: 0,
        },
    ];
});

const trendPoints = computed(() => {
    const list = trendSeries.value;
    const spanX = chartRight - chartLeft;
    const spanY = chartBaseline - chartTop;
    const targetPct = 80;

    return list.map((item, index) => {
        const x =
            list.length === 1
                ? chartLeft + spanX / 2
                : chartLeft + (index * spanX) / (list.length - 1);
        const y = chartBaseline - (item.pct / 100) * spanY;
        const targetY = chartBaseline - (targetPct / 100) * spanY;
        return { ...item, x, y, targetY };
    });
});

const scoreLine = computed(() =>
    smoothLinePath(
        trendPoints.value.map((p) => ({ x: p.x, y: p.y })),
        chartTop,
        chartBaseline,
    ),
);
const scoreArea = computed(() =>
    smoothAreaPath(
        trendPoints.value.map((p) => ({ x: p.x, y: p.y })),
        chartTop,
        chartBaseline,
    ),
);
const benchmarkLine = computed(() =>
    smoothLinePath(
        trendPoints.value.map((p) => ({ x: p.x, y: p.targetY })),
        chartTop,
        chartBaseline,
    ),
);

const trendTicks = [0, 25, 50, 75, 100].map((val) => ({
    value: `${val}%`,
    y: chartBaseline - (val / 100) * (chartBaseline - chartTop),
}));

const highlightedPoint = computed(() =>
    activePoint.value === null ? null : trendPoints.value[activePoint.value],
);

// --- Circular Score Ring Gauge ---
const gaugeRadius = 60;
const gaugeCircumference = 2 * Math.PI * gaugeRadius;
const gaugeFilled = computed(
    () => (overallScorePercent.value / 100) * gaugeCircumference,
);

// --- Criteria Highlights or Release Readiness Progress Bars ---
const highlightBars = computed(() => {
    if (latestSummary.value && latestSummary.value.criteria.length > 0) {
        const scale = Math.max(1, latestSummary.value.scaleMax);
        const palette = ['bg-[#5856d6]', 'bg-[#ee8b60]', 'bg-[#7d80ee]'];
        return latestSummary.value.criteria.slice(0, 3).map((item, idx) => ({
            label: item.prompt,
            detail: `${item.average.toFixed(2)} / ${scale}`,
            pct: Math.round((item.average / scale) * 100),
            color: palette[idx % palette.length],
        }));
    }

    return [
        {
            label: 'Classes assigned',
            detail: `${props.data.assignments.length} active`,
            pct: props.data.assignments.length > 0 ? 100 : 12,
            color: 'bg-[#5856d6]',
        },
        {
            label: 'Active evaluation periods',
            detail: `${props.data.openPeriods.length} open`,
            pct: props.data.openPeriods.length > 0 ? 100 : 12,
            color: 'bg-[#ee8b60]',
        },
        {
            label: 'Released scorecards',
            detail: `${props.data.summaries.length} ready`,
            pct: props.data.summaries.length > 0 ? 100 : 12,
            color: 'bg-[#7d80ee]',
        },
    ];
});

// --- Filled Pie Graph (Results by Period or Classes by Strand) ---
type PieSliceInput = { label: string; value: number; color: string };
const piePalette = ['#5856d6', '#ee8b60', '#8f92f2', '#f3b18a', '#3b82f6'];

const rawPieSlices = computed<PieSliceInput[]>(() => {
    if (pieMode.value === 'results' && props.data.summaries.length > 0) {
        return props.data.summaries.slice(0, 5).map((item, idx) => ({
            label: item.period,
            value: item.count,
            color: piePalette[idx % piePalette.length],
        }));
    }

    const byStrand = new Map<string, number>();
    for (const assignment of props.data.assignments) {
        const key = assignment.strandCode || assignment.strandName;
        byStrand.set(key, (byStrand.get(key) ?? 0) + 1);
    }

    return Array.from(byStrand.entries()).map(([label, value], idx) => ({
        label,
        value,
        color: piePalette[idx % piePalette.length],
    }));
});

const pieTotal = computed(() =>
    rawPieSlices.value.reduce((sum, slice) => sum + slice.value, 0),
);

const pieGeometry = computed(() => {
    const total = pieTotal.value;
    const cx = 75;
    const cy = 75;
    const r = 58;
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

            return { ...slice, pct, isFullCircle, path, lx, ly };
        });
});

// --- Interactive Calendar ---
const calendarAnchor = ref<Date>(new Date());
const todayIso = new Date().toISOString().slice(0, 10);

const calendarMonthLabel = computed(() =>
    calendarAnchor.value.toLocaleDateString('en-US', {
        month: 'long',
        year: 'numeric',
    }),
);

function shiftMonth(delta: number) {
    const cur = calendarAnchor.value;
    calendarAnchor.value = new Date(
        cur.getFullYear(),
        cur.getMonth() + delta,
        1,
    );
}

const periodDatesMap = computed(() => {
    const map = new Map<string, string>();
    for (const p of props.data.openPeriods) {
        map.set(p.opensAt, `${p.name} opens`);
        map.set(p.closesAt, `${p.name} closes`);
    }
    return map;
});

const calendarCells = computed(() => {
    const year = calendarAnchor.value.getFullYear();
    const month = calendarAnchor.value.getMonth();
    const firstWeekday = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    const cells: {
        key: string;
        day: number | null;
        iso: string | null;
        milestone: string | null;
        isToday: boolean;
    }[] = [];

    for (let i = 0; i < firstWeekday; i++) {
        cells.push({
            key: `empty-${i}`,
            day: null,
            iso: null,
            milestone: null,
            isToday: false,
        });
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        cells.push({
            key: iso,
            day,
            iso,
            milestone: periodDatesMap.value.get(iso) ?? null,
            isToday: iso === todayIso,
        });
    }

    return cells;
});

const selectedCalendarNote = computed(() => {
    if (!selectedCalendarDate.value) return null;
    const cell = calendarCells.value.find(
        (c) => c.iso === selectedCalendarDate.value,
    );
    if (!cell || !cell.iso) return null;
    return `${cell.iso} · ${cell.milestone ?? (cell.isToday ? 'Today' : 'No evaluation deadlines')}`;
});
</script>

<template>
    <div
        class="rounded-[28px] border border-indigo-100/80 bg-[#f2f4fc]/95 p-4 shadow-[0_20px_55px_-28px_rgba(79,70,229,0.22)] sm:p-6 dark:border-slate-800/90 dark:bg-slate-900/55 dark:shadow-none"
    >
        <div class="flex min-w-0 flex-col gap-5">
            <!-- Compact Welcome Strip -->
            <section
                class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-[#102f50] via-[#1c437b] to-[#5053c9] px-6 py-5 text-white shadow-md shadow-indigo-950/10"
            >
                <div
                    class="relative flex flex-wrap items-center justify-between gap-4"
                >
                    <div class="min-w-0">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[11px] font-medium text-indigo-100"
                        >
                            <Sparkles
                                class="size-3 text-[#f3c979]"
                                aria-hidden="true"
                            />
                            {{ roleLabel }} Portal
                        </span>
                        <h2
                            class="mt-2 text-xl font-semibold tracking-tight sm:text-2xl"
                        >
                            Welcome back, {{ userName }}
                        </h2>
                        <p class="mt-1 text-xs text-indigo-100/80 sm:text-sm">
                            Track your released evaluation scores, criteria
                            averages, and anonymous student feedback.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <Link
                            :href="results()"
                            class="inline-flex h-10 items-center justify-center rounded-full bg-white px-5 text-xs font-semibold text-[#102f50] shadow-xs transition-colors hover:bg-indigo-50"
                        >
                            View my results
                        </Link>
                        <Link
                            :href="edit()"
                            class="inline-flex h-10 items-center justify-center rounded-full border border-white/25 bg-white/10 px-4 text-xs font-medium text-white transition-colors hover:bg-white/20"
                        >
                            Account settings
                        </Link>
                    </div>
                </div>
            </section>

            <!-- UPPER BENTO GRID -->
            <div class="grid min-w-0 grid-cols-1 gap-5 lg:grid-cols-12">
                <!-- LEFT 6 COLS: [KPI + Calendar] on top, [Performance Line Graph] below -->
                <div class="flex min-w-0 flex-col gap-5 lg:col-span-6">
                    <div class="grid min-w-0 grid-cols-1 gap-5 sm:grid-cols-2">
                        <!-- Card 1: Teacher KPI Stack -->
                        <section
                            class="flex flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                            aria-label="Teaching evaluation overview"
                        >
                            <div class="flex items-center justify-between">
                                <h3
                                    class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                                >
                                    Evaluation summary
                                </h3>
                                <span
                                    class="rounded-full bg-[#f4f5fe] px-2.5 py-0.5 text-[11px] font-medium text-[#5457c9] dark:bg-slate-800 dark:text-indigo-300"
                                >
                                    {{ data.summaries.length }} released
                                </span>
                            </div>

                            <div class="mt-4">
                                <div class="flex items-baseline gap-2">
                                    <ArrowUp
                                        class="size-5 self-center text-[#5856d6] dark:text-indigo-400"
                                        aria-hidden="true"
                                    />
                                    <span
                                        class="text-3xl font-semibold tracking-tight text-slate-800 tabular-nums dark:text-white"
                                    >
                                        {{ overallAverageDisplay }}
                                    </span>
                                    <span
                                        v-if="data.summaries.length"
                                        class="text-xs text-slate-400"
                                    >
                                        / {{ primaryScaleMax }}
                                    </span>
                                </div>
                                <p
                                    class="mt-1.5 text-xs leading-5 text-slate-400"
                                >
                                    {{
                                        data.summaries.length
                                            ? `Average rating across ${totalResponses} released student responses.`
                                            : 'Overall average will appear once a period is released.'
                                    }}
                                </p>
                            </div>

                            <div
                                class="my-4 h-px bg-indigo-50 dark:bg-slate-800"
                            />

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <p
                                        class="flex items-center gap-1.5 text-xs text-slate-400"
                                    >
                                        <BookOpen
                                            class="size-3.5 text-[#ee8b60]"
                                            aria-hidden="true"
                                        />
                                        Classes
                                    </p>
                                    <p
                                        class="mt-1 text-2xl font-semibold text-slate-800 tabular-nums dark:text-white"
                                    >
                                        {{ data.assignments.length }}
                                    </p>
                                </div>
                                <div>
                                    <p
                                        class="flex items-center gap-1.5 text-xs text-slate-400"
                                    >
                                        <MessageSquareText
                                            class="size-3.5 text-[#5856d6]"
                                            aria-hidden="true"
                                        />
                                        Comments
                                    </p>
                                    <p
                                        class="mt-1 text-2xl font-semibold text-slate-800 tabular-nums dark:text-white"
                                    >
                                        {{ totalComments }}
                                    </p>
                                </div>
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
                                <h3
                                    class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                                >
                                    {{ calendarMonthLabel }}
                                </h3>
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
                                            cell.milestone
                                                ? 'bg-[#ee8b60]/12 font-semibold text-[#d36738] ring-1 ring-[#ee8b60] dark:bg-orange-500/15 dark:text-orange-300'
                                                : cell.isToday
                                                  ? 'bg-[#5856d6]/12 font-semibold text-[#4846c2] ring-1 ring-[#5856d6] dark:bg-indigo-500/20 dark:text-indigo-300'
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
                                <template v-if="selectedCalendarNote">
                                    {{ selectedCalendarNote }}
                                </template>
                                <template v-else>
                                    <span
                                        class="mr-1.5 inline-block size-2 rounded-full bg-[#5856d6]"
                                    />Today
                                    <span
                                        class="mr-1.5 ml-3 inline-block size-2 rounded-full bg-[#ee8b60]"
                                    />Period dates
                                </template>
                            </p>
                        </section>
                    </div>

                    <!-- Card 3: Performance Score LINE GRAPH -->
                    <section
                        class="flex flex-1 flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] sm:p-6 dark:bg-slate-900 dark:ring-slate-800"
                        aria-labelledby="teacher-trend-title"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <div>
                                <h3
                                    id="teacher-trend-title"
                                    class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                                >
                                    Evaluation score trend
                                </h3>
                                <p
                                    class="mt-0.5 text-xs text-slate-400"
                                    aria-live="polite"
                                >
                                    {{
                                        highlightedPoint
                                            ? `${highlightedPoint.fullLabel}: ${highlightedPoint.score}/${highlightedPoint.scaleMax} (${highlightedPoint.pct}%)`
                                            : data.summaries.length
                                              ? 'Released period score percentage over time'
                                              : 'Scores will plot here once a period is released'
                                    }}
                                </p>
                            </div>
                            <span
                                class="rounded-full border border-indigo-100 bg-[#f6f7fe] px-3 py-1 text-[11px] font-medium text-[#5457c9] dark:border-slate-700 dark:bg-slate-800 dark:text-indigo-300"
                            >
                                Line graph
                            </span>
                        </div>

                        <div class="mt-4 overflow-x-auto">
                            <svg
                                :viewBox="`0 0 ${chartWidth} 186`"
                                class="w-full min-w-[360px]"
                                role="img"
                                aria-label="Teacher evaluation score line graph"
                            >
                                <defs>
                                    <linearGradient
                                        id="teacher-indigo-area"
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
                                </defs>

                                <g v-for="tick in trendTicks" :key="tick.value">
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
                                    v-if="benchmarkLine"
                                    :d="benchmarkLine"
                                    fill="none"
                                    stroke="#ee8b60"
                                    stroke-width="1.75"
                                    stroke-dasharray="5 5"
                                />

                                <path
                                    v-if="scoreArea"
                                    :d="scoreArea"
                                    fill="url(#teacher-indigo-area)"
                                />
                                <path
                                    v-if="scoreLine"
                                    :d="scoreLine"
                                    fill="none"
                                    stroke="#5856d6"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                />

                                <g
                                    v-for="(point, index) in trendPoints"
                                    :key="point.key"
                                >
                                    <circle
                                        :cx="point.x"
                                        :cy="point.y"
                                        :r="activePoint === index ? 5.5 : 3.5"
                                        tabindex="0"
                                        role="img"
                                        :aria-label="`${point.fullLabel}: ${point.pct}%`"
                                        class="cursor-pointer fill-white stroke-[#5856d6] stroke-2 outline-none dark:fill-slate-900 dark:stroke-indigo-400"
                                        @mouseenter="activePoint = index"
                                        @mouseleave="activePoint = null"
                                        @focus="activePoint = index"
                                        @blur="activePoint = null"
                                    >
                                        <title>
                                            {{ point.fullLabel }}:
                                            {{ point.pct }}%
                                        </title>
                                    </circle>
                                    <text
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
                                Your score (%)
                            </span>
                            <span class="flex items-center gap-2">
                                <span
                                    class="h-0.5 w-6 border-t-2 border-dashed border-[#ee8b60]"
                                />
                                Benchmark (80%)
                            </span>
                        </div>
                    </section>
                </div>

                <!-- MIDDLE-RIGHT 3 COLS: [Criteria / Readiness Bars] + [Overall Score Ring] -->
                <div class="flex min-w-0 flex-col gap-5 lg:col-span-3">
                    <!-- Card 4: Criteria Highlights / Readiness Bars -->
                    <section
                        class="rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                    >
                        <h3
                            class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                        >
                            {{
                                latestSummary?.criteria.length
                                    ? 'Top criteria'
                                    : 'Release checklist'
                            }}
                        </h3>
                        <ul class="mt-4 flex flex-col gap-3.5">
                            <li
                                v-for="bar in highlightBars"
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
                                    class="flex items-center justify-between gap-2 text-[11px] text-slate-400"
                                >
                                    <span class="truncate">{{
                                        bar.label
                                    }}</span>
                                    <span
                                        class="shrink-0 font-medium text-slate-600 tabular-nums dark:text-slate-300"
                                    >
                                        {{ bar.detail }}
                                    </span>
                                </div>
                            </li>
                        </ul>
                    </section>

                    <!-- Card 5: Overall Score Ring Gauge -->
                    <section
                        class="flex flex-1 flex-col items-center justify-between rounded-3xl bg-white p-6 text-center shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                    >
                        <div class="w-full text-left">
                            <h3
                                class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                            >
                                Overall score
                            </h3>
                            <p class="mt-0.5 text-xs text-slate-400">
                                Released evaluation standing
                            </p>
                        </div>

                        <div class="my-4 flex items-center justify-center">
                            <svg
                                viewBox="0 0 150 150"
                                class="size-36"
                                role="img"
                                :aria-label="`Overall evaluation score ${overallScorePercent}%`"
                            >
                                <defs>
                                    <linearGradient
                                        id="teacher-gauge-grad"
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
                                    cx="75"
                                    cy="75"
                                    :r="gaugeRadius"
                                    fill="none"
                                    stroke-width="11"
                                    class="stroke-[#eceefa] dark:stroke-slate-800"
                                />
                                <circle
                                    cx="75"
                                    cy="75"
                                    :r="gaugeRadius"
                                    fill="none"
                                    stroke="url(#teacher-gauge-grad)"
                                    stroke-width="11"
                                    stroke-linecap="round"
                                    :stroke-dasharray="`${gaugeFilled} ${gaugeCircumference}`"
                                    transform="rotate(-90 75 75)"
                                />
                                <text
                                    x="75"
                                    y="83"
                                    text-anchor="middle"
                                    class="fill-slate-800 text-[28px] font-semibold tabular-nums dark:fill-white"
                                >
                                    {{ overallScorePercent }}%
                                </text>
                            </svg>
                        </div>

                        <div class="w-full">
                            <p class="text-xs leading-5 text-slate-400">
                                {{
                                    data.summaries.length
                                        ? `Based on ${totalResponses} anonymous responses.`
                                        : 'No released periods yet.'
                                }}
                            </p>
                            <Link
                                :href="results()"
                                class="mt-4 inline-flex h-10 w-full items-center justify-center rounded-full bg-gradient-to-r from-[#5053c9] to-[#696ce4] px-5 text-xs font-medium text-white shadow-sm shadow-indigo-500/25 transition-all hover:from-[#4346b8] hover:to-[#5b5ed6]"
                            >
                                Open full results
                            </Link>
                        </div>
                    </section>
                </div>

                <!-- FAR-RIGHT 3 COLS: [Filled Pie Graph] + [Assigned Classes] -->
                <div class="flex min-w-0 flex-col gap-5 lg:col-span-3">
                    <!-- Card 6: Filled PIE GRAPH -->
                    <section
                        class="flex flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                        aria-label="Teacher distribution pie graph"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h3
                                class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                            >
                                {{
                                    pieMode === 'results'
                                        ? 'Responses pie'
                                        : 'Classes pie'
                                }}
                            </h3>
                            <div
                                class="flex items-center rounded-full bg-[#f4f5fe] p-0.5 text-[10px] font-medium dark:bg-slate-800"
                                role="group"
                                aria-label="Pie chart dataset"
                            >
                                <button
                                    type="button"
                                    class="rounded-full px-2 py-0.5 transition-colors"
                                    :class="
                                        pieMode === 'results'
                                            ? 'bg-[#5457c9] text-white'
                                            : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'
                                    "
                                    @click="pieMode = 'results'"
                                >
                                    Results
                                </button>
                                <button
                                    type="button"
                                    class="rounded-full px-2 py-0.5 transition-colors"
                                    :class="
                                        pieMode === 'classes'
                                            ? 'bg-[#5457c9] text-white'
                                            : 'text-slate-500 hover:text-slate-800 dark:text-slate-400'
                                    "
                                    @click="pieMode = 'classes'"
                                >
                                    Classes
                                </button>
                            </div>
                        </div>

                        <div class="my-3 flex items-center justify-center">
                            <svg
                                viewBox="0 0 150 150"
                                class="size-36 drop-shadow-[0_6px_14px_rgba(88,86,214,0.16)]"
                                role="img"
                                aria-label="Teacher summary pie graph"
                            >
                                <circle
                                    v-if="pieGeometry.length === 0"
                                    cx="75"
                                    cy="75"
                                    r="58"
                                    class="fill-slate-100 dark:fill-slate-800"
                                />
                                <text
                                    v-if="pieGeometry.length === 0"
                                    x="75"
                                    y="79"
                                    text-anchor="middle"
                                    class="fill-slate-400 text-[11px]"
                                >
                                    No data yet
                                </text>
                                <template v-else>
                                    <g
                                        v-for="slice in pieGeometry"
                                        :key="slice.label"
                                    >
                                        <circle
                                            v-if="slice.isFullCircle"
                                            cx="75"
                                            cy="75"
                                            r="58"
                                            :fill="slice.color"
                                        >
                                            <title>
                                                {{ slice.label }}:
                                                {{ slice.value }} ({{
                                                    slice.pct
                                                }}%)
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
                                                {{ slice.value }} ({{
                                                    slice.pct
                                                }}%)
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
                            v-if="rawPieSlices.length"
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
                                <span class="max-w-24 truncate">{{
                                    slice.label
                                }}</span>
                                ({{ slice.value }})
                            </span>
                        </div>
                        <p
                            v-else
                            class="text-center text-[11px] text-slate-400"
                        >
                            {{
                                pieMode === 'results'
                                    ? 'Responses appear after release.'
                                    : 'No active strand assignments yet.'
                            }}
                        </p>
                    </section>

                    <!-- Card 7: Active Teaching Assignments -->
                    <section
                        class="flex flex-1 flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h3
                                class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                            >
                                My assigned classes
                            </h3>
                            <span class="text-xs text-slate-400 tabular-nums">
                                {{ data.assignments.length }}
                            </span>
                        </div>

                        <ul
                            v-if="data.assignments.length"
                            class="mt-3.5 space-y-2.5"
                        >
                            <li
                                v-for="item in data.assignments.slice(0, 4)"
                                :key="item.id"
                                class="flex items-center justify-between gap-2 rounded-2xl bg-[#f6f7fe] px-3 py-2 text-xs dark:bg-slate-800/70"
                            >
                                <div class="min-w-0">
                                    <p
                                        class="truncate font-semibold text-slate-800 dark:text-slate-100"
                                    >
                                        {{ item.strandCode }}
                                        <span
                                            v-if="item.section"
                                            class="font-normal text-slate-500 dark:text-slate-400"
                                        >
                                            · {{ item.section }}
                                        </span>
                                    </p>
                                    <p
                                        class="truncate text-[11px] text-slate-400"
                                    >
                                        {{
                                            item.gradeLevel
                                                ? `Grade ${item.gradeLevel} · `
                                                : ''
                                        }}{{ item.schoolYear }}
                                    </p>
                                </div>
                                <span
                                    class="size-2 shrink-0 rounded-full bg-[#5856d6]"
                                    aria-hidden="true"
                                />
                            </li>
                        </ul>
                        <p
                            v-else
                            class="my-auto py-6 text-center text-xs leading-5 text-slate-400"
                        >
                            Your administrator hasn't assigned active classes
                            yet.
                        </p>
                    </section>
                </div>
            </div>

            <!-- BOTTOM ROW: Released Periods List + Privacy & Visibility Note -->
            <div class="grid min-w-0 grid-cols-1 gap-5 lg:grid-cols-12">
                <section
                    class="rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] sm:p-6 lg:col-span-7 dark:bg-slate-900 dark:ring-slate-800"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h3
                            class="flex items-center gap-2 text-sm font-semibold text-slate-800 dark:text-slate-100"
                        >
                            <FileCheck2
                                class="size-4 text-[#5856d6]"
                                aria-hidden="true"
                            />
                            Released evaluation periods
                        </h3>
                        <Link
                            :href="results()"
                            class="text-xs font-medium text-[#5457c9] hover:underline dark:text-indigo-300"
                        >
                            View all
                        </Link>
                    </div>

                    <div
                        v-if="data.summaries.length"
                        class="mt-4 divide-y divide-indigo-50 dark:divide-slate-800"
                    >
                        <div
                            v-for="summary in data.summaries.slice(0, 4)"
                            :key="summary.periodId"
                            class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                        >
                            <div class="min-w-0">
                                <p
                                    class="font-medium text-slate-800 dark:text-slate-100"
                                >
                                    {{ summary.period }}
                                </p>
                                <p class="text-xs text-slate-400">
                                    {{ summary.schoolYear }} ·
                                    {{ summary.templateName }} ·
                                    {{ summary.count }} responses
                                </p>
                            </div>
                            <span
                                class="rounded-full bg-[#f1f3fc] px-3 py-1 text-xs font-semibold text-[#5457c9] tabular-nums dark:bg-indigo-950 dark:text-indigo-300"
                            >
                                {{ summary.score.toFixed(2) }} /
                                {{ summary.scaleMax }}
                            </span>
                        </div>
                    </div>
                    <div
                        v-else
                        class="mt-4 flex items-center gap-3 rounded-2xl bg-[#f6f7fe] p-4 text-xs leading-5 text-slate-500 dark:bg-slate-800/70 dark:text-slate-400"
                    >
                        <CalendarDays
                            class="size-5 shrink-0 text-[#5856d6]"
                            aria-hidden="true"
                        />
                        <span>
                            No evaluation periods have been released for your
                            account yet.
                            <template v-if="data.openPeriods.length">
                                Currently open:
                                <strong
                                    class="font-medium text-slate-700 dark:text-slate-200"
                                    >{{ data.openPeriods[0].name }}</strong
                                >
                                (closes {{ data.openPeriods[0].closesAt }}).
                            </template>
                        </span>
                    </div>
                </section>

                <section
                    class="flex flex-col justify-between rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] sm:p-6 lg:col-span-5 dark:bg-slate-900 dark:ring-slate-800"
                >
                    <div>
                        <h3
                            class="flex items-center gap-2 text-sm font-semibold text-slate-800 dark:text-slate-100"
                        >
                            <LockKeyhole
                                class="size-4 text-[#ee8b60]"
                                aria-hidden="true"
                            />
                            When will my results appear?
                        </h3>
                        <p
                            class="mt-2.5 text-xs leading-6 text-slate-500 dark:text-slate-400"
                        >
                            Your administrator must close and release each
                            evaluation period before results become visible.
                            Once released, your evaluation averages and
                            anonymous student feedback appear automatically.
                        </p>
                    </div>
                    <div
                        class="mt-4 flex items-center gap-2 text-[11px] text-slate-400"
                    >
                        <span
                            class="size-2 rounded-full bg-emerald-500"
                            aria-hidden="true"
                        />
                        All student responses and comments remain anonymous.
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>
