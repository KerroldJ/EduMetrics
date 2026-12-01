<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, Menu } from '@lucide/vue';
import { computed, ref } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import LogoutDialog from '@/components/LogoutDialog.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { getInitials } from '@/composables/useInitials';
import { useSchoolNavigationGroups } from '@/composables/useSchoolNavigation';
import { dashboard } from '@/routes';

const page = usePage();
const auth = computed(() => page.props.auth);
const { isCurrentUrl } = useCurrentUrl();
const navigationGroups = useSchoolNavigationGroups();
const mobileMenuOpen = ref(false);
const logoutDialogOpen = ref(false);

function preserveDialogFocus(event: Event) {
    if (logoutDialogOpen.value) {
        event.preventDefault();
    }
}
</script>

<template>
    <header
        class="pointer-events-none sticky top-0 z-30 w-full px-4 pt-3 sm:px-6 lg:px-8 print:hidden"
    >
        <div
            class="pointer-events-auto mx-auto flex h-14 w-full max-w-7xl items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white/85 px-3 shadow-lg ring-1 shadow-slate-900/5 ring-slate-900/5 backdrop-blur-md sm:px-4 dark:border-slate-800/80 dark:bg-slate-900/85 dark:shadow-black/30 dark:ring-white/5"
        >
            <div class="flex min-w-0 items-center gap-2">
                <div class="lg:hidden">
                    <Sheet v-model:open="mobileMenuOpen">
                        <SheetTrigger as-child>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-9 rounded-xl"
                                aria-label="Open navigation"
                            >
                                <Menu class="size-5" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="left"
                            class="w-[300px] overflow-y-auto p-6"
                        >
                            <SheetHeader>
                                <SheetTitle class="sr-only">
                                    School navigation
                                </SheetTitle>
                                <AppLogo />
                            </SheetHeader>
                            <nav
                                class="mt-6 space-y-6"
                                aria-label="School portal"
                            >
                                <section
                                    v-for="group in navigationGroups"
                                    :key="group.id"
                                >
                                    <h2
                                        class="mb-2 px-3 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                                    >
                                        {{ group.title }}
                                    </h2>
                                    <div class="space-y-1">
                                        <Link
                                            v-for="item in group.items"
                                            :key="item.title"
                                            :href="item.href"
                                            prefetch
                                            class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors"
                                            :class="
                                                isCurrentUrl(item.href)
                                                    ? 'bg-[#102f50] font-medium text-white dark:bg-slate-100 dark:text-slate-900'
                                                    : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                                            "
                                            @click="mobileMenuOpen = false"
                                        >
                                            <component
                                                :is="item.icon"
                                                class="size-4 shrink-0"
                                                aria-hidden="true"
                                            />
                                            {{ item.title }}
                                        </Link>
                                    </div>
                                </section>
                            </nav>
                        </SheetContent>
                    </Sheet>
                </div>

                <Link
                    :href="dashboard()"
                    aria-label="EduMetric dashboard"
                    class="flex shrink-0 items-center rounded-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <AppLogo />
                </Link>
            </div>

            <nav
                class="hidden items-center gap-1 lg:flex"
                aria-label="School portal"
            >
                <template v-for="group in navigationGroups" :key="group.id">
                    <Link
                        v-if="group.items.length === 1"
                        :href="group.items[0].href"
                        prefetch
                        class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition-colors"
                        :class="
                            isCurrentUrl(group.items[0].href)
                                ? 'bg-[#102f50] text-white shadow-xs dark:bg-slate-100 dark:text-slate-900'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'
                        "
                    >
                        <component
                            :is="group.items[0].icon"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        {{ group.items[0].title }}
                    </Link>

                    <DropdownMenu v-else>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                class="h-9 gap-1.5 rounded-xl px-3.5 text-sm font-medium transition-colors"
                                :class="
                                    group.items.some((item) =>
                                        isCurrentUrl(item.href),
                                    )
                                        ? 'bg-[#102f50] text-white shadow-xs hover:bg-[#102f50]/90 hover:text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-slate-200 dark:hover:text-slate-900'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'
                                "
                            >
                                {{ group.title }}
                                <ChevronDown
                                    class="size-3.5 opacity-75"
                                    aria-hidden="true"
                                />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="start"
                            :side-offset="10"
                            class="w-60 rounded-xl p-1.5"
                        >
                            <DropdownMenuItem
                                v-for="item in group.items"
                                :key="item.title"
                                as-child
                            >
                                <Link
                                    :href="item.href"
                                    prefetch
                                    class="flex w-full cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm"
                                    :class="
                                        isCurrentUrl(item.href)
                                            ? 'bg-slate-100 font-medium text-slate-900 dark:bg-slate-800 dark:text-white'
                                            : ''
                                    "
                                >
                                    <component
                                        :is="item.icon"
                                        class="size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    {{ item.title }}
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </template>
            </nav>

            <div class="flex shrink-0 items-center">
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            id="header-account-menu-trigger"
                            variant="ghost"
                            class="h-9 gap-2 rounded-full pr-2.5 pl-1.5 text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                            aria-label="Open account menu"
                        >
                            <Avatar
                                class="size-7 border border-slate-200 dark:border-slate-700"
                            >
                                <AvatarImage
                                    v-if="auth.user.avatar"
                                    :src="auth.user.avatar"
                                    :alt="auth.user.name"
                                />
                                <AvatarFallback
                                    class="bg-blue-50 text-xs font-medium text-[#185b94] dark:bg-blue-950 dark:text-blue-300"
                                >
                                    {{ getInitials(auth.user.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <span
                                class="hidden max-w-32 truncate text-sm font-medium sm:inline-block"
                            >
                                {{ auth.user.name }}
                            </span>
                            <ChevronDown
                                class="hidden size-3.5 opacity-60 sm:inline-block"
                                aria-hidden="true"
                            />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="end"
                        :side-offset="10"
                        class="w-56 rounded-xl"
                        @close-auto-focus="preserveDialogFocus"
                    >
                        <UserMenuContent
                            :user="auth.user"
                            @logout="logoutDialogOpen = true"
                        />
                    </DropdownMenuContent>
                </DropdownMenu>
                <LogoutDialog
                    v-model:open="logoutDialogOpen"
                    return-focus-id="header-account-menu-trigger"
                />
            </div>
        </div>
    </header>
</template>
