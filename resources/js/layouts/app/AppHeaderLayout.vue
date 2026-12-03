<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <AppShell variant="header">
        <AppHeader />
        <AppContent variant="header" class="overflow-x-clip">
            <slot />
        </AppContent>
        <Toaster position="top-right" rich-colors />
    </AppShell>
</template>
