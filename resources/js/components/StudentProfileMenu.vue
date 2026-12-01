<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { LogOut, Settings, UserRound } from '@lucide/vue';
import UserInfo from '@/components/UserInfo.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';

const page = usePage();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="size-10 rounded-full"
                aria-label="Open profile menu"
            >
                <Avatar class="size-10 rounded-full border">
                    <AvatarImage
                        v-if="page.props.auth.user.avatar"
                        :src="page.props.auth.user.avatar"
                        :alt="page.props.auth.user.name"
                    />
                    <AvatarFallback
                        class="bg-blue-50 text-[#185b94] dark:bg-blue-950 dark:text-blue-300"
                    >
                        <UserRound class="size-5" aria-hidden="true" />
                    </AvatarFallback>
                </Avatar>
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="end"
            side="bottom"
            :side-offset="10"
            class="w-64 max-w-[calc(100vw-2rem)] rounded-xl"
        >
            <DropdownMenuLabel class="p-2 font-normal">
                <div class="flex min-w-0 items-center gap-2">
                    <UserInfo :user="page.props.auth.user" show-email />
                </div>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuItem as-child>
                <Link :href="edit()" class="w-full cursor-pointer">
                    <Settings class="size-4" aria-hidden="true" />
                    Settings
                </Link>
            </DropdownMenuItem>
            <DropdownMenuItem as-child>
                <Link
                    :href="logout()"
                    as="button"
                    class="w-full cursor-pointer"
                >
                    <LogOut class="size-4" aria-hidden="true" />
                    Log out
                </Link>
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
