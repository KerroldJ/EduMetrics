<script setup lang="ts">
import {
    Award,
    CheckCircle2,
    Layers,
    MessageSquareQuote,
    TrendingDown,
    TrendingUp,
    Users,
} from '@lucide/vue';
import type { Results } from '@/types/school';

defineProps<{ results: Results[]; showTeacher?: boolean }>();

type GroupedCriterion = {
    text: string;
    average: number;
};

type CriterionDomain = {
    name: string;
    average: number;
    items: GroupedCriterion[];
};

function scorePercent(score: number, max: number): number {
    if (!max) return 0;
    return Math.round(Math.max(0, Math.min(100, (score / max) * 100)));
}

function widthStyle(score: number, max: number): string {
    return `${scorePercent(score, max)}%`;
}

function performanceBand(
    score: number,
    max: number,
): {
    label: string;
    badgeClass: string;
    barClass: string;
} {
    const pct = scorePercent(score, max);
    if (pct >= 90) {
        return {
            label: 'Outstanding',
            badgeClass:
                'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/80 dark:bg-emerald-950/70 dark:text-emerald-300 dark:ring-emerald-800/70',
            barClass: 'bg-emerald-500 dark:bg-emerald-400',
        };
    }
    if (pct >= 80) {
        return {
            label: 'Very Satisfactory',
            badgeClass:
                'bg-indigo-50 text-[#4c4ac4] ring-1 ring-indigo-200/80 dark:bg-indigo-950/70 dark:text-indigo-300 dark:ring-indigo-800/70',
            barClass: 'bg-[#5856d6] dark:bg-indigo-400',
        };
    }
    if (pct >= 70) {
        return {
            label: 'Satisfactory',
            badgeClass:
                'bg-amber-50 text-amber-800 ring-1 ring-amber-200/80 dark:bg-amber-950/70 dark:text-amber-300 dark:ring-amber-800/70',
            barClass: 'bg-amber-500 dark:bg-amber-400',
        };
    }
    return {
        label: 'Needs Focus',
        badgeClass:
            'bg-orange-50 text-[#c95d31] ring-1 ring-orange-200/80 dark:bg-orange-950/70 dark:text-orange-300 dark:ring-orange-800/70',
        barClass: 'bg-[#ee8b60] dark:bg-orange-400',
    };
}

function groupCriteria(
    criteria: { prompt: string; average: number }[],
): CriterionDomain[] {
    const groups = new Map<string, GroupedCriterion[]>();

    for (const item of criteria) {
        const separator = item.prompt.includes(' — ')
            ? ' — '
            : item.prompt.includes(' - ')
              ? ' - '
              : null;

        let domain = 'Evaluation criteria';
        let text = item.prompt;

        if (separator) {
            const idx = item.prompt.indexOf(separator);
            const candidate = item.prompt.slice(0, idx).trim();
            const rest = item.prompt.slice(idx + separator.length).trim();
            if (candidate.length > 0 && candidate.length <= 60 && rest.length) {
                domain = candidate;
                text = rest;
            }
        }

        const existing = groups.get(domain) ?? [];
        existing.push({ text, average: item.average });
        groups.set(domain, existing);
    }

    return Array.from(groups.entries()).map(([name, items]) => ({
        name,
        average:
            items.reduce((sum, entry) => sum + entry.average, 0) /
            Math.max(1, items.length),
        items,
    }));
}

function domainExtremes(domains: CriterionDomain[]): {
    strongest: CriterionDomain | null;
    growth: CriterionDomain | null;
} {
    if (!domains.length) return { strongest: null, growth: null };
    const sorted = [...domains].sort((a, b) => b.average - a.average);
    return {
        strongest: sorted[0] ?? null,
        growth: sorted.length > 1 ? sorted[sorted.length - 1] : null,
    };
}

const ringRadius = 42;
const ringCircumference = 2 * Math.PI * ringRadius;

function ringFilled(score: number, max: number): number {
    return (scorePercent(score, max) / 100) * ringCircumference;
}
</script>

<template>
    <div class="flex flex-col gap-6">
        <section
            v-for="result in results"
            :key="result.teacher_id + '-' + result.period_id"
            class="flex flex-col gap-5 rounded-[26px] border border-indigo-100/80 bg-[#f2f4fc]/90 p-4 shadow-[0_18px_45px_-28px_rgba(79,70,229,0.2)] sm:p-6 dark:border-slate-800 dark:bg-slate-900/50 dark:shadow-none print:border-slate-300 print:bg-white print:p-0 print:shadow-none"
        >
            <!-- Executive Scorecard Hero -->
            <header
                class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0f2947] via-[#153c6b] to-[#4e51c6] p-5 text-white shadow-md shadow-indigo-950/15 sm:p-6 print:border print:border-slate-300 print:bg-none print:text-slate-900 print:shadow-none"
            >
                <div
                    class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-[11px] font-medium capitalize print:border-slate-300 print:bg-slate-100 print:text-slate-700"
                            >
                                <CheckCircle2
                                    class="size-3 text-emerald-300 print:text-emerald-700"
                                    aria-hidden="true"
                                />
                                {{ result.status }}
                            </span>
                            <span
                                class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[11px] text-blue-100 print:border-slate-300 print:bg-slate-100 print:text-slate-600"
                            >
                                {{
                                    showTeacher
                                        ? result.period
                                        : result.school_year
                                }}
                            </span>
                            <span
                                class="rounded-full border border-[#e4b968]/40 bg-[#e4b968]/15 px-2.5 py-0.5 text-[11px] font-medium text-[#fae1a7] print:border-slate-300 print:bg-slate-100 print:text-slate-800"
                            >
                                {{
                                    performanceBand(
                                        result.score,
                                        result.scale_max,
                                    ).label
                                }}
                            </span>
                        </div>

                        <h2
                            class="text-xl font-semibold tracking-tight sm:text-2xl"
                        >
                            {{ showTeacher ? result.teacher : result.period }}
                        </h2>

                        <p
                            class="text-xs text-blue-100/80 print:text-slate-600"
                        >
                            {{ result.template_name }} · v{{
                                result.template_version
                            }}
                        </p>

                        <div
                            class="flex flex-wrap items-center gap-4 pt-1 text-xs text-blue-100/90 print:text-slate-700"
                        >
                            <span class="inline-flex items-center gap-1.5">
                                <Users
                                    class="size-3.5 text-[#e4b968] print:text-slate-500"
                                    aria-hidden="true"
                                />
                                <strong class="font-semibold tabular-nums">{{
                                    result.count
                                }}</strong>
                                {{
                                    result.count === 1
                                        ? 'submitted evaluation'
                                        : 'submitted evaluations'
                                }}
                            </span>
                            <span
                                v-if="result.criteria.length"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Layers
                                    class="size-3.5 text-[#e4b968] print:text-slate-500"
                                    aria-hidden="true"
                                />
                                {{ result.criteria.length }} criteria rated
                            </span>
                            <span
                                v-if="result.comments.length"
                                class="inline-flex items-center gap-1.5"
                            >
                                <MessageSquareQuote
                                    class="size-3.5 text-[#e4b968] print:text-slate-500"
                                    aria-hidden="true"
                                />
                                {{ result.comments.length }}
                                {{
                                    result.comments.length === 1
                                        ? 'comment'
                                        : 'comments'
                                }}
                            </span>
                        </div>
                    </div>

                    <!-- Overall Circular Score Ring -->
                    <div
                        class="flex shrink-0 items-center gap-4 self-start rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3 backdrop-blur-xs sm:self-auto print:border-slate-300 print:bg-slate-50"
                    >
                        <svg
                            viewBox="0 0 100 100"
                            class="size-20 shrink-0"
                            role="img"
                            :aria-label="
                                'Average score ' +
                                result.score.toFixed(2) +
                                ' out of ' +
                                result.scale_max
                            "
                        >
                            <circle
                                cx="50"
                                cy="50"
                                :r="ringRadius"
                                fill="none"
                                stroke-width="8"
                                class="stroke-white/20 print:stroke-slate-200"
                            />
                            <circle
                                cx="50"
                                cy="50"
                                :r="ringRadius"
                                fill="none"
                                stroke="#e4b968"
                                stroke-width="8"
                                stroke-linecap="round"
                                :stroke-dasharray="`${ringFilled(result.score, result.scale_max)} ${ringCircumference}`"
                                transform="rotate(-90 50 50)"
                            />
                            <text
                                x="50"
                                y="55"
                                text-anchor="middle"
                                class="fill-white text-[18px] font-semibold tabular-nums print:fill-slate-900"
                            >
                                {{
                                    scorePercent(
                                        result.score,
                                        result.scale_max,
                                    )
                                }}%
                            </text>
                        </svg>
                        <div>
                            <p
                                class="text-[11px] font-medium tracking-wider text-blue-100/80 uppercase print:text-slate-500"
                            >
                                Overall mean
                            </p>
                            <p
                                class="mt-0.5 text-3xl font-semibold tracking-tight tabular-nums"
                            >
                                {{ result.score.toFixed(2) }}
                                <span
                                    class="text-sm font-normal text-blue-100/75 print:text-slate-500"
                                >
                                    / {{ result.scale_max }}
                                </span>
                            </p>
                            <p
                                class="mt-0.5 text-[11px] text-blue-100/75 print:text-slate-500"
                            >
                                Weighted scale average
                            </p>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Domain Insights Summary Strip -->
            <div
                v-if="groupCriteria(result.criteria).length > 1"
                class="grid grid-cols-1 gap-4 md:grid-cols-3"
            >
                <!-- Strongest Domain -->
                <div
                    v-if="
                        domainExtremes(groupCriteria(result.criteria)).strongest
                    "
                    class="flex items-start gap-3 rounded-2xl bg-white p-4 shadow-[0_8px_24px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800 print:border print:border-slate-200 print:shadow-none"
                >
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        <TrendingUp class="size-5" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="text-[11px] font-medium tracking-wide text-slate-400 uppercase"
                        >
                            Top strength
                        </p>
                        <p
                            class="mt-0.5 truncate text-sm font-semibold text-slate-800 dark:text-slate-100"
                            :title="
                                domainExtremes(groupCriteria(result.criteria))
                                    .strongest?.name
                            "
                        >
                            {{
                                domainExtremes(groupCriteria(result.criteria))
                                    .strongest?.name
                            }}
                        </p>
                        <p
                            class="mt-1 text-xs font-semibold text-emerald-600 tabular-nums dark:text-emerald-400"
                        >
                            {{
                                domainExtremes(
                                    groupCriteria(result.criteria),
                                ).strongest?.average.toFixed(2)
                            }}
                            / {{ result.scale_max }} avg
                        </p>
                    </div>
                </div>

                <!-- Growth Opportunity -->
                <div
                    v-if="domainExtremes(groupCriteria(result.criteria)).growth"
                    class="flex items-start gap-3 rounded-2xl bg-white p-4 shadow-[0_8px_24px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800 print:border print:border-slate-200 print:shadow-none"
                >
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-300"
                    >
                        <TrendingDown class="size-5" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="text-[11px] font-medium tracking-wide text-slate-400 uppercase"
                        >
                            Focus area
                        </p>
                        <p
                            class="mt-0.5 truncate text-sm font-semibold text-slate-800 dark:text-slate-100"
                            :title="
                                domainExtremes(groupCriteria(result.criteria))
                                    .growth?.name
                            "
                        >
                            {{
                                domainExtremes(groupCriteria(result.criteria))
                                    .growth?.name
                            }}
                        </p>
                        <p
                            class="mt-1 text-xs font-semibold text-amber-700 tabular-nums dark:text-amber-300"
                        >
                            {{
                                domainExtremes(
                                    groupCriteria(result.criteria),
                                ).growth?.average.toFixed(2)
                            }}
                            / {{ result.scale_max }} avg
                        </p>
                    </div>
                </div>

                <!-- Compact Domain Comparison -->
                <div
                    class="flex flex-col justify-center rounded-2xl bg-white p-4 shadow-[0_8px_24px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800 print:border print:border-slate-200 print:shadow-none"
                >
                    <p
                        class="flex items-center gap-1.5 text-[11px] font-medium tracking-wide text-slate-400 uppercase"
                    >
                        <Award
                            class="size-3.5 text-[#5856d6]"
                            aria-hidden="true"
                        />
                        Domain snapshot
                    </p>
                    <div class="mt-2 space-y-1.5">
                        <div
                            v-for="domain in groupCriteria(result.criteria)"
                            :key="domain.name"
                            class="grid grid-cols-[minmax(0,1fr)_56px_32px] items-center gap-2 text-[11px]"
                        >
                            <span
                                class="truncate text-slate-600 dark:text-slate-300"
                                :title="domain.name"
                            >
                                {{ domain.name }}
                            </span>
                            <div
                                class="h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                            >
                                <div
                                    :class="[
                                        'h-full rounded-full',
                                        performanceBand(
                                            domain.average,
                                            result.scale_max,
                                        ).barClass,
                                    ]"
                                    :style="{
                                        width: widthStyle(
                                            domain.average,
                                            result.scale_max,
                                        ),
                                    }"
                                />
                            </div>
                            <span
                                class="text-right font-semibold text-slate-700 tabular-nums dark:text-slate-200"
                            >
                                {{ domain.average.toFixed(2) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grouped 2-Column Domain Scorecard Grid -->
            <div v-if="result.criteria.length" class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <h3
                        class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                    >
                        Domain &amp; question breakdown
                    </h3>
                    <span class="text-xs text-slate-400">
                        {{ groupCriteria(result.criteria).length }}
                        {{
                            groupCriteria(result.criteria).length === 1
                                ? 'section'
                                : 'domains'
                        }}
                        · {{ result.criteria.length }} questions
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <article
                        v-for="(domain, domainIdx) in groupCriteria(
                            result.criteria,
                        )"
                        :key="domain.name"
                        class="flex break-inside-avoid flex-col rounded-2xl bg-white p-5 shadow-[0_8px_24px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800 print:border print:border-slate-200 print:shadow-none"
                    >
                        <!-- Domain Card Header -->
                        <div
                            class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3.5 dark:border-slate-800"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span
                                    class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-[#f1f3fc] text-xs font-semibold text-[#5457c9] tabular-nums dark:bg-indigo-950 dark:text-indigo-300"
                                >
                                    {{ String(domainIdx + 1).padStart(2, '0') }}
                                </span>
                                <h4
                                    class="text-sm font-semibold text-slate-900 dark:text-slate-100"
                                >
                                    {{ domain.name }}
                                </h4>
                            </div>

                            <span
                                :class="[
                                    'shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums',
                                    performanceBand(
                                        domain.average,
                                        result.scale_max,
                                    ).badgeClass,
                                ]"
                            >
                                {{ domain.average.toFixed(2) }} /
                                {{ result.scale_max }}
                            </span>
                        </div>

                        <!-- Questions inside this domain -->
                        <ul class="mt-3.5 flex flex-col gap-3.5">
                            <li
                                v-for="(criterion, qIdx) in domain.items"
                                :key="qIdx"
                                class="space-y-1.5"
                            >
                                <div
                                    class="flex items-start justify-between gap-3 text-xs leading-5"
                                >
                                    <p
                                        class="text-slate-700 dark:text-slate-300"
                                    >
                                        {{ criterion.text }}
                                    </p>
                                    <span
                                        class="shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-800 tabular-nums dark:bg-slate-800 dark:text-slate-100"
                                    >
                                        {{ criterion.average.toFixed(2) }}
                                    </span>
                                </div>
                                <div
                                    class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                >
                                    <div
                                        :class="[
                                            'h-full rounded-full transition-all duration-300',
                                            performanceBand(
                                                criterion.average,
                                                result.scale_max,
                                            ).barClass,
                                        ]"
                                        :style="{
                                            width: widthStyle(
                                                criterion.average,
                                                result.scale_max,
                                            ),
                                        }"
                                    />
                                </div>
                            </li>
                        </ul>
                    </article>
                </div>
            </div>

            <!-- Anonymous Student Feedback Cards -->
            <div
                v-if="result.comments.length"
                class="break-inside-avoid rounded-2xl bg-white p-5 shadow-[0_8px_24px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800 print:border print:border-slate-200 print:shadow-none"
            >
                <div class="flex items-center justify-between gap-2">
                    <h3
                        class="flex items-center gap-2 text-sm font-semibold text-slate-800 dark:text-slate-100"
                    >
                        <MessageSquareQuote
                            class="size-4 text-[#5856d6]"
                            aria-hidden="true"
                        />
                        Anonymous student feedback
                    </h3>
                    <span
                        class="rounded-full bg-[#f1f3fc] px-2.5 py-0.5 text-xs font-medium text-[#5457c9] dark:bg-indigo-950 dark:text-indigo-300"
                    >
                        {{ result.comments.length }}
                        {{
                            result.comments.length === 1
                                ? 'comment'
                                : 'comments'
                        }}
                    </span>
                </div>

                <ul class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    <li
                        v-for="(comment, index) in result.comments"
                        :key="index"
                        class="rounded-xl border border-l-4 border-indigo-100/80 border-l-[#5856d6] bg-[#f8f9fe] p-3.5 text-sm leading-6 whitespace-pre-wrap text-slate-700 dark:border-slate-800 dark:border-l-indigo-400 dark:bg-slate-950/60 dark:text-slate-200"
                    >
                        <p>{{ comment }}</p>
                        <p class="mt-2 text-[11px] text-slate-400">
                            Anonymous student response
                        </p>
                    </li>
                </ul>
            </div>
        </section>
    </div>
</template>
