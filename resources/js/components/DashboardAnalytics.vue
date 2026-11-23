<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChartNoAxesCombined } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type {
    DashboardAnalytics,
    DashboardFilters,
    DashboardInterval,
    DashboardPeriod,
} from '@/types/dashboard';

const props = defineProps<{
    periods: DashboardPeriod[];
    filters: DashboardFilters;
    analytics: DashboardAnalytics | null;
}>();
const busy = ref(false);
const activePoint = ref<number | null>(null);
const intervals: { value: DashboardInterval; label: string }[] = [
    { value: 'daily', label: 'Daily' },
    { value: 'weekly', label: 'Weekly' },
    { value: 'monthly', label: 'Monthly' },
];
const selectedPeriod = computed(() =>
    props.periods.find((period) => period.id === props.filters.period_id),
);
const series = computed(() => props.analytics?.series ?? []);
const ceiling = computed(() =>
    Math.max(
        4,
        Math.ceil(
            Math.max(0, ...series.value.map((point) => point.students)) / 4,
        ) * 4,
    ),
);
const points = computed(() =>
    series.value.map((point, index) => ({
        ...point,
        x:
            series.value.length === 1
                ? 492
                : 52 + (index * 880) / (series.value.length - 1),
        y: 262 - (point.students / ceiling.value) * 222,
    })),
);
const line = computed(() =>
    points.value
        .map((point, index) => `${index ? 'L' : 'M'} ${point.x} ${point.y}`)
        .join(' '),
);
const area = computed(() =>
    points.value.length
        ? `${line.value} L ${points.value.at(-1)!.x} 262 L ${points.value[0].x} 262 Z`
        : '',
);
const ticks = computed(() =>
    Array.from({ length: 5 }, (_, index) => ({
        value: (ceiling.value * index) / 4,
        y: 262 - index * 55.5,
    })),
);
const labelIndices = computed(
    () =>
        new Set(
            Array.from(
                { length: Math.min(6, points.value.length) },
                (_, index) =>
                    Math.round(
                        (index * (points.value.length - 1)) /
                            Math.max(1, Math.min(6, points.value.length) - 1),
                    ),
            ),
        ),
);
const highlighted = computed(() =>
    activePoint.value === null ? null : points.value[activePoint.value],
);
const participationRate = computed(() =>
    props.analytics?.participation.total
        ? Math.round(
              (props.analytics.participation.submitted /
                  props.analytics.participation.total) *
                  100,
          )
        : 0,
);
const pieLength = 2 * Math.PI * 70;
const teachers = computed(
    () => props.analytics?.teacherSubmissions.slice(0, 8) ?? [],
);
const largestTeacherCount = computed(() =>
    Math.max(1, ...teachers.value.map((teacher) => teacher.count)),
);
watch(series, () => {
    activePoint.value = null;
});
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
</script>

<template>
    <div class="flex min-w-0 flex-col gap-6" :aria-busy="busy">
        <template v-if="analytics">
            <section
                class="school-panel min-w-0"
                aria-labelledby="submission-trend-title"
            >
                <div
                    class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between"
                >
                    <div class="min-w-0 flex-1">
                        <h2 id="submission-trend-title" class="font-semibold">
                            Student submission trend
                        </h2>
                        <p
                            class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                        >
                            Unique students who submitted an evaluation each
                            {{
                                filters.interval === 'daily'
                                    ? 'day'
                                    : filters.interval === 'weekly'
                                      ? 'week'
                                      : 'month'
                            }}.
                        </p>
                    </div>
                    <div
                        class="flex w-full min-w-0 flex-col gap-3 sm:flex-row sm:items-end xl:w-auto"
                    >
                        <div
                            v-if="periods.length"
                            class="w-full min-w-0 sm:w-72 xl:w-80"
                        >
                            <label for="dashboard-period" class="school-label"
                                >Evaluation period</label
                            >
                            <select
                                id="dashboard-period"
                                :value="filters.period_id"
                                :disabled="busy"
                                class="school-input"
                                @change="changePeriod"
                            >
                                <option
                                    v-for="period in periods"
                                    :key="period.id"
                                    :value="period.id"
                                >
                                    {{ period.name }} · {{ period.school_year }}
                                </option>
                            </select>
                        </div>
                        <div
                            class="flex shrink-0 gap-1 self-start rounded-lg bg-slate-100 p-1 sm:self-auto dark:bg-slate-800"
                            role="group"
                            aria-label="Submission trend interval"
                        >
                            <Button
                                v-for="interval in intervals"
                                :key="interval.value"
                                :variant="
                                    filters.interval === interval.value
                                        ? 'outline'
                                        : 'ghost'
                                "
                                size="sm"
                                :aria-pressed="
                                    filters.interval === interval.value
                                "
                                :disabled="busy"
                                @click="
                                    filter(filters.period_id, interval.value)
                                "
                                >{{ interval.label }}</Button
                            >
                        </div>
                    </div>
                </div>
                <div
                    class="mt-5 flex flex-wrap items-baseline justify-between gap-2"
                >
                    <p>
                        <span class="text-3xl font-semibold tabular-nums">{{
                            analytics.participation.submitted.toLocaleString()
                        }}</span
                        ><span
                            class="ml-2 text-sm text-slate-500 dark:text-slate-400"
                            >students participated</span
                        >
                    </p>
                    <p
                        class="text-xs text-slate-500 dark:text-slate-400"
                        aria-live="polite"
                    >
                        {{
                            highlighted
                                ? `${highlighted.label}: ${highlighted.students} students`
                                : 'Hover or focus a point to see its value'
                        }}
                    </p>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <svg
                        viewBox="0 0 960 310"
                        class="w-full min-w-[580px]"
                        role="img"
                        aria-labelledby="trend-chart-title trend-chart-description"
                    >
                        <title id="trend-chart-title">
                            Student submission trend
                        </title>
                        <desc id="trend-chart-description">
                            {{ filters.interval }} unique student submissions
                            for {{ selectedPeriod?.name }}. Total participating
                            students: {{ analytics.participation.submitted }}.
                        </desc>
                        <defs>
                            <linearGradient
                                id="submission-area"
                                x1="0"
                                x2="0"
                                y1="0"
                                y2="1"
                            >
                                <stop
                                    offset="0%"
                                    stop-color="#185b94"
                                    stop-opacity="0.18"
                                />
                                <stop
                                    offset="100%"
                                    stop-color="#185b94"
                                    stop-opacity="0.01"
                                />
                            </linearGradient>
                        </defs>
                        <g
                            v-for="tick in ticks"
                            :key="tick.value"
                            class="text-slate-200 dark:text-slate-800"
                        >
                            <line
                                x1="52"
                                x2="932"
                                :y1="tick.y"
                                :y2="tick.y"
                                stroke="currentColor"
                                stroke-dasharray="4 5"
                            />
                            <text
                                x="36"
                                :y="tick.y + 4"
                                text-anchor="end"
                                class="fill-slate-400 text-[12px]"
                            >
                                {{ tick.value }}
                            </text>
                        </g>
                        <path :d="area" fill="url(#submission-area)" />
                        <path
                            :d="line"
                            fill="none"
                            stroke="#185b94"
                            stroke-width="3"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="dark:stroke-blue-400"
                        />
                        <g v-for="(point, index) in points" :key="point.date">
                            <circle
                                :cx="point.x"
                                :cy="point.y"
                                :r="activePoint === index ? 6 : 4"
                                tabindex="0"
                                role="img"
                                :aria-label="`${point.label}: ${point.students} students`"
                                class="fill-white stroke-[#185b94] stroke-2 outline-none focus:fill-blue-200 dark:fill-slate-900 dark:stroke-blue-400"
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
                                v-if="labelIndices.has(index)"
                                :x="point.x"
                                y="291"
                                text-anchor="middle"
                                class="fill-slate-400 text-[12px]"
                            >
                                {{ point.label }}
                            </text>
                        </g>
                    </svg>
                </div>
                <p
                    v-if="analytics.submissionCount === 0"
                    class="mb-3 text-center text-sm text-slate-500 dark:text-slate-400"
                >
                    No evaluations have been submitted for this period yet.
                </p>
                <p
                    class="border-t border-slate-100 pt-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400"
                >
                    Philippine time (Asia/Manila). Weeks start on Monday. A
                    student is counted once per time bucket, even when
                    evaluating several teachers.
                </p>
            </section>
            <div class="grid min-w-0 gap-6 lg:grid-cols-2">
                <section
                    class="school-panel"
                    aria-labelledby="participation-title"
                >
                    <h2 id="participation-title" class="font-semibold">
                        Student participation
                    </h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Students who have submitted at least one evaluation.
                    </p>
                    <div
                        class="flex flex-col items-center gap-6 py-6 sm:flex-row sm:justify-center"
                    >
                        <svg
                            viewBox="0 0 200 200"
                            class="size-48 shrink-0"
                            role="img"
                            :aria-label="`${analytics.participation.submitted} students have submitted; ${analytics.participation.pending} have not submitted`"
                        >
                            <circle
                                cx="100"
                                cy="100"
                                r="70"
                                fill="none"
                                stroke-width="28"
                                class="stroke-slate-100 dark:stroke-slate-800"
                            />
                            <circle
                                cx="100"
                                cy="100"
                                r="70"
                                fill="none"
                                stroke="#059669"
                                stroke-width="28"
                                :stroke-dasharray="`${analytics.participation.total ? (analytics.participation.submitted / analytics.participation.total) * pieLength : 0} ${pieLength}`"
                                transform="rotate(-90 100 100)"
                            />
                            <text
                                x="100"
                                y="100"
                                text-anchor="middle"
                                class="fill-slate-900 text-[30px] font-semibold dark:fill-slate-100"
                            >
                                {{ participationRate }}%
                            </text>
                            <text
                                x="100"
                                y="121"
                                text-anchor="middle"
                                class="fill-slate-500 text-[11px]"
                            >
                                participation
                            </text>
                        </svg>
                        <dl class="grid w-full max-w-60 gap-5 text-sm">
                            <div
                                class="flex items-center justify-between gap-4"
                            >
                                <dt class="flex items-center gap-2">
                                    <span
                                        class="size-2.5 rounded-full bg-emerald-600"
                                    />Submitted
                                </dt>
                                <dd class="font-semibold tabular-nums">
                                    {{ analytics.participation.submitted }}
                                </dd>
                            </div>
                            <div
                                class="flex items-center justify-between gap-4"
                            >
                                <dt class="flex items-center gap-2">
                                    <span
                                        class="size-2.5 rounded-full bg-slate-200 dark:bg-slate-700"
                                    />Not yet submitted
                                </dt>
                                <dd class="font-semibold tabular-nums">
                                    {{ analytics.participation.pending }}
                                </dd>
                            </div>
                            <div
                                class="flex justify-between border-t pt-4 dark:border-slate-800"
                            >
                                <dt class="text-slate-500 dark:text-slate-400">
                                    Total students
                                </dt>
                                <dd class="font-semibold tabular-nums">
                                    {{ analytics.participation.total }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                    <p
                        class="text-xs leading-5 text-slate-500 dark:text-slate-400"
                    >
                        Includes students enrolled in the selected school year
                        and students with recorded submissions in this period.
                    </p>
                </section>
                <section
                    class="school-panel"
                    aria-labelledby="teacher-chart-title"
                >
                    <div class="flex flex-wrap justify-between gap-3">
                        <h2 id="teacher-chart-title" class="font-semibold">
                            Evaluations by teacher
                        </h2>
                        <span class="text-xs text-slate-500 dark:text-slate-400"
                            >{{ analytics.submissionCount }} evaluations</span
                        >
                    </div>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Number of student evaluations received.
                    </p>
                    <ol v-if="teachers.length" class="mt-6 grid gap-5">
                        <li v-for="teacher in teachers" :key="teacher.id">
                            <div
                                class="mb-2 flex justify-between gap-3 text-sm"
                            >
                                <span class="truncate">{{ teacher.name }}</span
                                ><span class="font-semibold tabular-nums">{{
                                    teacher.count
                                }}</span>
                            </div>
                            <div
                                class="h-2 rounded-full bg-slate-100 dark:bg-slate-800"
                                role="img"
                                :aria-label="`${teacher.name}: ${teacher.count} evaluations`"
                            >
                                <div
                                    class="h-full rounded-full bg-[#185b94] dark:bg-blue-400"
                                    :style="{
                                        width: `${(teacher.count / largestTeacherCount) * 100}%`,
                                    }"
                                />
                            </div>
                        </li>
                    </ol>
                    <div
                        v-else
                        class="flex min-h-56 flex-col items-center justify-center gap-3 text-center text-sm text-slate-500 dark:text-slate-400"
                    >
                        <ChartNoAxesCombined
                            class="size-8 text-slate-300"
                            aria-hidden="true"
                        />
                        <p>Teacher totals will appear after students submit.</p>
                    </div>
                    <p
                        v-if="analytics.teacherSubmissions.length > 8"
                        class="mt-5 text-xs text-slate-500 dark:text-slate-400"
                    >
                        Showing the 8 teachers with the most evaluations.
                    </p>
                </section>
            </div>
        </template>
        <section
            v-else
            class="school-panel flex min-h-64 flex-col items-center justify-center gap-3 text-center"
        >
            <ChartNoAxesCombined
                class="size-10 text-[#185b94]"
                aria-hidden="true"
            />
            <h2 class="text-lg font-semibold">No evaluation periods yet</h2>
            <p
                class="max-w-md text-sm leading-6 text-slate-500 dark:text-slate-400"
            >
                Create an evaluation period to start tracking student
                submissions and participation here.
            </p>
        </section>
    </div>
</template>
