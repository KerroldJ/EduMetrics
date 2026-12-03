<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowRight, LockKeyhole, Mail } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Welcome back',
        description: 'Sign in to your EduMetric account to continue.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <div>
        <Head title="Sign in" />

        <div
            v-if="status"
            role="status"
            class="mb-5 rounded-xl border border-emerald-200/80 bg-emerald-50/90 px-3.5 py-2.5 text-sm text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/60 dark:text-emerald-200"
        >
            {{ status }}
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="grid gap-2">
                <Label
                    for="email"
                    class="text-sm font-medium text-slate-700 dark:text-slate-200"
                >
                    Email address
                </Label>
                <div class="relative">
                    <Mail
                        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400 dark:text-slate-500"
                        aria-hidden="true"
                    />
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        v-focus
                        autocomplete="username"
                        placeholder="name@school.edu"
                        class="h-11 rounded-xl border-slate-200/90 bg-slate-50/80 pl-10 transition-colors focus-visible:border-[#185b94] focus-visible:bg-white focus-visible:ring-2 focus-visible:ring-[#185b94]/15 dark:border-slate-700/80 dark:bg-slate-950/60 dark:focus-visible:border-blue-400 dark:focus-visible:bg-slate-950"
                        :aria-invalid="!!errors.email"
                        :aria-describedby="
                            errors.email ? 'email-error' : undefined
                        "
                    />
                </div>
                <InputError id="email-error" :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between gap-2">
                    <Label
                        for="password"
                        class="text-sm font-medium text-slate-700 dark:text-slate-200"
                    >
                        Password
                    </Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-xs font-medium text-[#185b94] hover:text-[#104675] dark:text-blue-300 dark:hover:text-blue-200"
                    >
                        Forgot password?
                    </TextLink>
                </div>
                <div class="relative">
                    <LockKeyhole
                        class="pointer-events-none absolute top-1/2 left-3.5 z-10 size-4 -translate-y-1/2 text-slate-400 dark:text-slate-500"
                        aria-hidden="true"
                    />
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        class="h-11 rounded-xl border-slate-200/90 bg-slate-50/80 pl-10 transition-colors focus-visible:border-[#185b94] focus-visible:bg-white focus-visible:ring-2 focus-visible:ring-[#185b94]/15 dark:border-slate-700/80 dark:bg-slate-950/60 dark:focus-visible:border-blue-400 dark:focus-visible:bg-slate-950"
                        :aria-invalid="!!errors.password"
                        :aria-describedby="
                            errors.password ? 'password-error' : undefined
                        "
                    />
                </div>
                <InputError id="password-error" :message="errors.password" />
            </div>

            <div class="flex items-center justify-between text-sm">
                <Label
                    for="remember"
                    class="flex cursor-pointer items-center gap-2.5 font-normal text-slate-600 dark:text-slate-300"
                >
                    <Checkbox id="remember" name="remember" />
                    Keep me signed in
                </Label>
            </div>

            <Button
                type="submit"
                class="mt-1 h-11 w-full rounded-xl bg-gradient-to-r from-[#10365e] to-[#1a5d98] font-medium text-white shadow-sm shadow-[#185b94]/25 transition-all hover:from-[#0d2d4f] hover:to-[#154e82] hover:shadow-md hover:shadow-[#185b94]/30 active:scale-[0.99] dark:from-blue-600 dark:to-blue-500 dark:text-white dark:hover:from-blue-500 dark:hover:to-blue-400"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                <span>{{ processing ? 'Signing in...' : 'Sign in' }}</span>
                <ArrowRight
                    v-if="!processing"
                    class="size-4"
                    aria-hidden="true"
                />
            </Button>

            <div class="relative pt-1">
                <div
                    class="absolute inset-x-0 top-1 flex items-center"
                    aria-hidden="true"
                >
                    <div
                        class="w-full border-t border-slate-100 dark:border-slate-800"
                    />
                </div>
                <p
                    class="pt-5 text-center text-sm text-slate-600 dark:text-slate-400"
                >
                    New to EduMetric?
                    <TextLink
                        :href="register()"
                        class="font-medium text-[#185b94] hover:text-[#104675] dark:text-blue-300 dark:hover:text-blue-200"
                    >
                        Create an account
                    </TextLink>
                </p>
            </div>
        </Form>
    </div>
</template>
