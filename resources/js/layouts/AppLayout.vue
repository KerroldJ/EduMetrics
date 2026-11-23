<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import StudentProfileMenu from '@/components/StudentProfileMenu.vue';
import { Toaster } from '@/components/ui/sonner';
import { useStudentView } from '@/composables/useSchoolNavigation';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
const studentView = useStudentView();
</script>

<template>
    <div
        v-if="studentView"
        class="flex min-h-svh flex-col bg-[#f5f8fc] text-slate-900 dark:bg-slate-950 dark:text-slate-100"
    >
        <header
            class="border-b bg-white px-4 py-4 sm:px-6 dark:border-slate-800 dark:bg-slate-900"
        >
            <div
                class="mx-auto flex max-w-7xl items-center justify-between gap-4"
            >
                <div class="w-36"><AppLogo /></div>
                <StudentProfileMenu />
            </div>
        </header>
        <main class="flex flex-1 flex-col"><slot /></main>
        <Toaster />
    </div>
    <AppLayout v-else :breadcrumbs="breadcrumbs"><slot /></AppLayout>
</template>
