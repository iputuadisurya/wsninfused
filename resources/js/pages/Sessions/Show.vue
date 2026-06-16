<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Line } from 'vue-chartjs';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Filler } from 'chart.js';
import { computed } from 'vue';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Filler);

interface Alarm {
    id: number;
    alarm_type: string;
    message: string;
    is_acknowledged: boolean;
    acknowledged_by: { name: string } | null;
    acknowledged_at: string | null;
    created_at: string;
}

interface Session {
    id: number;
    patient: { name: string; mr_number: string } | null;
    gateway_device: { name: string } | null;
    node_device: { name: string } | null;
    target_volume_ml: string;
    total_infused_ml: string;
    drop_factor: number;
    status: string;
    started_at: string;
    ended_at: string | null;
    notes: string | null;
    alarms: Alarm[];
}

interface ChartPoint {
    dpm: number;
    time: string;
}

const props = defineProps<{
    session: Session;
    chartData: ChartPoint[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Therapies', href: '/sessions' },
    { title: `Session #${props.session.id}`, href: `/sessions/${props.session.id}` },
];

const chartLabels = computed(() => props.chartData.map((p) => p.time));
const chartDataset = computed(() => ({
    labels: chartLabels.value,
    datasets: [
        {
            label: 'Drops/min',
            data: props.chartData.map((p) => p.dpm),
            borderColor: '#008060',
            backgroundColor: 'rgba(0, 128, 96, 0.08)',
            fill: true,
            tension: 0.3,
            pointRadius: 1,
            pointHoverRadius: 4,
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: { backgroundColor: '#202223' },
    },
    scales: {
        x: { grid: { display: false }, ticks: { font: { size: 10 }, color: '#6D7175', maxTicksLimit: 10 } },
        y: { beginAtZero: true, grid: { color: '#E4E5E7' }, ticks: { font: { size: 10 }, color: '#6D7175' } },
    },
    interaction: { intersect: false, mode: 'index' as const },
};

function endSession() {
    if (confirm('End this infusion session?')) {
        router.post(`/sessions/${props.session.id}/end`, {}, { preserveScroll: true });
    }
}

function progressPercent() {
    const target = Number(props.session.target_volume_ml);
    const infused = Number(props.session.total_infused_ml);
    return target > 0 ? Math.min(100, Math.round((infused / target) * 100)) : 0;
}

function statusBadge(status: string) {
    const map: Record<string, string> = {
        active: 'bg-green-50 text-shopify-green',
        completed: 'bg-gray-50 text-shopify-ink-muted',
        cancelled: 'bg-gray-50 text-shopify-border',
        alarm: 'bg-red-50 text-shopify-critical',
    };
    return map[status] || 'bg-gray-50 text-shopify-ink-muted';
}
</script>

<template>
    <Head :title="`Session #${session.id}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-shopify-ink-muted">Status</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-sm font-medium" :class="statusBadge(session.status)">
                            {{ session.status }}
                        </span>
                    </CardContent>
                </Card>
                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-shopify-ink-muted">Progress</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-shopify-ink">{{ progressPercent() }}%</div>
                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-shopify-border-subdued">
                            <div class="h-full rounded-full bg-shopify-green transition-all" :style="{ width: progressPercent() + '%' }"></div>
                        </div>
                        <p class="mt-1 text-xs text-shopify-ink-muted">{{ Number(session.total_infused_ml).toFixed(1) }} / {{ Number(session.target_volume_ml).toLocaleString() }} ml</p>
                    </CardContent>
                </Card>
                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-shopify-ink-muted">Duration</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-shopify-ink">
                            {{ session.ended_at
                                ? Math.round((new Date(session.ended_at).getTime() - new Date(session.started_at).getTime()) / 60000)
                                : Math.round((Date.now() - new Date(session.started_at).getTime()) / 60000) }} min
                        </div>
                        <p class="mt-1 text-xs text-shopify-ink-muted">{{ new Date(session.started_at).toLocaleString() }}</p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <Card class="shadow-polaris-card">
                    <CardHeader>
                        <CardTitle class="text-sm font-medium text-shopify-ink">Patient</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-1 text-sm">
                            <p><span class="text-shopify-ink-muted">Name:</span> {{ session.patient?.name ?? '—' }}</p>
                            <p><span class="text-shopify-ink-muted">MR:</span> {{ session.patient?.mr_number ?? '—' }}</p>
                            <p><span class="text-shopify-ink-muted">Gateway:</span> {{ session.gateway_device?.name ?? '—' }}</p>
                            <p><span class="text-shopify-ink-muted">Node:</span> {{ session.node_device?.name ?? '—' }}</p>
                            <p><span class="text-shopify-ink-muted">Drop Factor:</span> {{ session.drop_factor }} drops/ml</p>
                        </div>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader>
                        <CardTitle class="text-sm font-medium text-shopify-ink">Actions</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="flex gap-2">
                            <Button v-if="session.status === 'active'" @click="endSession" class="bg-shopify-critical text-white hover:bg-red-700">
                                End Session
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Card class="shadow-polaris-card">
                <CardHeader>
                    <CardTitle class="text-sm font-medium text-shopify-ink">DPM Chart</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="h-64">
                        <Line v-if="chartData.length > 1" :data="chartDataset" :options="chartOptions" />
                        <div v-else class="flex h-full items-center justify-center text-sm text-shopify-ink-muted">Insufficient data for chart.</div>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="session.alarms.length > 0" class="shadow-polaris-card">
                <CardHeader>
                    <CardTitle class="text-sm font-medium text-shopify-ink">Alarms ({{ session.alarms.length }})</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="divide-y divide-shopify-border-subdued">
                        <div v-for="alarm in session.alarms" :key="alarm.id" class="flex items-start gap-3 py-2">
                            <span class="mt-0.5 inline-block h-2 w-2 rounded-full" :class="alarm.is_acknowledged ? 'bg-shopify-border' : 'bg-shopify-critical'"></span>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-shopify-ink">{{ alarm.alarm_type.replace(/_/g, ' ') }}</p>
                                <p class="text-xs text-shopify-ink-muted">{{ alarm.message }}</p>
                                <p class="mt-0.5 text-xs text-shopify-ink-muted">{{ new Date(alarm.created_at).toLocaleString() }}</p>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
