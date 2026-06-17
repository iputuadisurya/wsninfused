<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Therapies', href: '/sessions' },
];

interface Session {
    id: number;
    patient: { name: string } | null;
    gateway_device: { name: string };
    node_device: { name: string } | null;
    target_volume_ml: string;
    total_infused_ml: string;
    drop_factor: number;
    status: string;
    started_at: string;
    ended_at: string | null;
    readings_count: number;
    alarms_count: number;
    notes: string | null;
}

interface PaginatedData {
    data: Session[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

const props = defineProps<{
    sessions: PaginatedData;
}>();

function statusBadge(status: string) {
    const map: Record<string, string> = {
        active: 'bg-primary/10 text-primary',
        completed: 'bg-muted text-muted-foreground',
        cancelled: 'bg-muted text-muted-foreground',
        alarm: 'bg-destructive/10 text-destructive',
    };
    return map[status] || 'bg-muted text-muted-foreground';
}

function canComplete(session: Session) {
    return (session.status === 'active' || session.status === 'alarm') && Number(session.total_infused_ml) >= Number(session.target_volume_ml);
}

function completeSession(session: Session) {
    if (confirm('Target volume reached. Complete this session?')) {
        router.post(`/sessions/${session.id}/end`, {}, { preserveScroll: true });
    }
}

function endSession(session: Session) {
    if (confirm('End this infusion session early?')) {
        router.post(`/sessions/${session.id}/end`, {}, { preserveScroll: true });
    }
}

function goToPage(page: number) {
    router.get('/sessions', { page }, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head title="Therapies" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-foreground">Therapy Sessions</h2>
                    <p class="text-sm text-muted-foreground">{{ sessions.total }} total sessions</p>
                </div>
            </div>

            <Card class="shadow-polaris-card overflow-hidden">
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-border bg-muted text-xs font-semibold uppercase text-muted-foreground">
                                    <th class="px-4 py-2.5">ID</th>
                                    <th class="px-4 py-2.5">Patient</th>
                                    <th class="px-4 py-2.5">Gateway</th>
                                    <th class="px-4 py-2.5">Node</th>
                                    <th class="px-4 py-2.5">Target</th>
                                    <th class="px-4 py-2.5">Infused</th>
                                    <th class="px-4 py-2.5">Status</th>
                                    <th class="px-4 py-2.5">Readings</th>
                                    <th class="px-4 py-2.5">Alarms</th>
                                    <th class="px-4 py-2.5">Started</th>
                                    <th class="px-4 py-2.5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="session in sessions.data" :key="session.id" class="border-b border-border hover:bg-accent">
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ session.id }}</td>
                                    <td class="px-4 py-2.5 font-medium">{{ session.patient?.name ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-muted-foreground">{{ session.gateway_device?.name ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-muted-foreground">{{ session.node_device?.name ?? '—' }}</td>
                                    <td class="px-4 py-2.5">{{ Number(session.target_volume_ml).toLocaleString() }} ml</td>
                                    <td class="px-4 py-2.5">{{ Number(session.total_infused_ml).toFixed(1) }} ml</td>
                                    <td class="px-4 py-2.5">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium" :class="statusBadge(session.status)">
                                            {{ session.status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-muted-foreground">{{ session.readings_count }}</td>
                                    <td class="px-4 py-2.5 text-xs" :class="session.alarms_count > 0 ? 'text-destructive font-medium' : 'text-muted-foreground'">{{ session.alarms_count }}</td>
                                    <td class="px-4 py-2.5 text-xs text-muted-foreground">{{ new Date(session.started_at).toLocaleString() }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button @click="router.get(`/sessions/${session.id}`)" class="mr-2 text-xs font-medium text-primary hover:underline">View</button>
                                        <button v-if="canComplete(session)" @click="completeSession(session)" class="rounded bg-primary px-2.5 py-1 text-xs font-medium text-primary-foreground hover:bg-primary/90">Complete</button>
                                        <button v-else-if="session.status === 'active'" @click="endSession(session)" class="text-xs font-medium text-destructive hover:underline">End</button>
                                    </td>
                                </tr>
                                <tr v-if="sessions.data.length === 0">
                                    <td colspan="11" class="px-4 py-8 text-center text-sm text-muted-foreground">No sessions found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="sessions.last_page > 1" class="flex items-center justify-between border-t border-border px-4 py-3">
                        <span class="text-xs text-muted-foreground">Page {{ sessions.current_page }} of {{ sessions.last_page }}</span>
                        <div class="flex gap-1">
                            <button :disabled="sessions.current_page <= 1" @click="goToPage(sessions.current_page - 1)" class="rounded border border-border px-2.5 py-1 text-xs font-medium text-foreground hover:bg-accent disabled:opacity-50">Previous</button>
                            <button :disabled="sessions.current_page >= sessions.last_page" @click="goToPage(sessions.current_page + 1)" class="rounded border border-border px-2.5 py-1 text-xs font-medium text-foreground hover:bg-accent disabled:opacity-50">Next</button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
