<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { cn } from '@/lib/utils';

defineProps<{ title: string; description?: string; contentClass?: string }>();
</script>

<template>
    <div
        class="min-h-full flex-1 bg-[#f5f8fc] px-4 pt-5 pb-10 text-slate-900 sm:px-6 sm:pt-6 sm:pb-12 lg:px-8 dark:bg-slate-950 dark:text-slate-100"
    >
        <Head :title="title" />
        <div
            :class="
                cn('mx-auto flex w-full max-w-7xl flex-col gap-6', contentClass)
            "
        >
            <header class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ title }}
                    </h1>
                    <p
                        v-if="description"
                        class="mt-2 max-w-3xl text-sm leading-6 text-slate-500 dark:text-slate-400"
                    >
                        {{ description }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2"><slot name="actions" /></div>
            </header>
            <slot />
        </div>
    </div>
</template>
