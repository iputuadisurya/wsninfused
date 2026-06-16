<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Line } from 'vue-chartjs';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Filler } from 'chart.js';
import { useIntervalFn } from '@vueuse/core';
import { ref, computed } from 'vue';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Filler);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
];

interface Device {
    id: number;
    name: string;
    type: string;
    status: string;
    last_ping_at: string | null;
    is_online: boolean;
}

interface Patient {
    name: string;
}

interface NodeDevice {
    name: string;
}

interface Session {
    id: number;
    patient: Patient | null;
    node_device: NodeDevice | null;
    target_volume_ml: string;
    total_infused_ml: string;
    status: string;
    started_at: string;
}

interface Reading {
    drops_per_minute: number;
    received_at: string;
}

const props = defineProps<{
    activeSessions: Session[];
    activeCount: number;
    totalDevices: number;
    devices: Device[];
    todayVolume: number;
    sessionReadings: Record<number, Reading[]>;
}>();

const activeSessions = ref<Session[]>(props.activeSessions);
const activeCount = ref(props.activeCount);
const todayVolume = ref(props.todayVolume);
const devices = ref<Device[]>(props.devices);
const sessionReadings = ref<Record<number, Reading[]>>(props.sessionReadings);

useIntervalFn(async () => {
    try {
        const res = await fetch('/dashboard/data');
        const data = await res.json();
        activeCount.value = data.activeCount;
        todayVolume.value = data.todayVolume;
        devices.value = data.devices;
        activeSessions.value = data.activeSessions;
        sessionReadings.value = data.sessionReadings;
    } catch {
    }
}, 5000);

const COLORS = ['#008060', '#2E72D2', '#B98900'];

function chartLabels(readings: Reading[]) {
    return readings.map((r) => {
        const d = new Date(r.received_at);
        return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    });
}

function chartData(readings: Reading[], color: string) {
    return {
        labels: chartLabels(readings),
        datasets: [
            {
                label: 'DPM',
                data: readings.map((r) => r.drops_per_minute),
                borderColor: color,
                backgroundColor: color + '14',
                fill: true,
                tension: 0.3,
                pointRadius: 1,
                pointHoverRadius: 3,
            },
        ],
    };
}

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: { duration: 300 },
    plugins: {
        legend: { display: false },
        tooltip: { enabled: true, backgroundColor: '#202223' },
    },
    scales: {
        x: {
            display: true,
            grid: { display: false },
            ticks: { font: { size: 9 }, color: '#6D7175', maxTicksLimit: 4 },
        },
        y: {
            display: true,
            beginAtZero: true,
            grid: { color: '#E4E5E7' },
            ticks: { font: { size: 9 }, color: '#6D7175', maxTicksLimit: 4 },
        },
    },
    interaction: {
        intersect: false,
        mode: 'index' as const,
    },
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <!-- Top stat bar -->
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-1 pt-3">
                        <CardTitle class="text-xs font-medium text-shopify-ink-muted uppercase tracking-wide">Active</CardTitle>
                    </CardHeader>
                    <CardContent class="pb-3">
                        <div class="text-2xl font-bold text-shopify-ink">{{ activeCount }}</div>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-1 pt-3">
                        <CardTitle class="text-xs font-medium text-shopify-ink-muted uppercase tracking-wide">Volume Today</CardTitle>
                    </CardHeader>
                    <CardContent class="pb-3">
                        <div class="text-2xl font-bold text-shopify-ink">{{ todayVolume.toLocaleString() }} <span class="text-sm font-normal text-shopify-ink-muted">ml</span></div>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-1 pt-3">
                        <CardTitle class="text-xs font-medium text-shopify-ink-muted uppercase tracking-wide">Devices</CardTitle>
                    </CardHeader>
                    <CardContent class="pb-3">
                        <div class="text-2xl font-bold text-shopify-ink">{{ devices.length }}</div>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-1 pt-3">
                        <CardTitle class="text-xs font-medium text-shopify-ink-muted uppercase tracking-wide">Online</CardTitle>
                    </CardHeader>
                    <CardContent class="pb-3">
                        <div class="text-2xl font-bold text-green-600">{{ devices.filter((d) => d.is_online).length }}</div>
                    </CardContent>
                </Card>
            </div>

            <!-- Central Monitor — per-session live charts -->
            <div v-if="activeSessions.length === 0" class="flex items-center justify-center rounded-lg border-2 border-dashed border-shopify-border-subdued py-20 text-sm text-shopify-ink-muted">
                No active infusion sessions. <Link href="/admission" class="ml-1 font-medium text-shopify-green underline underline-offset-2">Start a session</Link>
            </div>

            <div v-else class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div v-for="(session, idx) in activeSessions" :key="session.id" class="flex flex-col gap-3">
                    <!-- Session header -->
                    <div class="flex items-center justify-between rounded-lg border border-shopify-border-subdued bg-white px-4 py-2.5 shadow-polaris-card">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold text-white" :style="{ backgroundColor: COLORS[idx % COLORS.length] }">
                                {{ session.patient?.name?.charAt(0) ?? '?' }}
                            </span>
                            <div>
                                <div class="text-sm font-semibold text-shopify-ink leading-tight">{{ session.patient?.name ?? 'Unknown' }}</div>
                                <div class="text-xs text-shopify-ink-muted">{{ session.node_device?.name ?? '—' }}</div>
                            </div>
                        </div>
                        <Link :href="`/sessions/${session.id}`" class="rounded px-2 py-1 text-xs font-medium text-shopify-green hover:bg-green-50 transition-colors">
                            View
                        </Link>
                    </div>

                    <!-- Live chart -->
                    <Card class="shadow-polaris-card flex-1">
                        <CardContent class="p-3">
                            <div class="h-36">
                                <Line
                                    v-if="(sessionReadings[session.id]?.length ?? 0) > 1"
                                    :data="chartData(sessionReadings[session.id] ?? [], COLORS[idx % COLORS.length])"
                                    :options="chartOptions"
                                />
                                <div v-else class="flex h-full items-center justify-center text-xs text-shopify-ink-muted">
                                    Awaiting data...
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Info bar -->
                    <div class="rounded-lg border border-shopify-border-subdued bg-white px-4 py-2.5 shadow-polaris-card">
                        <div class="flex items-center justify-between text-xs text-shopify-ink-muted">
                            <span>Target <strong class="text-shopify-ink">{{ Number(session.target_volume_ml).toLocaleString() }} ml</strong></span>
                            <span>Infused <strong class="text-shopify-ink">{{ Number(session.total_infused_ml).toFixed(1) }} ml</strong></span>
                            <span class="font-semibold" :class="Math.round((Number(session.total_infused_ml) / Number(session.target_volume_ml)) * 100) >= 100 ? 'text-shopify-critical' : 'text-shopify-green'">
                                {{ Math.round((Number(session.total_infused_ml) / Number(session.target_volume_ml)) * 100) }}%
                            </span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-shopify-border-subdued">
                            <div class="h-full rounded-full transition-all duration-500" :style="{ width: Math.min(100, (Number(session.total_infused_ml) / Number(session.target_volume_ml)) * 100) + '%', backgroundColor: COLORS[idx % COLORS.length] }"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
