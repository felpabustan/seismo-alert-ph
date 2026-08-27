<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { LayoutGrid, LogIn, Shield, UserPlus } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { home } from '@/routes';
import { login, register } from '@/routes';

const page = usePage();
const user = page.props.auth.user;
</script>

<template>
    <div class="min-h-screen bg-background">
        <header class="border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80">
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4"
            >
                <Link :href="home()" class="flex items-center gap-2">
                    <AppLogo />
                </Link>

                <nav class="flex items-center gap-2">
                    <template v-if="user">
                        <Button variant="ghost" as-child>
                            <Link :href="dashboard()">
                                <LayoutGrid class="mr-2 h-4 w-4" />
                                Dashboard
                            </Link>
                        </Button>
                        <Button
                            v-if="user.is_admin"
                            variant="ghost"
                            as-child
                        >
                            <Link :href="adminDashboard()">
                                <Shield class="mr-2 h-4 w-4" />
                                Admin
                            </Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button variant="ghost" as-child>
                            <Link :href="login()">
                                <LogIn class="mr-2 h-4 w-4" />
                                Log in
                            </Link>
                        </Button>
                        <Button as-child>
                            <Link :href="register()">
                                <UserPlus class="mr-2 h-4 w-4" />
                                Register
                            </Link>
                        </Button>
                    </template>
                </nav>
            </div>
        </header>

        <main>
            <slot />
        </main>

        <footer class="border-t py-8 text-center text-sm text-muted-foreground">
            <p>SeismoAlert PH — Real-time earthquake monitoring for the Philippines</p>
        </footer>
        <Toaster />
    </div>
</template>
