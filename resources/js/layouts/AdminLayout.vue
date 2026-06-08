<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { LayoutDashboard, Shield } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <div class="min-h-screen bg-muted/30">
        <header class="border-b bg-background">
            <div
                class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4"
            >
                <div class="flex items-center gap-3">
                    <Link :href="adminDashboard()" class="flex items-center gap-2">
                        <AppLogo />
                    </Link>
                    <div
                        class="hidden items-center gap-2 rounded-full bg-red-100 px-3 py-1 text-sm font-medium text-red-700 sm:flex dark:bg-red-950 dark:text-red-300"
                    >
                        <Shield class="h-4 w-4" />
                        Admin
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Button variant="outline" as-child>
                        <Link :href="dashboard()">
                            <LayoutDashboard class="mr-2 h-4 w-4" />
                            User Dashboard
                        </Link>
                    </Button>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6">
            <nav
                v-if="breadcrumbs.length"
                class="mb-4 text-sm text-muted-foreground"
            >
                <span
                    v-for="(item, index) in breadcrumbs"
                    :key="item.title"
                >
                    <Link
                        v-if="item.href"
                        :href="item.href"
                        class="hover:text-foreground"
                    >
                        {{ item.title }}
                    </Link>
                    <span v-else>{{ item.title }}</span>
                    <span v-if="index < breadcrumbs.length - 1"> / </span>
                </span>
            </nav>
            <slot />
        </main>
        <Toaster />
    </div>
</template>
