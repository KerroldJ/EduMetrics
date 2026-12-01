<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="header">
        <AppHeader />
        <div
            v-if="breadcrumbs.length > 0"
            class="w-full px-4 pt-4 sm:px-6 lg:px-8 print:hidden"
        >
            <div class="mx-auto w-full max-w-7xl">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </div>
        </div>
        <AppContent variant="header" class="overflow-x-clip">
            <slot />
        </AppContent>
        <Toaster />
    </AppShell>
</template>
