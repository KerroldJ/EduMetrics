<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { LockKeyhole } from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-[#eef4fb] px-4 py-8 text-[#10263f] sm:px-6 sm:py-10 dark:bg-[#07111e] dark:text-slate-100"
    >
        <!-- Ambient EduMetric backdrop -->
        <div
            class="pointer-events-none absolute inset-0 overflow-hidden"
            aria-hidden="true"
        >
            <!-- Soft brand color washes -->
            <div
                class="absolute -top-36 -left-28 size-[34rem] rounded-full bg-[#185b94]/[0.11] blur-3xl dark:bg-blue-500/[0.12]"
            />
            <div
                class="absolute -right-28 -bottom-36 size-[32rem] rounded-full bg-[#e4b968]/[0.2] blur-3xl dark:bg-amber-400/[0.08]"
            />

            <!-- Subtle architectural dot matrix -->
            <div
                class="absolute inset-0 bg-[radial-gradient(#185b94_1px,transparent_1px)] [mask-image:radial-gradient(ellipse_78%_68%_at_50%_50%,#000_32%,transparent_100%)] [background-size:28px_28px] opacity-[0.09] dark:opacity-[0.14]"
            />

            <!-- Delicate orbital rings inspired by the EduMetric logo -->
            <svg
                class="absolute top-1/2 left-1/2 h-[760px] w-[1120px] -translate-x-1/2 -translate-y-1/2 opacity-90"
                viewBox="0 0 1120 760"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
            >
                <ellipse
                    cx="560"
                    cy="380"
                    rx="490"
                    ry="220"
                    transform="rotate(-14 560 380)"
                    class="stroke-[#185b94]/[0.09] dark:stroke-blue-400/[0.1]"
                    stroke-width="1.5"
                />
                <ellipse
                    cx="560"
                    cy="380"
                    rx="430"
                    ry="190"
                    transform="rotate(11 560 380)"
                    class="stroke-[#d9a441]/[0.16] dark:stroke-amber-300/[0.1]"
                    stroke-width="1.25"
                    stroke-dasharray="6 8"
                />
            </svg>
        </div>

        <main class="relative z-10 w-full max-w-[440px]">
            <div
                class="overflow-hidden rounded-3xl border border-[#102f50]/[0.09] bg-white/95 shadow-[0_24px_60px_-20px_rgba(16,47,80,0.18),0_2px_10px_-2px_rgba(16,47,80,0.06)] backdrop-blur-md dark:border-slate-800/90 dark:bg-slate-900/95 dark:shadow-[0_24px_60px_-20px_rgba(0,0,0,0.65)]"
            >
                <!-- Signature navy brand header cap -->
                <div
                    class="relative overflow-hidden bg-gradient-to-br from-[#0e2948] via-[#133863] to-[#1a4c82] px-6 py-5 text-white sm:px-8"
                >
                    <svg
                        class="pointer-events-none absolute -top-10 -right-12 h-40 w-56 opacity-25"
                        viewBox="0 0 220 160"
                        fill="none"
                        aria-hidden="true"
                    >
                        <ellipse
                            cx="130"
                            cy="80"
                            rx="96"
                            ry="42"
                            transform="rotate(-18 130 80)"
                            stroke="#e4b968"
                            stroke-width="1.5"
                        />
                        <ellipse
                            cx="130"
                            cy="80"
                            rx="72"
                            ry="30"
                            transform="rotate(-18 130 80)"
                            stroke="#93c5fd"
                            stroke-width="1"
                        />
                    </svg>

                    <div
                        class="relative flex items-center justify-between gap-4"
                    >
                        <Link
                            :href="home()"
                            class="group flex items-center gap-3.5 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                            aria-label="EduMetric home"
                        >
                            <div
                                class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm ring-1 ring-white/30 transition-transform duration-200 group-hover:scale-[1.03]"
                            >
                                <AppLogoIcon class="size-full" alt="" />
                            </div>
                            <div class="min-w-0">
                                <span
                                    class="block text-base leading-tight font-semibold tracking-tight text-white"
                                >
                                    EduMetric
                                </span>
                                <span
                                    class="mt-0.5 block text-xs text-blue-100/80"
                                >
                                    Teacher evaluation portal
                                </span>
                            </div>
                        </Link>

                        <span
                            class="hidden shrink-0 items-center gap-1.5 rounded-full border border-white/15 bg-white/[0.08] px-3 py-1 text-[11px] font-medium text-blue-50/90 sm:inline-flex"
                        >
                            <span
                                class="size-1.5 rounded-full bg-[#e4b968]"
                                aria-hidden="true"
                            />
                            School Portal
                        </span>
                    </div>
                </div>

                <!-- Warm-gold brand accent hairline -->
                <div
                    class="h-[2px] w-full bg-gradient-to-r from-[#185b94]/35 via-[#e4b968] to-[#185b94]/35"
                    aria-hidden="true"
                />

                <!-- Main form body -->
                <div class="px-6 py-7 sm:px-8 sm:py-8">
                    <div v-if="title || description" class="mb-6">
                        <h1
                            v-if="title"
                            class="text-2xl font-semibold tracking-tight text-[#0f2947] sm:text-[26px] dark:text-slate-50"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="description"
                            class="mt-1.5 text-sm leading-6 text-slate-500 dark:text-slate-400"
                        >
                            {{ description }}
                        </p>
                    </div>

                    <slot />
                </div>
            </div>

            <p
                class="mt-5 flex items-center justify-center gap-1.5 text-center text-xs leading-5 text-slate-500 dark:text-slate-400"
            >
                <LockKeyhole
                    class="size-3.5 shrink-0 text-[#185b94]/70 dark:text-blue-300/70"
                    aria-hidden="true"
                />
                <span>
                    Need help with your account? Contact your school
                    administrator.
                </span>
            </p>
        </main>
    </div>
</template>
