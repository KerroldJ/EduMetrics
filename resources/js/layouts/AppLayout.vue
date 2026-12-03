<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { onMounted } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import StudentProfileMenu from '@/components/StudentProfileMenu.vue';
import { Toaster } from '@/components/ui/sonner';
import { useStudentView } from '@/composables/useSchoolNavigation';
import AppLayout from '@/layouts/app/AppHeaderLayout.vue';
import { showInitialNotice } from '@/lib/flashToast';
import { index as evaluations } from '@/routes/evaluations';
import type { BreadcrumbItem } from '@/types';

defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
const page = usePage();
const studentView = useStudentView();

onMounted(() => {
    showInitialNotice(page.props.notice);
});
</script>

<template>
    <div
        v-if="studentView"
        class="flex min-h-svh w-full flex-col bg-[#f5f8fc] text-slate-900 dark:bg-slate-950 dark:text-slate-100"
    >
        <header
            class="pointer-events-none sticky top-0 z-30 w-full px-4 pt-3 sm:px-6 lg:px-8 print:hidden"
        >
            <div
                class="pointer-events-auto mx-auto flex h-14 w-full max-w-7xl items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white/85 px-3 shadow-lg ring-1 shadow-slate-900/5 ring-slate-900/5 backdrop-blur-md sm:px-4 dark:border-slate-800/80 dark:bg-slate-900/85 dark:shadow-black/30 dark:ring-white/5"
            >
                <Link
                    :href="evaluations()"
                    aria-label="EduMetric evaluations"
                    class="flex shrink-0 items-center rounded-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <AppLogo />
                </Link>
                <StudentProfileMenu />
            </div>
        </header>
        <main class="flex min-w-0 flex-1 flex-col overflow-x-clip">
            <slot />
        </main>
        <Toaster position="top-right" rich-colors />
    </div>
    <AppLayout v-else><slot /></AppLayout>
</template>
