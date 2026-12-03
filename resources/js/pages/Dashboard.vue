<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DashboardAnalytics from '@/components/DashboardAnalytics.vue';
import SchoolPage from '@/components/SchoolPage.vue';
import TeacherDashboard from '@/components/TeacherDashboard.vue';
import { Button } from '@/components/ui/button';
import { useSchoolNavigation } from '@/composables/useSchoolNavigation';
import { dashboard } from '@/routes';
import { index as assignments } from '@/routes/assignments';
import { index as evaluations } from '@/routes/evaluations';
import { index as forms } from '@/routes/forms';
import { index as periods } from '@/routes/periods';
import { edit } from '@/routes/profile';
import { index as reports } from '@/routes/reports';
import { index as results } from '@/routes/results';
import { index as strands } from '@/routes/strands';
import type {
    DashboardAnalytics as Analytics,
    DashboardFilters,
    DashboardOverview,
    DashboardPeriod,
    TeacherDashboardData,
} from '@/types/dashboard';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const props = defineProps<{
    audience: 'admin' | 'teacher' | 'student' | 'member';
    roleLabel: string;
    overview: DashboardOverview | null;
    activity: Record<string, number>;
    analytics: Analytics | null;
    teacherDashboard: TeacherDashboardData | null;
    evaluationPeriods: DashboardPeriod[];
    filters: DashboardFilters;
}>();

const page = usePage();
const navigation = useSchoolNavigation();
const searchQuery = ref('');

const modules = computed(() =>
    navigation.value.filter((item) => item.title !== 'Dashboard'),
);

const stats = computed(() =>
    props.audience === 'student'
        ? [
              {
                  label: 'Evaluations to complete',
                  value: props.activity.pendingCount,
              },
              {
                  label: 'Evaluations submitted',
                  value: props.activity.submittedCount,
              },
          ]
        : [],
);

const preparation = computed(() => [
    { title: 'Strands', count: props.activity.strandCount, url: strands() },
    {
        title: 'Teacher assignments',
        count: props.activity.assignmentCount,
        url: assignments(),
    },
    {
        title: 'Evaluation templates',
        count: props.activity.formCount,
        url: forms(),
    },
    {
        title: 'Open periods',
        count: props.activity.openPeriodCount,
        url: periods(),
    },
]);

const filteredAccounts = computed(() => {
    const accounts = props.overview?.recentAccounts ?? [];
    const query = searchQuery.value.trim().toLowerCase();
    if (!query) return accounts;

    return accounts.filter(
        (account) =>
            account.name.toLowerCase().includes(query) ||
            account.email.toLowerCase().includes(query) ||
            account.roles.some((role) => role.toLowerCase().includes(query)),
    );
});

const action = computed(() =>
    props.audience === 'admin'
        ? { title: 'Review evaluation reports', href: reports() }
        : props.audience === 'student'
          ? { title: 'Evaluate your teachers', href: evaluations() }
          : props.audience === 'teacher'
            ? { title: 'View my results', href: results() }
            : null,
);
</script>

<template>
    <SchoolPage
        :title="
            audience === 'admin'
                ? 'School overview'
                : audience === 'student'
                  ? 'Your evaluations'
                  : audience === 'teacher'
                    ? 'Your teaching feedback'
                    : 'Welcome to EduMetric'
        "
        :description="
            audience === 'admin'
                ? 'Track student participation, evaluation cadence, and teacher submissions across your school.'
                : audience === 'teacher'
                  ? 'Monitor your released teaching scores, criteria highlights, and evaluation schedule.'
                  : 'Teacher performance evaluation for your school community.'
        "
    >
        <template
            v-if="audience !== 'admin' && audience !== 'teacher'"
            #actions
        >
            <Button variant="outline" as-child>
                <Link :href="edit()">Account settings</Link>
            </Button>
        </template>

        <DashboardAnalytics
            v-if="audience === 'admin'"
            v-model:search="searchQuery"
            :analytics="analytics"
            :periods="evaluationPeriods"
            :filters="filters"
            :overview="overview"
            :activity="activity"
        />

        <TeacherDashboard
            v-else-if="audience === 'teacher' && teacherDashboard"
            :user-name="page.props.auth.user.name"
            :role-label="roleLabel"
            :data="teacherDashboard"
        />

        <template v-else>
            <section
                class="flex flex-wrap items-center justify-between gap-5 rounded-3xl bg-gradient-to-br from-[#102f50] via-[#1c4076] to-[#4f54c8] p-6 text-white shadow-lg shadow-indigo-950/15 sm:p-8"
            >
                <div>
                    <p class="text-sm text-indigo-100">{{ roleLabel }}</p>
                    <h2 class="mt-2 text-2xl font-semibold">
                        Welcome back, {{ page.props.auth.user.name }}
                    </h2>
                    <p
                        class="mt-3 max-w-2xl text-sm leading-6 text-indigo-100/85"
                    >
                        {{
                            audience === 'student'
                                ? 'Review your assigned teachers and complete each evaluation before its deadline.'
                                : 'Contact the school administrator to have your role and school enrollment confirmed.'
                        }}
                    </p>
                </div>
                <Button
                    v-if="action"
                    as-child
                    class="rounded-full bg-white text-[#102f50] hover:bg-indigo-50"
                >
                    <Link :href="action.href">{{ action.title }}</Link>
                </Button>
            </section>

            <div
                v-if="stats.length"
                class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
            >
                <section
                    v-for="stat in stats"
                    :key="stat.label"
                    class="rounded-3xl bg-white p-5 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
                >
                    <h2 class="text-sm text-slate-500">{{ stat.label }}</h2>
                    <p class="mt-3 text-3xl font-semibold tabular-nums">
                        {{ (stat.value ?? 0).toLocaleString() }}
                    </p>
                </section>
            </div>

            <section
                v-if="modules.length"
                class="rounded-3xl bg-white p-6 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
            >
                <h2 class="font-semibold">Your workspace</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="item in modules"
                        :key="item.title"
                        :href="item.href"
                        class="flex items-center gap-3 rounded-2xl border border-indigo-100/80 px-4 py-4 text-sm font-medium transition-colors hover:border-[#5856d6]/40 hover:bg-[#f4f5fe] focus-visible:ring-2 focus-visible:ring-[#5856d6] focus-visible:outline-none dark:border-slate-700 dark:hover:bg-slate-800"
                    >
                        <component
                            :is="item.icon"
                            class="size-5 text-[#5856d6] dark:text-indigo-300"
                            aria-hidden="true"
                        />
                        {{ item.title }}
                    </Link>
                </div>
            </section>
        </template>

        <div
            v-if="overview"
            class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(280px,1fr)]"
        >
            <section
                class="min-w-0 rounded-3xl bg-white p-6 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2
                        class="font-semibold text-slate-800 dark:text-slate-100"
                    >
                        Recent school accounts
                    </h2>
                    <p class="text-xs text-slate-500">
                        {{ overview.accountCount }} accounts ·
                        {{ overview.verifiedCount }} verified emails
                    </p>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="school-table">
                        <thead>
                            <tr>
                                <th>Account</th>
                                <th>Role</th>
                                <th>Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="account in filteredAccounts"
                                :key="account.id"
                            >
                                <td>
                                    <span
                                        class="font-medium text-slate-800 dark:text-slate-100"
                                    >
                                        {{ account.name }}
                                    </span>
                                    <p class="mt-0.5 text-xs text-slate-400">
                                        {{ account.email }}
                                    </p>
                                </td>
                                <td>
                                    <span
                                        class="inline-flex rounded-full bg-[#f1f3fc] px-2.5 py-0.5 text-xs font-medium text-[#5457c9] dark:bg-indigo-950 dark:text-indigo-300"
                                    >
                                        {{
                                            account.roles.join(', ') ||
                                            'Unassigned'
                                        }}
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="inline-flex items-center gap-1.5 text-xs font-medium"
                                        :class="
                                            account.verified
                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                : 'text-[#ee8b60] dark:text-orange-300'
                                        "
                                    >
                                        <span
                                            class="size-1.5 rounded-full"
                                            :class="
                                                account.verified
                                                    ? 'bg-emerald-500'
                                                    : 'bg-[#ee8b60]'
                                            "
                                        />
                                        {{
                                            account.verified
                                                ? 'Verified'
                                                : 'Unverified'
                                        }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="!filteredAccounts.length">
                                <td
                                    colspan="3"
                                    class="py-6 text-center text-xs text-slate-400"
                                >
                                    No recent accounts match your search.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section
                class="rounded-3xl bg-white p-6 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
            >
                <h2 class="font-semibold text-slate-800 dark:text-slate-100">
                    Evaluation preparation
                </h2>
                <p class="mt-1.5 text-sm text-slate-500">
                    Complete each part before opening a period.
                </p>
                <ul
                    class="mt-4 divide-y divide-indigo-50 dark:divide-slate-800"
                >
                    <li
                        v-for="item in preparation"
                        :key="item.title"
                        class="py-3"
                    >
                        <Link
                            :href="item.url"
                            class="flex items-center justify-between gap-3 text-sm transition-colors hover:text-[#5457c9] dark:hover:text-indigo-300"
                        >
                            <span class="font-medium">{{ item.title }}</span>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="
                                    item.count
                                        ? 'bg-[#f1f3fc] text-[#5457c9] dark:bg-indigo-950 dark:text-indigo-300'
                                        : 'bg-[#fdf2ec] text-[#d36738] dark:bg-orange-950/60 dark:text-orange-300'
                                "
                            >
                                {{
                                    item.count
                                        ? item.count + ' available'
                                        : 'Set up'
                                }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>

        <section
            v-else-if="audience !== 'teacher'"
            class="rounded-3xl bg-white p-6 shadow-[0_10px_30px_-14px_rgba(79,70,229,0.14)] ring-1 ring-indigo-950/[0.04] dark:bg-slate-900 dark:ring-slate-800"
        >
            <h2 class="font-semibold">
                {{
                    audience === 'student'
                        ? 'How do I get started?'
                        : 'Your access is being prepared'
                }}
            </h2>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                {{
                    audience === 'student'
                        ? 'Open Evaluate teachers to select your assigned strand and see available evaluations. If your enrollment or teachers are missing, contact your school administrator.'
                        : 'Your administrator will assign your role. You can keep your account details current using Account settings.'
                }}
            </p>
        </section>
    </SchoolPage>
</template>
