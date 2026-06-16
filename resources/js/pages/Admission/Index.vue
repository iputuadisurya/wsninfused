<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { ref, computed } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admission', href: '/admission' },
];

interface NodeDevice {
    id: number;
    name: string;
    in_use?: boolean;
}

interface Gateway {
    id: number;
    name: string;
    nodes: NodeDevice[];
}

const props = defineProps<{
    gateways: Gateway[];
}>();

const form = ref({
    patient_name: '',
    patient_mr_number: '',
    patient_date_of_birth: '',
    patient_gender: '',
    patient_phone: '',
    gateway_device_id: props.gateways.length > 0 ? props.gateways[0].id : null,
    node_device_id: null as number | null,
    target_volume_ml: 500,
    drop_factor: 20,
});

const errors = ref<Record<string, string>>({});
const processing = ref(false);

const selectedGateway = computed(() => props.gateways.find((g) => g.id === form.value.gateway_device_id));

const availableNodes = computed(() => selectedGateway.value?.nodes ?? []);

const freeNodes = computed(() => availableNodes.value.filter((n) => !n.in_use));

const canSubmit = computed(
    () =>
        form.value.patient_name &&
        form.value.gateway_device_id &&
        form.value.node_device_id &&
        form.value.target_volume_ml > 0 &&
        !availableNodes.value.find((n) => n.id === form.value.node_device_id)?.in_use,
);

function onGatewayChange() {
    const firstFree = freeNodes.value.length > 0 ? freeNodes.value[0] : availableNodes.value[0];
    form.value.node_device_id = firstFree?.id ?? null;
}

function submit() {
    if (!canSubmit.value || processing.value) return;
    processing.value = true;
    errors.value = {};

    router.post('/admission/start-session', form.value, {
        preserveScroll: true,
        onSuccess: () => {
            form.value = {
                patient_name: '',
                patient_mr_number: '',
                patient_date_of_birth: '',
                patient_gender: '',
                patient_phone: '',
                gateway_device_id: props.gateways.length > 0 ? props.gateways[0].id : null,
                node_device_id: null,
                target_volume_ml: 500,
                drop_factor: 20,
            };
        },
        onError: (errs) => {
            errors.value = errs as Record<string, string>;
        },
        onFinish: () => {
            processing.value = false;
        },
    });
}
</script>

<template>
    <Head title="New Admission" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-3xl p-4">
            <Card class="shadow-polaris-card">
                <CardHeader>
                    <CardTitle class="text-base font-semibold text-shopify-ink">New Admission</CardTitle>
                </CardHeader>
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-6">
                        <div>
                            <h3 class="mb-3 text-sm font-semibold text-shopify-ink">Patient Information</h3>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div class="space-y-1.5 md:col-span-2">
                                    <Label for="patient_name">Full Name <span class="text-shopify-ink-muted">(required)</span></Label>
                                    <Input id="patient_name" v-model="form.patient_name" placeholder="Enter patient name" />
                                    <p v-if="errors.patient_name" class="text-xs text-shopify-critical">{{ errors.patient_name }}</p>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="patient_mr_number">MR Number</Label>
                                    <Input id="patient_mr_number" v-model="form.patient_mr_number" placeholder="Auto-generated if empty" />
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="patient_date_of_birth">Date of Birth</Label>
                                    <Input id="patient_date_of_birth" v-model="form.patient_date_of_birth" type="date" />
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="patient_gender">Gender</Label>
                                    <select id="patient_gender" v-model="form.patient_gender" class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50">
                                        <option value="">Select gender</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="patient_phone">Phone</Label>
                                    <Input id="patient_phone" v-model="form.patient_phone" placeholder="Phone number" />
                                </div>
                            </div>
                        </div>

                        <hr class="border-shopify-border-subdued" />

                        <div>
                            <h3 class="mb-3 text-sm font-semibold text-shopify-ink">Device Assignment</h3>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div class="space-y-1.5">
                                    <Label for="gateway_device_id">Gateway Device <span class="text-shopify-ink-muted">(required)</span></Label>
                                    <select id="gateway_device_id" v-model="form.gateway_device_id" @change="onGatewayChange" class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50">
                                        <option v-for="g in gateways" :key="g.id" :value="g.id">{{ g.name }}</option>
                                    </select>
                                    <p v-if="errors.gateway_device_id" class="text-xs text-shopify-critical">{{ errors.gateway_device_id }}</p>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="node_device_id">Assigned Node <span class="text-shopify-ink-muted">(required)</span></Label>
                                    <select id="node_device_id" v-model="form.node_device_id" class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50">
                                        <option v-if="availableNodes.length === 0" :value="null">No nodes available</option>
                                        <option v-for="node in availableNodes" :key="node.id" :value="node.id" :disabled="node.in_use">
                                            {{ node.name }}{{ node.in_use ? ' (in use)' : '' }}
                                        </option>
                                    </select>
                                    <p v-if="errors.node_device_id" class="text-xs text-shopify-critical">{{ errors.node_device_id }}</p>
                                    <p v-if="freeNodes.length === 0 && availableNodes.length > 0" class="text-xs text-shopify-critical">All nodes are currently in use in active sessions.</p>
                                </div>
                            </div>
                        </div>

                        <hr class="border-shopify-border-subdued" />

                        <div>
                            <h3 class="mb-3 text-sm font-semibold text-shopify-ink">Session Configuration</h3>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div class="space-y-1.5">
                                    <Label for="target_volume_ml">Target Volume (ml) <span class="text-shopify-ink-muted">(required)</span></Label>
                                    <Input id="target_volume_ml" v-model.number="form.target_volume_ml" type="number" min="1" placeholder="e.g. 500" />
                                    <p v-if="errors.target_volume_ml" class="text-xs text-shopify-critical">{{ errors.target_volume_ml }}</p>
                                </div>
                                <div class="space-y-1.5">
                                    <Label for="drop_factor">Drop Factor (drops/ml) <span class="text-shopify-ink-muted">(required)</span></Label>
                                    <Input id="drop_factor" v-model.number="form.drop_factor" type="number" min="1" max="100" />
                                    <p class="text-xs text-shopify-ink-muted">Standard: 20 (macrodrip) or 60 (microdrip)</p>
                                    <p v-if="errors.drop_factor" class="text-xs text-shopify-critical">{{ errors.drop_factor }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <Button type="submit" :disabled="!canSubmit || processing" class="bg-shopify-green text-white hover:bg-[#00A47C]">
                                {{ processing ? 'Starting...' : 'Start Session' }}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
