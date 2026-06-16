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
        active: 'bg-green-50 text-shopify-green',
        completed: 'bg-gray-50 text-shopify-ink-muted',
        cancelled: 'bg-gray-50 text-shopify-border',
        alarm: 'bg-red-50 text-shopify-critical',
    };
    return map[status] || 'bg-gray-50 text-shopify-ink-muted';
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
                    <h2 class="text-lg font-semibold text-shopify-ink">Therapy Sessions</h2>
                    <p class="text-sm text-shopify-ink-muted">{{ sessions.total }} total sessions</p>
                </div>
            </div>

            <Card class="shadow-polaris-card">
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-shopify-border-subdued bg-shopify-canvas-subdued text-xs font-semibold uppercase text-shopify-ink-muted">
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
                                <tr v-for="session in sessions.data" :key="session.id" class="border-b border-shopify-border-subdued hover:bg-shopify-canvas-subdued">
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ session.id }}</td>
                                    <td class="px-4 py-2.5 font-medium">{{ session.patient?.name ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-shopify-ink-muted">{{ session.gateway_device?.name ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-shopify-ink-muted">{{ session.node_device?.name ?? '—' }}</td>
                                    <td class="px-4 py-2.5">{{ Number(session.target_volume_ml).toLocaleString() }} ml</td>
                                    <td class="px-4 py-2.5">{{ Number(session.total_infused_ml).toFixed(1) }} ml</td>
                                    <td class="px-4 py-2.5">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium" :class="statusBadge(session.status)">
                                            {{ session.status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-shopify-ink-muted">{{ session.readings_count }}</td>
                                    <td class="px-4 py-2.5 text-xs" :class="session.alarms_count > 0 ? 'text-shopify-critical font-medium' : 'text-shopify-ink-muted'">{{ session.alarms_count }}</td>
                                    <td class="px-4 py-2.5 text-xs text-shopify-ink-muted">{{ new Date(session.started_at).toLocaleString() }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button @click="router.get(`/sessions/${session.id}`)" class="mr-2 text-xs font-medium text-shopify-green hover:underline">View</button>
                                        <button v-if="canComplete(session)" @click="completeSession(session)" class="rounded bg-shopify-green px-2.5 py-1 text-xs font-medium text-white hover:bg-[#00A47C]">Complete</button>
                                        <button v-else-if="session.status === 'active'" @click="endSession(session)" class="text-xs font-medium text-shopify-critical hover:underline">End</button>
                                    </td>
                                </tr>
                                <tr v-if="sessions.data.length === 0">
                                    <td colspan="11" class="px-4 py-8 text-center text-sm text-shopify-ink-muted">No sessions found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="sessions.last_page > 1" class="flex items-center justify-between border-t border-shopify-border-subdued px-4 py-3">
                        <span class="text-xs text-shopify-ink-muted">Page {{ sessions.current_page }} of {{ sessions.last_page }}</span>
                        <div class="flex gap-1">
                            <button :disabled="sessions.current_page <= 1" @click="goToPage(sessions.current_page - 1)" class="rounded border border-shopify-border px-2.5 py-1 text-xs font-medium text-shopify-ink hover:bg-shopify-canvas-subdued disabled:opacity-50">Previous</button>
                            <button :disabled="sessions.current_page >= sessions.last_page" @click="goToPage(sessions.current_page + 1)" class="rounded border border-shopify-border px-2.5 py-1 text-xs font-medium text-shopify-ink hover:bg-shopify-canvas-subdued disabled:opacity-50">Next</button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
