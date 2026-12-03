<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowUpRight,
    BookOpen,
    Building2,
    GraduationCap,
    Hash,
    LayoutGrid,
    List,
    Search,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import EvaluationResults from '@/components/EvaluationResults.vue';
import SchoolPage from '@/components/SchoolPage.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import { index } from '@/routes/results';
import type { Results } from '@/types/school';

defineOptions({
    layout: ({ adminView }: { adminView?: boolean }) => ({
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: adminView ? 'Evaluation Result' : 'My Evaluations' },
            {
                title: adminView ? 'Evaluation Result' : 'My results',
                href: index(),
            },
        ],
    }),
});

type TeacherProfile = {
    id: number;
    name: string;
    school_id: string | null;
    avatar: string | null;
    evaluated_students_count: number;
    assignments: {
        id: number;
        strand: { code: string; name: string };
        school_year: string;
        grade_level: number | null;
        section: string | null;
    }[];
};

const props = defineProps<{
    adminView: boolean;
    teachers: TeacherProfile[];
    selectedTeacher: { id: number; name: string; avatar: string | null } | null;
    results: Results[];
}>();

const { getInitials } = useInitials();
const search = ref('');
const strandFilter = ref<string>('all');
const viewMode = ref<'cards' | 'table'>('cards');

const strandOptions = computed(() => {
    const counts = new Map<string, number>();
    let unassignedCount = 0;

    for (const teacher of props.teachers) {
        if (teacher.assignments.length === 0) {
            unassignedCount++;
            continue;
        }
        const uniqueCodes = new Set(
            teacher.assignments.map((item) => item.strand.code),
        );
        for (const code of uniqueCodes) {
            counts.set(code, (counts.get(code) ?? 0) + 1);
        }
    }

    const sorted = Array.from(counts.entries())
        .sort(([a], [b]) => a.localeCompare(b))
        .map(([code, count]) => ({ value: code, label: code, count }));

    if (unassignedCount > 0) {
        sorted.push({
            value: '__unassigned__',
            label: 'Unassigned',
            count: unassignedCount,
        });
    }

    return sorted;
});

const assignedTeacherCount = computed(
    () => props.teachers.filter((t) => t.assignments.length > 0).length,
);

const activeStrandCount = computed(
    () =>
        strandOptions.value.filter((item) => item.value !== '__unassigned__')
            .length,
);

const filteredTeachers = computed(() => {
    const query = search.value.trim().toLocaleLowerCase();

    return props.teachers.filter((teacher) => {
        const matchesStrand =
            strandFilter.value === 'all'
                ? true
                : strandFilter.value === '__unassigned__'
                  ? teacher.assignments.length === 0
                  : teacher.assignments.some(
                        (a) => a.strand.code === strandFilter.value,
                    );

        if (!matchesStrand) return false;
        if (!query) return true;

        return [
            teacher.name,
            teacher.school_id ?? '',
            ...teacher.assignments.flatMap((a) => [
                a.strand.code,
                a.strand.name,
                a.section ?? '',
                a.school_year,
            ]),
        ].some((value) => value.toLocaleLowerCase().includes(query));
    });
});

function strandAccent(code: string | null) {
    switch (code?.toUpperCase()) {
        case 'STEM':
            return {
                rail: 'bg-[#185b94]',
                badge: 'border-blue-200/80 bg-blue-50 text-[#185b94] dark:border-blue-800/60 dark:bg-blue-950/60 dark:text-blue-300',
            };
        case 'HUMSS':
            return {
                rail: 'bg-[#5856d6]',
                badge: 'border-indigo-200/80 bg-indigo-50 text-[#4c4ac4] dark:border-indigo-800/60 dark:bg-indigo-950/60 dark:text-indigo-300',
            };
        case 'ABM':
            return {
                rail: 'bg-emerald-600',
                badge: 'border-emerald-200/80 bg-emerald-50 text-emerald-700 dark:border-emerald-800/60 dark:bg-emerald-950/60 dark:text-emerald-300',
            };
        case 'TVL':
            return {
                rail: 'bg-amber-500',
                badge: 'border-amber-200/80 bg-amber-50 text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/60 dark:text-amber-300',
            };
        default:
            return {
                rail: 'bg-slate-300 dark:bg-slate-700',
                badge: 'border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300',
            };
    }
}

function primaryStrandCode(teacher: TeacherProfile): string | null {
    return teacher.assignments[0]?.strand.code ?? null;
}

function resetFilters() {
    search.value = '';
    strandFilter.value = 'all';
}

function print() {
    window.print();
}
</script>

<template>
    <SchoolPage
        :title="
            adminView ? 'Evaluation results directory' : 'My evaluation results'
        "
        :description="
            adminView
                ? 'Faculty roster and released evaluation records organized by academic strand and section.'
                : 'Your released evaluation summaries and anonymous student feedback.'
        "
    >
        <template #actions>
            <Button
                v-if="adminView && selectedTeacher"
                as-child
                variant="outline"
                class="screen-only"
            >
                <Link :href="index()">
                    <ArrowLeft aria-hidden="true" /> Back to directory
                </Link>
            </Button>
            <Button
                v-if="results.length"
                variant="outline"
                class="screen-only"
                @click="print"
                >Print results</Button
            >
        </template>

        <!-- ERP FACULTY DIRECTORY VIEW -->
        <section
            v-if="adminView && !selectedTeacher"
            class="screen-only flex flex-col gap-5"
            aria-label="Faculty evaluation directory"
        >
            <!-- ERP KPI Strip -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div
                    class="flex items-center gap-3.5 rounded-2xl border border-slate-200/80 bg-white px-4 py-3.5 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
                >
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#102f50]/8 text-[#102f50] dark:bg-blue-950/60 dark:text-blue-300"
                    >
                        <Users class="size-5" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="text-[11px] font-medium tracking-wider text-slate-400 uppercase"
                        >
                            Total faculty
                        </p>
                        <p
                            class="text-xl font-semibold text-slate-900 tabular-nums dark:text-white"
                        >
                            {{ teachers.length }}
                        </p>
                    </div>
                </div>

                <div
                    class="flex items-center gap-3.5 rounded-2xl border border-slate-200/80 bg-white px-4 py-3.5 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
                >
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        <BookOpen class="size-5" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="text-[11px] font-medium tracking-wider text-slate-400 uppercase"
                        >
                            Active assignments
                        </p>
                        <p
                            class="text-xl font-semibold text-slate-900 tabular-nums dark:text-white"
                        >
                            {{ assignedTeacherCount }}
                            <span class="text-xs font-normal text-slate-400">
                                / {{ teachers.length }} assigned
                            </span>
                        </p>
                    </div>
                </div>

                <div
                    class="flex items-center gap-3.5 rounded-2xl border border-slate-200/80 bg-white px-4 py-3.5 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
                >
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-[#5457c9] dark:bg-indigo-950/60 dark:text-indigo-300"
                    >
                        <Building2 class="size-5" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="text-[11px] font-medium tracking-wider text-slate-400 uppercase"
                        >
                            Academic strands
                        </p>
                        <p
                            class="text-xl font-semibold text-slate-900 tabular-nums dark:text-white"
                        >
                            {{ activeStrandCount }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- ERP Command & Filter Bar -->
            <div
                class="flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div
                    class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
                >
                    <!-- Strand Filter Chips -->
                    <div
                        class="flex flex-wrap items-center gap-1.5"
                        role="group"
                        aria-label="Filter by academic strand"
                    >
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                strandFilter === 'all'
                                    ? 'bg-[#102f50] text-white shadow-2xs dark:bg-slate-100 dark:text-slate-900'
                                    : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/70 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
                            "
                            @click="strandFilter = 'all'"
                        >
                            All faculty
                            <span
                                class="py-0.2 rounded px-1.5 text-[10px] tabular-nums"
                                :class="
                                    strandFilter === 'all'
                                        ? 'bg-white/15 text-white dark:bg-slate-900/15 dark:text-slate-900'
                                        : 'bg-white/80 text-slate-500 dark:bg-slate-900/70 dark:text-slate-400'
                                "
                            >
                                {{ teachers.length }}
                            </span>
                        </button>

                        <button
                            v-for="option in strandOptions"
                            :key="option.value"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                strandFilter === option.value
                                    ? 'bg-[#102f50] text-white shadow-2xs dark:bg-slate-100 dark:text-slate-900'
                                    : 'bg-slate-100/80 text-slate-600 hover:bg-slate-200/70 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
                            "
                            @click="strandFilter = option.value"
                        >
                            {{ option.label }}
                            <span
                                class="py-0.2 rounded px-1.5 text-[10px] tabular-nums"
                                :class="
                                    strandFilter === option.value
                                        ? 'bg-white/15 text-white dark:bg-slate-900/15 dark:text-slate-900'
                                        : 'bg-white/80 text-slate-500 dark:bg-slate-900/70 dark:text-slate-400'
                                "
                            >
                                {{ option.count }}
                            </span>
                        </button>
                    </div>

                    <!-- Search + View Switcher -->
                    <div class="flex items-center gap-2">
                        <div
                            v-if="teachers.length"
                            class="relative flex-1 sm:w-72 sm:flex-initial"
                        >
                            <label for="teacher-search" class="sr-only">
                                Search teachers by name, ID, or section
                            </label>
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                aria-hidden="true"
                            />
                            <Input
                                id="teacher-search"
                                v-model="search"
                                type="search"
                                placeholder="Search name, ID, or section…"
                                class="h-9 rounded-lg border-slate-200 bg-slate-50/70 pl-9 text-xs dark:border-slate-700 dark:bg-slate-950"
                            />
                        </div>

                        <div
                            class="inline-flex shrink-0 items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-700 dark:bg-slate-950"
                            role="group"
                            aria-label="Directory layout"
                        >
                            <button
                                type="button"
                                class="flex size-8 items-center justify-center rounded-md transition-colors"
                                :class="
                                    viewMode === 'cards'
                                        ? 'bg-white text-[#102f50] shadow-2xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'
                                "
                                aria-label="Dossier card view"
                                @click="viewMode = 'cards'"
                            >
                                <LayoutGrid class="size-4" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                class="flex size-8 items-center justify-center rounded-md transition-colors"
                                :class="
                                    viewMode === 'table'
                                        ? 'bg-white text-[#102f50] shadow-2xs dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'
                                "
                                aria-label="Roster table view"
                                @click="viewMode = 'table'"
                            >
                                <List class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ERP DOSSIER CARDS VIEW -->
            <div
                v-if="filteredTeachers.length && viewMode === 'cards'"
                class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3"
            >
                <article
                    v-for="teacher in filteredTeachers"
                    :key="teacher.id"
                    class="group relative flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200/85 bg-white shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#185b94]/35 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-blue-500/40"
                >
                    <!-- Strand color-coded top ERP rail -->
                    <div
                        :class="[
                            'h-1 w-full',
                            strandAccent(primaryStrandCode(teacher)).rail,
                        ]"
                        aria-hidden="true"
                    />

                    <!-- Dossier Identity Header -->
                    <div
                        class="flex items-start justify-between gap-3 px-5 pt-4 pb-3.5"
                    >
                        <div class="flex min-w-0 items-center gap-3.5">
                            <Avatar
                                class="size-12 shrink-0 rounded-xl border border-slate-200/90 shadow-2xs dark:border-slate-700"
                                aria-hidden="true"
                            >
                                <AvatarImage
                                    v-if="teacher.avatar"
                                    :src="teacher.avatar"
                                    alt=""
                                    class="object-cover"
                                />
                                <AvatarFallback
                                    class="rounded-xl bg-[#f0f5fb] text-sm font-semibold text-[#102f50] dark:bg-blue-950 dark:text-blue-200"
                                >
                                    {{ getInitials(teacher.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <div class="min-w-0">
                                <h2
                                    class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100"
                                    :title="teacher.name"
                                >
                                    {{ teacher.name }}
                                </h2>
                                <p
                                    class="mt-1 inline-flex items-center gap-1 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                >
                                    <Hash
                                        class="size-2.5 text-slate-400"
                                        aria-hidden="true"
                                    />
                                    {{ teacher.school_id || 'UNASSIGNED' }}
                                </p>
                            </div>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium"
                            :class="
                                teacher.assignments.length
                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'
                            "
                        >
                            <span
                                class="size-1.5 rounded-full"
                                :class="
                                    teacher.assignments.length
                                        ? 'bg-emerald-500'
                                        : 'bg-slate-400'
                                "
                                aria-hidden="true"
                            />
                            {{
                                teacher.assignments.length
                                    ? 'Active'
                                    : 'Unassigned'
                            }}
                        </span>
                    </div>

                    <!-- ERP Assignment Ledger -->
                    <div class="flex flex-1 flex-col px-5 pb-4">
                        <div
                            v-if="teacher.assignments.length"
                            class="divide-y divide-slate-100 rounded-xl border border-slate-100 bg-slate-50/70 dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-950/50"
                        >
                            <div
                                v-for="assignment in teacher.assignments"
                                :key="assignment.id"
                                class="flex items-center justify-between gap-2 px-3 py-2 text-xs"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <span
                                        :title="assignment.strand.name"
                                        :class="[
                                            'inline-flex shrink-0 rounded-md border px-1.5 py-0.5 text-[10px] font-semibold tracking-wide',
                                            strandAccent(assignment.strand.code)
                                                .badge,
                                        ]"
                                    >
                                        {{ assignment.strand.code }}
                                    </span>
                                    <span
                                        class="truncate font-medium text-slate-700 dark:text-slate-200"
                                    >
                                        {{
                                            assignment.section
                                                ? 'Section ' +
                                                  assignment.section
                                                : 'All sections'
                                        }}
                                    </span>
                                </div>
                                <span
                                    class="shrink-0 text-[11px] text-slate-400 tabular-nums"
                                >
                                    {{
                                        assignment.grade_level
                                            ? 'G' + assignment.grade_level
                                            : 'G11–12'
                                    }}
                                    · {{ assignment.school_year }}
                                </span>
                            </div>
                        </div>

                        <div
                            v-else
                            class="flex flex-1 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-3 py-4 text-xs text-slate-400 dark:border-slate-800 dark:bg-slate-950/40"
                        >
                            No active teaching assignments
                        </div>
                    </div>

                    <!-- ERP Action Footer -->
                    <div
                        class="flex items-center justify-between border-t border-slate-100 bg-slate-50/50 px-5 py-3 dark:border-slate-800 dark:bg-slate-950/30"
                    >
                        <span
                            class="inline-flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400"
                        >
                            <GraduationCap
                                class="size-3.5 text-slate-400"
                                aria-hidden="true"
                            />
                            {{
                                teacher.assignments.length
                                    ? teacher.assignments.length +
                                      (teacher.assignments.length === 1
                                          ? ' class assigned'
                                          : ' classes assigned')
                                    : 'Pending load'
                            }}
                        </span>

                        <Link
                            :href="index({ query: { teacher_id: teacher.id } })"
                            :aria-label="'View results for ' + teacher.name"
                            class="inline-flex items-center gap-1 rounded-lg bg-[#102f50] px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-[#185b94] focus-visible:ring-2 focus-visible:ring-[#185b94] focus-visible:outline-none dark:bg-blue-600 dark:hover:bg-blue-500"
                        >
                            View results
                            <ArrowUpRight
                                class="size-3.5 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                aria-hidden="true"
                            />
                        </Link>
                    </div>
                </article>
            </div>

            <!-- ERP ROSTER TABLE VIEW -->
            <div
                v-else-if="filteredTeachers.length && viewMode === 'table'"
                class="overflow-hidden rounded-2xl border border-slate-200/85 bg-white shadow-2xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="overflow-x-auto">
                    <table class="school-table">
                        <thead>
                            <tr>
                                <th scope="col">Faculty</th>
                                <th scope="col">Faculty ID</th>
                                <th scope="col">Assignments</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="teacher in filteredTeachers"
                                :key="teacher.id"
                                class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/50 [&>td]:align-middle"
                            >
                                <td>
                                    <div class="flex items-center gap-3">
                                        <Avatar
                                            class="size-9 shrink-0 rounded-lg border border-slate-200 dark:border-slate-700"
                                            aria-hidden="true"
                                        >
                                            <AvatarImage
                                                v-if="teacher.avatar"
                                                :src="teacher.avatar"
                                                alt=""
                                                class="object-cover"
                                            />
                                            <AvatarFallback
                                                class="rounded-lg bg-[#f0f5fb] text-xs font-semibold text-[#102f50] dark:bg-blue-950 dark:text-blue-200"
                                            >
                                                {{ getInitials(teacher.name) }}
                                            </AvatarFallback>
                                        </Avatar>
                                        <span
                                            class="font-semibold text-slate-900 dark:text-slate-100"
                                        >
                                            {{ teacher.name }}
                                        </span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span
                                        class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                    >
                                        {{ teacher.school_id || 'UNASSIGNED' }}
                                    </span>
                                </td>
                                <td>
                                    <div
                                        v-if="teacher.assignments.length"
                                        class="flex flex-wrap gap-1.5"
                                    >
                                        <span
                                            v-for="assignment in teacher.assignments"
                                            :key="assignment.id"
                                            :title="assignment.strand.name"
                                            :class="[
                                                'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-medium',
                                                strandAccent(
                                                    assignment.strand.code,
                                                ).badge,
                                            ]"
                                        >
                                            {{ assignment.strand.code }} ·
                                            {{
                                                assignment.section
                                                    ? 'Sec. ' +
                                                      assignment.section
                                                    : 'All'
                                            }}
                                            <span class="opacity-70">
                                                ({{ assignment.school_year }})
                                            </span>
                                        </span>
                                    </div>
                                    <span v-else class="text-xs text-slate-400">
                                        No active assignments
                                    </span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                                        :class="
                                            teacher.assignments.length
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'
                                        "
                                    >
                                        <span
                                            class="size-1.5 rounded-full"
                                            :class="
                                                teacher.assignments.length
                                                    ? 'bg-emerald-500'
                                                    : 'bg-slate-400'
                                            "
                                        />
                                        {{
                                            teacher.assignments.length
                                                ? 'Active'
                                                : 'Unassigned'
                                        }}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <Link
                                        :href="
                                            index({
                                                query: {
                                                    teacher_id: teacher.id,
                                                },
                                            })
                                        "
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:border-[#185b94] hover:text-[#185b94] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-blue-400 dark:hover:text-blue-300"
                                    >
                                        View results
                                        <ArrowUpRight
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Empty state -->
            <div
                v-else
                class="rounded-2xl border border-slate-200/85 bg-white py-12 text-center shadow-2xs dark:border-slate-800 dark:bg-slate-900"
            >
                <Users
                    class="mx-auto size-9 text-slate-300 dark:text-slate-600"
                    aria-hidden="true"
                />
                <h2 class="mt-3 font-semibold">
                    {{
                        teachers.length
                            ? 'No faculty match your filters'
                            : 'No teacher profiles yet'
                    }}
                </h2>
                <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">
                    {{
                        teachers.length
                            ? 'Try a different search term or strand filter.'
                            : 'Teacher profiles appear when teacher accounts are created.'
                    }}
                </p>
                <Button
                    v-if="search || strandFilter !== 'all'"
                    variant="outline"
                    size="sm"
                    class="mt-4"
                    @click="resetFilters"
                >
                    Reset filters
                </Button>
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400"
            >
                <p role="status">
                    Showing {{ filteredTeachers.length }} of
                    {{ teachers.length }} faculty records
                </p>
                <p>
                    Profiles open the released evaluation summaries available to
                    each teacher.
                </p>
            </div>
        </section>

        <!-- SELECTED TEACHER DOSSIER HEADER -->
        <section
            v-if="adminView && selectedTeacher"
            class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200/85 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
            aria-label="Selected teacher"
        >
            <div class="flex min-w-0 items-center gap-3.5">
                <Avatar
                    class="size-12 shrink-0 rounded-xl border border-slate-200 dark:border-slate-700"
                    aria-hidden="true"
                >
                    <AvatarImage
                        v-if="selectedTeacher.avatar"
                        :src="selectedTeacher.avatar"
                        alt=""
                        class="object-cover"
                    />
                    <AvatarFallback
                        class="rounded-xl bg-[#f0f5fb] font-semibold text-[#102f50] dark:bg-blue-950 dark:text-blue-200"
                    >
                        {{ getInitials(selectedTeacher.name) }}
                    </AvatarFallback>
                </Avatar>
                <div class="min-w-0">
                    <h2
                        class="text-base font-semibold wrap-break-word text-slate-900 dark:text-slate-100"
                    >
                        {{ selectedTeacher.name }}
                    </h2>
                    <p
                        class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                    >
                        Released faculty evaluation record
                    </p>
                </div>
            </div>
            <span
                class="hidden rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-[#185b94] sm:inline-flex dark:bg-blue-950 dark:text-blue-300"
            >
                Faculty Dossier
            </span>
        </section>

        <EvaluationResults :results="results" />

        <section
            v-if="(!adminView || selectedTeacher) && !results.length"
            class="rounded-2xl border border-slate-200/85 bg-white p-6 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
        >
            <h2 class="font-semibold">No released results available</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
                Results appear here once an evaluation period with student
                submissions has been closed and released.
            </p>
        </section>
    </SchoolPage>
</template>
