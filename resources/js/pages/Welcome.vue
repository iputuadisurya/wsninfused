<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const features = [
    { title: 'Real-time Monitoring', description: 'Live DPM tracking per node with interactive charts and instant status updates every 5 seconds.' },
    { title: 'Smart Alarms', description: 'Configurable alerts and snooze for infusion completion. Audio-visual notifications keep staff informed.' },
    { title: 'Patient Management', description: 'Full patient registry with MR numbers, session history, and quick admission workflow.' },
    { title: 'Session Control', description: 'Complete therapy lifecycle — admission, real-time tracking, and controlled session completion.' },
];
</script>

<template>
    <Head title="WSN Infused">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>

    <div class="flex min-h-screen flex-col bg-background">
        <!-- Nav -->
        <header class="sticky top-0 z-50 w-full border-b border-border bg-background/80 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-6">
                <Link :href="route('home')" class="flex items-center gap-2.5">
                    <AppLogoIcon class="h-8 w-8 text-primary" />
                    <span class="text-lg font-semibold tracking-tight text-foreground">WSN Infused</span>
                </Link>
                <nav class="flex items-center gap-3">
                    <Link v-if="$page.props.auth.user" :href="route('dashboard')"
                        class="inline-flex h-9 items-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground shadow-sm transition-colors hover:bg-primary/90">
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link :href="route('login')"
                            class="inline-flex h-9 items-center rounded-lg px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent">
                            Log in
                        </Link>
                        <Link :href="route('register')"
                            class="inline-flex h-9 items-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground shadow-sm transition-colors hover:bg-primary/90">
                            Register
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero -->
        <section class="flex flex-1 flex-col items-center justify-center px-6 py-24 text-center lg:py-32">
            <div class="mx-auto max-w-3xl">
                <div class="mb-6 inline-flex items-center rounded-full border border-border bg-muted px-3.5 py-1 text-xs font-medium text-muted-foreground">
                    Infusion Monitoring System
                </div>
                <h1 class="text-4xl font-bold tracking-tight text-foreground sm:text-5xl lg:text-6xl">
                    Wireless Sensor<br />
                    <span class="text-primary">Network Infusion</span>
                </h1>
                <p class="mt-6 text-lg leading-relaxed text-muted-foreground sm:text-xl">
                    Monitor and manage IV infusion therapy in real time across multiple nodes. Track drop rates, set targets, and receive instant alerts — all from a single dashboard.
                </p>
                <div class="mt-10 flex items-center justify-center gap-4">
                    <Link :href="route('register')"
                        class="inline-flex h-11 items-center rounded-lg bg-primary px-6 text-sm font-medium text-primary-foreground shadow-sm transition-colors hover:bg-primary/90">
                        Get Started
                    </Link>
                    <Link :href="route('login')"
                        class="inline-flex h-11 items-center rounded-lg border border-border px-6 text-sm font-medium text-foreground transition-colors hover:bg-accent">
                        Sign In
                    </Link>
                </div>
            </div>
        </section>

        <!-- Features -->
        <section class="border-t border-border px-6 py-24">
            <div class="mx-auto max-w-6xl">
                <div class="mb-16 text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-foreground">Everything you need</h2>
                    <p class="mt-3 text-muted-foreground">Designed for clinical environments that demand precision and reliability.</p>
                </div>
                <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="feature in features" :key="feature.title"
                        class="group rounded-xl border border-border bg-card p-6 shadow-sm transition-shadow hover:shadow-md">
                        <div class="mb-3 h-8 w-8 rounded-lg bg-primary/10 flex items-center justify-center">
                            <div class="h-3 w-3 rounded-full bg-primary"></div>
                        </div>
                        <h3 class="mb-2 font-semibold text-card-foreground">{{ feature.title }}</h3>
                        <p class="text-sm leading-relaxed text-muted-foreground">{{ feature.description }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-border px-6 py-8">
            <div class="mx-auto flex max-w-6xl items-center justify-between text-sm text-muted-foreground">
                <div class="flex items-center gap-2">
                    <AppLogoIcon class="h-5 w-5 text-primary" />
                    <span>WSN Infused</span>
                </div>
                <p>&copy; {{ new Date().getFullYear() }} — All rights reserved</p>
            </div>
        </footer>
    </div>
</template>
