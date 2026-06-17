<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Line } from 'vue-chartjs';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Filler } from 'chart.js';
import { useIntervalFn } from '@vueuse/core';
import { ref, computed, onMounted, onUnmounted } from 'vue';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Filler);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
];

interface NodeInfo {
    id: number;
    name: string;
    is_online: boolean;
}

interface PatientRef {
    name: string;
}

interface SessionSummary {
    id: number;
    patient: PatientRef | null;
    target_volume_ml: number;
    total_infused_ml: number;
    status: string;
}

interface Reading {
    drops_per_minute: number;
    received_at: string;
}

interface NodeSlot {
    node: NodeInfo;
    session: SessionSummary | null;
    readings: Reading[];
}

interface Device {
    id: number;
    name: string;
    type: string;
    status: string;
    last_ping_at: string | null;
    is_online: boolean;
}

const props = defineProps<{
    nodeSlots: NodeSlot[];
    activeCount: number;
    totalDevices: number;
    devices: Device[];
    todayVolume: number;
    recentAlarmIds: number[];
}>();

const nodeSlots = ref<NodeSlot[]>(props.nodeSlots);
const activeCount = ref(props.activeCount);
const todayVolume = ref(props.todayVolume);
const devices = ref<Device[]>(props.devices);
const knownAlarmIds = ref<Set<number>>(new Set(props.recentAlarmIds));
const snoozedUntil = ref(0);
let alarmInterval: ReturnType<typeof setInterval> | null = null;

function beep() {
    try {
        const ctx = new (window.AudioContext || (window as any).webkitAudioContext)();
        for (let i = 0; i < 3; i++) {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = 800;
            gain.gain.setValueAtTime(0.3, ctx.currentTime + i * 0.3);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + i * 0.3 + 0.25);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime + i * 0.3);
            osc.stop(ctx.currentTime + i * 0.3 + 0.25);
        }
    } catch {
    }
}

function startAlarm() {
    if (alarmInterval) return;
    beep();
    alarmInterval = setInterval(beep, 3000);
}

function stopAlarm() {
    if (alarmInterval) {
        clearInterval(alarmInterval);
        alarmInterval = null;
    }
}

const snoozeRemaining = (): number => {
    const left = Math.ceil((snoozedUntil.value - Date.now()) / 1000);
    return Math.max(0, left);
};

const isSnoozed = (): boolean => Date.now() < snoozedUntil.value;

let tickInterval: ReturnType<typeof setInterval> | null = null;
const tick = ref(0);

function muteAlarm() {
    stopAlarm();
    snoozedUntil.value = Date.now() + 120000;
    if (!tickInterval) {
        tickInterval = setInterval(() => {
            if (isSnoozed()) {
                tick.value++;
            } else {
                clearInterval(tickInterval!);
                tickInterval = null;
                tick.value = 0;
            }
        }, 1000);
    }
}

onUnmounted(() => {
    stopAlarm();
    if (tickInterval) clearInterval(tickInterval);
});

useIntervalFn(async () => {
    try {
        const res = await fetch('/dashboard/data');
        const data = await res.json();
        activeCount.value = data.activeCount;
        todayVolume.value = data.todayVolume;
        devices.value = data.devices;
        nodeSlots.value = data.nodeSlots;

        if (data.recentAlarmIds?.length) {
            const newIds = data.recentAlarmIds.filter((id: number) => !knownAlarmIds.value.has(id));
            if (newIds.length > 0) {
                newIds.forEach((id: number) => knownAlarmIds.value.add(id));
                if (!isSnoozed()) {
                    startAlarm();
                }
            }
            if (!isSnoozed() && knownAlarmIds.value.size > 0) {
                startAlarm();
            }
        } else {
            stopAlarm();
            snoozedUntil.value = 0;
            knownAlarmIds.value.clear();
        }
    } catch {
    }
}, 5000);

const COLORS = ['#008060', '#2E72D2', '#B98900'];

const themeKey = ref(0);

function cssVar(name: string, fallback = '#000'): string {
    const val = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    if (!val) return fallback;
    const parts = val.split(/\s+/).filter(Boolean);
    if (parts.length === 3) {
        return `hsl(${parts[0]} ${parts[1]} ${parts[2]})`;
    }
    return fallback;
}

onMounted(() => {
    const observer = new MutationObserver(() => { themeKey.value++; });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    onUnmounted(() => observer.disconnect());
});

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

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: { duration: 300 },
    plugins: {
        legend: { display: false },
        tooltip: { enabled: true, backgroundColor: cssVar('--card', '#202223') },
    },
    scales: {
        x: {
            display: true,
            grid: { display: false },
            ticks: { font: { size: 9 }, color: cssVar('--muted-foreground', '#6D7175'), maxTicksLimit: 4 },
        },
        y: {
            display: true,
            beginAtZero: true,
            grid: { color: cssVar('--border', '#E4E5E7') },
            ticks: { font: { size: 9 }, color: cssVar('--muted-foreground', '#6D7175'), maxTicksLimit: 4 },
        },
    },
    interaction: {
        intersect: false,
        mode: 'index' as const,
    },
}));

function canComplete(session: SessionSummary) {
    return (session.status === 'active' || session.status === 'alarm') && session.total_infused_ml >= session.target_volume_ml;
}

function completeSession(session: SessionSummary) {
    if (confirm('Target volume reached. Complete this session?')) {
        router.post(`/sessions/${session.id}/end`, {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <!-- Top stat bar -->
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-1 pt-3">
                        <CardTitle class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Active</CardTitle>
                    </CardHeader>
                    <CardContent class="pb-3">
                        <div class="text-2xl font-bold text-card-foreground">{{ activeCount }}</div>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-1 pt-3">
                        <CardTitle class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Volume Today</CardTitle>
                    </CardHeader>
                    <CardContent class="pb-3">
                        <div class="text-2xl font-bold text-card-foreground">{{ todayVolume.toLocaleString() }} <span class="text-sm font-normal text-muted-foreground">ml</span></div>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-1 pt-3">
                        <CardTitle class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Devices</CardTitle>
                    </CardHeader>
                    <CardContent class="pb-3">
                        <div class="text-2xl font-bold text-card-foreground">{{ devices.length }}</div>
                    </CardContent>
                </Card>

                <Card class="shadow-polaris-card">
                    <CardHeader class="pb-1 pt-3">
                        <CardTitle class="text-xs font-medium text-muted-foreground uppercase tracking-wide">Online</CardTitle>
                    </CardHeader>
                    <CardContent class="pb-3">
                        <div class="text-2xl font-bold text-primary">{{ devices.filter((d) => d.is_online).length }}</div>
                    </CardContent>
                </Card>
            </div>

            <!-- Alarm bar -->
            <div v-if="alarmInterval || isSnoozed()" class="flex items-center justify-between rounded-lg border px-4 py-2 shadow-polaris-card" :class="alarmInterval ? 'border-destructive/30 bg-destructive/10' : 'border-border bg-card'">
                <div class="flex items-center gap-2 text-sm">
                    <span v-if="alarmInterval" class="inline-block h-2.5 w-2.5 animate-pulse rounded-full bg-destructive"></span>
                    <span :class="alarmInterval ? 'text-destructive font-medium' : 'text-muted-foreground'">
                        {{ alarmInterval ? 'Alarm active' : 'Alarm snoozed (' + snoozeRemaining() + 's)' }}
                    </span>
                </div>
                <button v-if="alarmInterval" @click="muteAlarm" class="rounded bg-muted px-3 py-1 text-xs font-medium text-foreground transition-colors hover:bg-accent">
                    Snooze 120s
                </button>
            </div>

            <!-- Central Monitor — always 3 slots, one per node -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div v-for="(slot, idx) in nodeSlots" :key="slot.node.id" class="flex flex-col gap-3">
                    <!-- Slot header -->
                    <div class="flex items-center justify-between rounded-lg border border-border bg-card px-4 py-2.5 shadow-polaris-card">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold text-white" :style="{ backgroundColor: COLORS[idx % COLORS.length] }">
                                {{ slot.session?.patient?.name?.charAt(0) ?? slot.node.name.charAt(0) }}
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-card-foreground leading-tight">{{ slot.session?.patient?.name ?? slot.node.name }}</span>
                                    <span class="inline-block h-2 w-2 rounded-full" :class="slot.session ? 'bg-primary' : 'bg-border'"></span>
                                </div>
                                <div class="text-xs text-muted-foreground">{{ slot.node.name }}</div>
                            </div>
                        </div>
                        <div v-if="slot.session" class="flex items-center gap-2">
                            <button v-if="canComplete(slot.session)" @click="completeSession(slot.session)" class="rounded bg-primary px-2.5 py-1 text-xs font-medium text-primary-foreground hover:bg-primary/90">Complete</button>
                            <Link :href="`/sessions/${slot.session.id}`" class="rounded px-2 py-1 text-xs font-medium text-primary hover:bg-accent transition-colors">View</Link>
                        </div>
                    </div>

                    <!-- Live chart / Standby -->
                    <Card class="shadow-polaris-card flex-1">
                        <CardContent class="p-3">
                            <div v-if="slot.session" class="h-36">
                                <Line
                                    v-if="slot.readings.length > 1"
                                    :key="themeKey"
                                    :data="chartData(slot.readings, COLORS[idx % COLORS.length])"
                                    :options="chartOptions"
                                />
                                <div v-else class="flex h-full items-center justify-center text-xs text-muted-foreground">
                                    Awaiting data...
                                </div>
                            </div>
                            <div v-else class="flex h-full items-center justify-center">
                                <div class="text-center">
                                    <div class="text-3xl text-border mb-1">○</div>
                                    <div class="text-xs text-muted-foreground">Standby — No active session</div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Info bar (only if session exists) -->
                    <div v-if="slot.session" class="rounded-lg border border-border bg-card px-4 py-2.5 shadow-polaris-card">
                        <div class="flex items-center justify-between text-xs text-muted-foreground">
                            <span>Target <strong class="text-card-foreground">{{ Number(slot.session.target_volume_ml).toLocaleString() }} ml</strong></span>
                            <span>Infused <strong class="text-card-foreground">{{ Number(slot.session.total_infused_ml).toFixed(1) }} ml</strong></span>
                            <span class="font-semibold" :class="slot.session.total_infused_ml >= slot.session.target_volume_ml ? 'text-destructive' : 'text-primary'">
                                {{ Math.round((slot.session.total_infused_ml / slot.session.target_volume_ml) * 100) }}%
                            </span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                            <div class="h-full rounded-full transition-all duration-500" :style="{ width: Math.min(100, (slot.session.total_infused_ml / slot.session.target_volume_ml) * 100) + '%', backgroundColor: COLORS[idx % COLORS.length] }"></div>
                        </div>
                    </div>

                    <!-- Standby bar -->
                    <div v-else class="rounded-lg border border-dashed border-border bg-card px-4 py-2.5 shadow-polaris-card">
                        <div class="flex items-center justify-center text-xs text-muted-foreground">
                            <Link href="/admission" class="font-medium text-primary underline underline-offset-2">Assign</Link>
                            <span class="mx-1">a session to this node</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
