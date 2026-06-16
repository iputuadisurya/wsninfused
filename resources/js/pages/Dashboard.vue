<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Line } from 'vue-chartjs';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Filler } from 'chart.js';
import { useIntervalFn } from '@vueuse/core';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';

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

interface Session {
    id: number;
    patient: { name: string };
    gateway_device_id: number;
    node_device: { name: string } | null;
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
    latestReadings: Reading[];
}>();

const activeCount = ref(props.activeCount);
const todayVolume = ref(props.todayVolume);
const devices = ref<Device[]>(props.devices);
const latestReadings = ref<Reading[]>(props.latestReadings);

useIntervalFn(async () => {
    try {
        const res = await fetch('/dashboard/data');
        const data = await res.json();
        activeCount.value = data.activeCount;
        todayVolume.value = data.todayVolume;
        devices.value = data.devices;
        latestReadings.value = data.latestReadings;
    } catch {
    }
}, 5000);

const chartLabels = computed(() => latestReadings.value.map((r) => {
    const d = new Date(r.received_at);
    return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}));

const chartData = computed(() => ({
    labels: chartLabels.value,
    datasets: [
        {
            label: 'Drops/min',
            data: latestReadings.value.map((r) => r.drops_per_minute),
            borderColor: '#008060',
            backgroundColor: 'rgba(0, 128, 96, 0.08)',
            fill: true,
            tension: 0.3,
            pointRadius: 2,
            pointHoverRadius: 4,
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: { enabled: true, backgroundColor: '#202223' },
    },
    scales: {
        x: {
            display: true,
            grid: { display: false },
            ticks: { font: { size: 10 }, color: '#6D7175', maxTicksLimit: 6 },
        },
        y: {
            display: true,
            beginAtZero: true,
            grid: { color: '#E4E5E7' },
            ticks: { font: { size: 10 }, color: '#6D7175' },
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
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-shopify-ink-muted">Active Sessions</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-4xl font-bold text-shopify-ink">{{ activeCount }}</div>
                        <p class="mt-1 text-xs text-shopify-ink-muted">
                            {{ activeCount === 1 ? 'session' : 'sessions' }} currently monitoring
                        </p>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-shopify-ink-muted">Volume Today</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-4xl font-bold text-shopify-ink">{{ todayVolume.toLocaleString() }} <span class="text-lg font-normal text-shopify-ink-muted">ml</span></div>
                        <p class="mt-1 text-xs text-shopify-ink-muted">total infused across active sessions</p>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-shopify-ink-muted">Device Status</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-2">
                            <div v-for="device in devices" :key="device.id" class="flex items-center justify-between rounded px-2 py-1.5 text-sm" :class="device.is_online ? 'bg-shopify-canvas-subdued' : 'bg-red-50'">
                                <div class="flex items-center gap-2">
                                    <span class="inline-block h-2 w-2 rounded-full" :class="device.is_online ? 'bg-shopify-green' : 'bg-shopify-critical'"></span>
                                    <span class="font-medium text-shopify-ink">{{ device.name }}</span>
                                    <span class="text-xs text-shopify-ink-muted">({{ device.type }})</span>
                                </div>
                                <span class="text-xs font-medium uppercase" :class="device.is_online ? 'text-shopify-green' : 'text-shopify-critical'">
                                    {{ device.is_online ? 'Online' : 'Offline' }}
                                </span>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-shopify-ink-muted">Live DPM Chart</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="h-48">
                            <Line v-if="latestReadings.length > 1" :data="chartData" :options="chartOptions" />
                            <div v-else class="flex h-full items-center justify-center text-sm text-shopify-ink-muted">
                                Waiting for data from devices...
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Card class="shadow-polaris-card">
                <CardHeader>
                    <CardTitle class="text-sm font-medium text-shopify-ink">Active Sessions</CardTitle>
                </CardHeader>
                <CardContent>
                    <div v-if="activeSessions.length === 0" class="py-8 text-center text-sm text-shopify-ink-muted">
                        No active infusion sessions.
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-shopify-border-subdued text-xs font-semibold uppercase text-shopify-ink-muted">
                                    <th class="px-3 py-2">ID</th>
                                    <th class="px-3 py-2">Patient</th>
                                    <th class="px-3 py-2">Node</th>
                                    <th class="px-3 py-2">Target</th>
                                    <th class="px-3 py-2">Infused</th>
                                    <th class="px-3 py-2">Progress</th>
                                    <th class="px-3 py-2">Started</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="session in activeSessions" :key="session.id" class="border-b border-shopify-border-subdued hover:bg-shopify-canvas-subdued">
                                    <td class="px-3 py-2 font-mono text-xs">{{ session.id }}</td>
                                    <td class="px-3 py-2 font-medium">{{ session.patient?.name ?? '—' }}</td>
                                    <td class="px-3 py-2 text-shopify-ink-muted">{{ session.node_device?.name ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ Number(session.target_volume_ml).toLocaleString() }} ml</td>
                                    <td class="px-3 py-2">{{ Number(session.total_infused_ml).toFixed(1) }} ml</td>
                                    <td class="px-3 py-2">
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 w-24 overflow-hidden rounded-full bg-shopify-border-subdued">
                                                <div class="h-full rounded-full bg-shopify-green transition-all" :style="{ width: Math.min(100, (Number(session.total_infused_ml) / Number(session.target_volume_ml)) * 100) + '%' }"></div>
                                            </div>
                                            <span class="text-xs text-shopify-ink-muted">{{ Math.round((Number(session.total_infused_ml) / Number(session.target_volume_ml)) * 100) }}%</span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 text-xs text-shopify-ink-muted">{{ new Date(session.started_at).toLocaleString() }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
