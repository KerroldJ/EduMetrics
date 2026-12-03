<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    CalendarDays,
    Check,
    CheckCircle2,
    GraduationCap,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import FormErrors from '@/components/FormErrors.vue';
import SchoolPage from '@/components/SchoolPage.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import { index, create } from '@/routes/evaluations';

defineOptions({
    layout: ({ adminView }: { adminView?: boolean }) => ({
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: adminView ? 'Evaluation portals' : 'My Evaluations' },
            {
                title: adminView ? 'Student evaluations' : 'Evaluate teachers',
                href: index(),
            },
        ],
    }),
});
type TeacherEvaluation = {
    period_id: number;
    period: string;
    submitted: boolean;
};
type AssignedTeacher = {
    id: number;
    name: string;
    assignment_id: number;
    evaluations: TeacherEvaluation[];
};
const props = defineProps<{
    adminView: boolean;
    evaluationOpen: boolean;
    nextPeriod: { name: string; opens_at: string; closes_at: string } | null;
    students: { id: number; name: string; school_id: string | null }[];
    selectedStudent: { id: number; name: string } | null;
    strand: { id: number; name: string; code: string } | null;
    enrollment: {
        school_year: string | null;
        grade_level: number | null;
        section: string | null;
    };
    teachers: AssignedTeacher[];
}>();
const missingEnrollment = computed(() =>
    [
        !props.strand ? 'strand' : '',
        !props.enrollment.school_year ? 'school year' : '',
    ].filter(Boolean),
);
const { getInitials } = useInitials();
const selectedPeriods = ref<Partial<Record<number, number>>>({});
const teacherRows = computed(() =>
    props.teachers.map((teacher) => {
        const choices = teacher.evaluations;
        const activeEvaluation =
            choices.find(
                (evaluation) =>
                    evaluation.period_id === selectedPeriods.value[teacher.id],
            ) ??
            (!props.adminView
                ? choices.find((evaluation) => evaluation.submitted)
                : null) ??
            choices[0] ??
            null;
        return {
            ...teacher,
            choices,
            activeEvaluation,
            submitted: activeEvaluation?.submitted ?? false,
        };
    }),
);
const completedTeacherCount = computed(
    () => teacherRows.value.filter((teacher) => teacher.submitted).length,
);
const completionPercent = computed(() =>
    teacherRows.value.length
        ? Math.round(
              (completedTeacherCount.value / teacherRows.value.length) * 100,
          )
        : 0,
);
const selection = useForm({ student_id: props.selectedStudent?.id ?? '' });
function viewStudent() {
    selection.get(index.url(), { preserveState: false, preserveScroll: true });
}
function choosePeriod(teacherId: number, event: Event) {
    selectedPeriods.value[teacherId] = Number(
        (event.target as HTMLSelectElement).value,
    );
}
function scheduleDate(value: string) {
    return new Date(value).toLocaleString('en-PH', {
        timeZone: 'Asia/Manila',
        dateStyle: 'long',
        timeStyle: 'short',
    });
}
</script>
<template>
    <SchoolPage
        :title="
            adminView
                ? 'Student evaluations'
                : evaluationOpen
                  ? 'My teachers'
                  : missingEnrollment.length
                    ? 'Enrollment incomplete'
                    : 'Evaluation is not open yet'
        "
        :description="
            adminView
                ? 'Select a student to view their assigned teachers and preview available questionnaires.'
                : evaluationOpen
                  ? 'Choose a teacher and select Evaluate to open the questionnaire.'
                  : missingEnrollment.length
                    ? 'Your student enrollment needs to be completed before evaluations can appear.'
                    : 'Teacher evaluations will be available during your scheduled evaluation period.'
        "
    >
        <section
            v-if="!adminView && !evaluationOpen"
            class="school-panel mx-auto w-full max-w-2xl"
            role="status"
        >
            <div
                class="flex size-12 items-center justify-center rounded-xl bg-blue-50 text-[#185b94] dark:bg-blue-950 dark:text-blue-300"
            >
                <CalendarDays class="size-6" aria-hidden="true" />
            </div>
            <template v-if="missingEnrollment.length">
                <h2 class="mt-5 text-lg font-semibold">
                    Your enrollment is incomplete
                </h2>
                <p
                    class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400"
                >
                    Your account is missing its
                    {{ missingEnrollment.join(' and ') }}. Contact your school
                    administrator to update your enrollment in User Management
                    so open evaluation periods and assigned teachers can appear.
                </p>
            </template>
            <template v-else-if="nextPeriod">
                <h2 class="mt-5 text-lg font-semibold">
                    {{ nextPeriod.name }}
                </h2>
                <p
                    v-if="enrollment.school_year"
                    class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                >
                    School year {{ enrollment.school_year }}
                </p>
                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-slate-500 dark:text-slate-400">
                            Opens
                        </dt>
                        <dd class="mt-1 font-medium">
                            {{ scheduleDate(nextPeriod.opens_at) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-500 dark:text-slate-400">
                            Closes
                        </dt>
                        <dd class="mt-1 font-medium">
                            {{ scheduleDate(nextPeriod.closes_at) }}
                        </dd>
                    </div>
                </dl>
                <p class="mt-5 text-xs text-slate-500 dark:text-slate-400">
                    All dates and times are in Philippine time (Asia/Manila).
                </p>
                <p class="mt-6 text-sm leading-6">
                    Please return when the evaluation opens to evaluate your
                    assigned teachers.
                </p>
            </template>
            <template v-else>
                <h2 class="mt-5 text-lg font-semibold">
                    Waiting for the evaluation schedule
                </h2>
                <p
                    class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400"
                >
                    There is no upcoming evaluation schedule announced for your
                    school year. Please check back later or contact your school
                    administrator for the opening date.
                </p>
            </template>
        </section>
        <template v-else>
            <form
                v-if="adminView"
                class="school-panel"
                @submit.prevent="viewStudent"
            >
                <FormErrors :errors="selection.errors" />
                <div class="flex flex-wrap items-end gap-3">
                    <div class="min-w-0 flex-1 sm:min-w-64">
                        <label for="preview-student" class="school-label"
                            >Student</label
                        >
                        <select
                            id="preview-student"
                            v-model="selection.student_id"
                            class="school-input"
                            required
                        >
                            <option value="">Choose a student</option>
                            <option
                                v-for="student in students"
                                :key="student.id"
                                :value="student.id"
                            >
                                {{ student.name
                                }}{{
                                    student.school_id
                                        ? ' · ' + student.school_id
                                        : ''
                                }}
                            </option>
                        </select>
                    </div>
                    <Button
                        type="submit"
                        :disabled="
                            !selection.student_id || selection.processing
                        "
                        >View evaluations</Button
                    >
                </div>
                <p class="mt-3 text-sm text-slate-500">
                    Preview only. Evaluations are submitted by students from
                    their own accounts.
                </p>
            </form>
            <p
                v-if="adminView && selectedStudent"
                role="status"
                class="text-sm font-medium"
            >
                Viewing evaluations for {{ selectedStudent.name }}
            </p>
            <section
                v-if="teachers.length"
                class="flex flex-col gap-5"
                aria-label="Assigned teachers"
            >
                <!-- Student enrollment & completion progress bar -->
                <div
                    class="flex flex-col gap-4 rounded-2xl border border-slate-200/85 bg-white px-5 py-4 shadow-2xs sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#102f50]/8 text-[#102f50] dark:bg-blue-950/60 dark:text-blue-300"
                        >
                            <GraduationCap class="size-5" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h2
                                class="text-sm font-semibold text-slate-900 dark:text-slate-100"
                            >
                                Assigned teachers
                            </h2>
                            <p
                                class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                            >
                                <template v-if="strand">
                                    {{ strand.code }}
                                </template>
                                <template v-if="enrollment.grade_level">
                                    · Grade {{ enrollment.grade_level }}
                                </template>
                                <template v-if="enrollment.section">
                                    · Section {{ enrollment.section }}
                                </template>
                                <template v-if="enrollment.school_year">
                                    · {{ enrollment.school_year }}
                                </template>
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex items-center gap-3 sm:min-w-56 sm:justify-end"
                    >
                        <div v-if="!adminView" class="flex-1 sm:max-w-44">
                            <div
                                class="mb-1 flex items-center justify-between text-[11px] font-medium"
                            >
                                <span
                                    class="text-slate-500 dark:text-slate-400"
                                >
                                    Progress
                                </span>
                                <span
                                    class="tabular-nums"
                                    :class="
                                        completionPercent === 100
                                            ? 'text-emerald-600 dark:text-emerald-400'
                                            : 'text-[#185b94] dark:text-blue-300'
                                    "
                                >
                                    {{ completedTeacherCount }} /
                                    {{ teacherRows.length }} evaluated
                                </span>
                            </div>
                            <div
                                class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                            >
                                <div
                                    class="h-full rounded-full transition-all duration-300"
                                    :class="
                                        completionPercent === 100
                                            ? 'bg-emerald-500'
                                            : 'bg-[#185b94] dark:bg-blue-400'
                                    "
                                    :style="{ width: `${completionPercent}%` }"
                                />
                            </div>
                        </div>
                        <span
                            v-else
                            class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                        >
                            {{ teachers.length }}
                            {{ teachers.length === 1 ? 'teacher' : 'teachers' }}
                        </span>
                    </div>
                </div>

                <!-- Teacher Cards Grid -->
                <div
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <article
                        v-for="teacher in teacherRows"
                        :key="teacher.id"
                        class="group flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200/85 bg-white shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-[#185b94]/35 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-blue-500/40"
                    >
                        <!-- Top status accent rail -->
                        <div
                            class="h-1 w-full"
                            :class="
                                teacher.submitted
                                    ? 'bg-emerald-500'
                                    : teacher.activeEvaluation
                                      ? 'bg-[#185b94] dark:bg-blue-500'
                                      : 'bg-slate-300 dark:bg-slate-700'
                            "
                            aria-hidden="true"
                        />

                        <!-- Card Header -->
                        <div
                            class="flex items-start justify-between gap-3 px-5 pt-5 pb-4"
                        >
                            <div class="flex min-w-0 items-center gap-3.5">
                                <Avatar
                                    class="size-12 shrink-0 rounded-xl border border-slate-200/90 shadow-2xs dark:border-slate-700"
                                    aria-hidden="true"
                                >
                                    <AvatarFallback
                                        class="rounded-xl text-sm font-semibold"
                                        :class="
                                            teacher.submitted
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                                : 'bg-[#f0f5fb] text-[#102f50] dark:bg-blue-950 dark:text-blue-200'
                                        "
                                    >
                                        {{ getInitials(teacher.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="min-w-0">
                                    <h3
                                        class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100"
                                        :title="teacher.name"
                                    >
                                        {{ teacher.name }}
                                    </h3>
                                    <p
                                        class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        {{
                                            strand
                                                ? strand.code + ' Faculty'
                                                : 'Assigned Faculty'
                                        }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-medium"
                                :class="
                                    teacher.submitted
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : teacher.activeEvaluation
                                          ? 'bg-blue-50 text-[#185b94] dark:bg-blue-950/60 dark:text-blue-300'
                                          : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'
                                "
                            >
                                <CheckCircle2
                                    v-if="teacher.submitted"
                                    class="size-3"
                                    aria-hidden="true"
                                />
                                <span
                                    v-else-if="teacher.activeEvaluation"
                                    class="size-1.5 rounded-full bg-[#185b94] dark:bg-blue-400"
                                    aria-hidden="true"
                                />
                                {{
                                    teacher.submitted
                                        ? 'Evaluated'
                                        : teacher.activeEvaluation
                                          ? 'Ready'
                                          : 'Closed'
                                }}
                            </span>
                        </div>

                        <!-- Period Details / Selector -->
                        <div class="flex flex-1 flex-col px-5 pb-4">
                            <div
                                class="rounded-xl border border-slate-100 bg-slate-50/75 px-3.5 py-3 dark:border-slate-800 dark:bg-slate-950/50"
                            >
                                <div v-if="teacher.choices.length > 1">
                                    <label
                                        :for="'period-' + teacher.id"
                                        class="mb-1.5 block text-[11px] font-medium text-slate-500 dark:text-slate-400"
                                    >
                                        Evaluation period
                                    </label>
                                    <select
                                        :id="'period-' + teacher.id"
                                        :value="
                                            teacher.activeEvaluation?.period_id
                                        "
                                        class="school-input h-9 text-xs"
                                        @change="
                                            choosePeriod(teacher.id, $event)
                                        "
                                    >
                                        <option
                                            v-for="evaluation in teacher.choices"
                                            :key="evaluation.period_id"
                                            :value="evaluation.period_id"
                                        >
                                            {{ evaluation.period }}
                                            {{
                                                evaluation.submitted
                                                    ? ' · Evaluated'
                                                    : ''
                                            }}
                                        </option>
                                    </select>
                                </div>
                                <div
                                    v-else
                                    class="flex items-center justify-between gap-2 text-xs"
                                >
                                    <span
                                        class="flex min-w-0 items-center gap-1.5 text-slate-600 dark:text-slate-300"
                                    >
                                        <CalendarDays
                                            class="size-3.5 shrink-0 text-slate-400"
                                            aria-hidden="true"
                                        />
                                        <span class="truncate font-medium">
                                            {{
                                                teacher.activeEvaluation
                                                    ?.period ??
                                                'No open evaluation period'
                                            }}
                                        </span>
                                    </span>
                                    <span
                                        v-if="teacher.activeEvaluation"
                                        class="shrink-0 text-[11px] text-slate-400"
                                    >
                                        {{
                                            teacher.submitted
                                                ? 'Completed'
                                                : adminView
                                                  ? 'Preview'
                                                  : 'Open now'
                                        }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Card Action Footer -->
                        <div
                            class="border-t border-slate-100 bg-slate-50/50 px-5 py-3.5 dark:border-slate-800 dark:bg-slate-950/30"
                        >
                            <Button
                                v-if="
                                    teacher.activeEvaluation &&
                                    (adminView || !teacher.submitted)
                                "
                                as-child
                                class="h-10 w-full justify-between rounded-xl bg-[#102f50] px-4 text-xs font-medium text-white transition-colors hover:bg-[#185b94] dark:bg-blue-600 dark:hover:bg-blue-500"
                            >
                                <Link
                                    :aria-label="
                                        (adminView
                                            ? 'Preview evaluation for '
                                            : 'Evaluate ') + teacher.name
                                    "
                                    :href="
                                        create(
                                            {
                                                period: teacher.activeEvaluation
                                                    .period_id,
                                                assignment:
                                                    teacher.assignment_id,
                                            },
                                            {
                                                query: adminView
                                                    ? {
                                                          student_id:
                                                              selectedStudent?.id,
                                                      }
                                                    : {},
                                            },
                                        )
                                    "
                                >
                                    <span>{{
                                        adminView
                                            ? 'Preview questionnaire'
                                            : 'Evaluate teacher'
                                    }}</span>
                                    <ArrowUpRight
                                        class="size-4 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                        aria-hidden="true"
                                    />
                                </Link>
                            </Button>
                            <Button
                                v-else
                                variant="outline"
                                class="h-10 w-full rounded-xl text-xs font-medium"
                                :class="
                                    teacher.submitted
                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700 disabled:opacity-100 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : ''
                                "
                                disabled
                            >
                                <Check
                                    v-if="teacher.submitted"
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                {{
                                    teacher.submitted
                                        ? 'Evaluation submitted'
                                        : adminView
                                          ? 'Preview questionnaire'
                                          : 'Unavailable'
                                }}
                            </Button>
                        </div>
                    </article>
                </div>

                <p
                    v-if="!adminView"
                    class="text-xs leading-5 text-slate-500 dark:text-slate-400"
                >
                    You can submit one evaluation per teacher in each evaluation
                    period. All responses remain anonymous.
                </p>
            </section>
            <section v-if="adminView && !selectedStudent" class="school-panel">
                <h2 class="font-semibold">Choose a student to begin</h2>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    The preview uses the student’s recorded enrollment to show
                    their assigned teachers.
                </p>
            </section>
            <section v-else-if="!teachers.length" class="school-panel">
                <h2 class="font-semibold">
                    {{
                        missingEnrollment.length
                            ? 'Enrollment incomplete'
                            : 'No teachers assigned'
                    }}
                </h2>
                <p
                    v-if="missingEnrollment.length"
                    class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400"
                >
                    {{
                        adminView
                            ? 'This student’s enrollment is missing its'
                            : 'Your enrollment is missing its'
                    }}
                    {{ missingEnrollment.join(' and ') }}.
                    {{
                        adminView
                            ? 'Update the student’s enrollment in User Management to show their assigned teachers.'
                            : 'Contact your school administrator to update it before you evaluate teachers.'
                    }}
                </p>
                <p
                    v-else
                    class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400"
                >
                    {{
                        adminView
                            ? 'No active teachers match this student’s enrollment. Check their teacher assignments.'
                            : 'No teachers have been assigned to your enrollment yet. Contact your school administrator.'
                    }}
                </p>
            </section>
        </template>
    </SchoolPage>
</template>
