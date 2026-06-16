<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Patients', href: '/patients' },
];

interface Patient {
    id: number;
    mr_number: string;
    name: string;
    phone: string | null;
    date_of_birth: string | null;
    gender: string | null;
    sessions_count: number;
    created_at: string;
}

interface PaginatedData {
    data: Patient[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

const props = defineProps<{
    patients: PaginatedData;
}>();

const showForm = ref(false);
const editingPatient = ref<Patient | null>(null);
const form = ref({
    name: '',
    mr_number: '',
    date_of_birth: '',
    gender: '',
    phone: '',
    address: '',
    notes: '',
});
const search = ref('');

function openCreate() {
    editingPatient.value = null;
    form.value = { name: '', mr_number: '', date_of_birth: '', gender: '', phone: '', address: '', notes: '' };
    showForm.value = true;
}

function openEdit(patient: Patient) {
    editingPatient.value = patient;
    form.value = {
        name: patient.name,
        mr_number: patient.mr_number,
        date_of_birth: patient.date_of_birth ?? '',
        gender: patient.gender ?? '',
        phone: patient.phone ?? '',
        address: '',
        notes: '',
    };
    showForm.value = true;
}

function submit() {
    if (editingPatient.value) {
        router.put(`/patients/${editingPatient.value.id}`, form.value, {
            preserveScroll: true,
            onSuccess: () => { showForm.value = false; editingPatient.value = null; },
        });
    } else {
        router.post('/patients', form.value, {
            preserveScroll: true,
            onSuccess: () => { showForm.value = false; },
        });
    }
}

function deletePatient(patient: Patient) {
    if (confirm(`Delete patient "${patient.name}"?`)) {
        router.delete(`/patients/${patient.id}`, { preserveScroll: true });
    }
}

function goToPage(page: number) {
    router.get('/patients', { page, search: search.value }, { preserveState: true, preserveScroll: true });
}

const statusBadgeClass = 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium bg-green-50 text-shopify-green';
</script>

<template>
    <Head title="Patients" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-4 p-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-shopify-ink">Patients</h2>
                    <p class="text-sm text-shopify-ink-muted">{{ patients.total }} total patients</p>
                </div>
                <Button @click="openCreate" class="bg-shopify-green text-white hover:bg-[#00A47C]">
                    Add Patient
                </Button>
            </div>

            <Card class="shadow-polaris-card">
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-shopify-border-subdued bg-shopify-canvas-subdued text-xs font-semibold uppercase text-shopify-ink-muted">
                                    <th class="px-4 py-2.5">MR Number</th>
                                    <th class="px-4 py-2.5">Name</th>
                                    <th class="px-4 py-2.5">Gender</th>
                                    <th class="px-4 py-2.5">Phone</th>
                                    <th class="px-4 py-2.5">Sessions</th>
                                    <th class="px-4 py-2.5">Created</th>
                                    <th class="px-4 py-2.5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="patient in patients.data" :key="patient.id" class="border-b border-shopify-border-subdued hover:bg-shopify-canvas-subdued">
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ patient.mr_number }}</td>
                                    <td class="px-4 py-2.5 font-medium">{{ patient.name }}</td>
                                    <td class="px-4 py-2.5 text-shopify-ink-muted">{{ patient.gender || '—' }}</td>
                                    <td class="px-4 py-2.5 text-shopify-ink-muted">{{ patient.phone || '—' }}</td>
                                    <td class="px-4 py-2.5"><span :class="statusBadgeClass">{{ patient.sessions_count }}</span></td>
                                    <td class="px-4 py-2.5 text-xs text-shopify-ink-muted">{{ new Date(patient.created_at).toLocaleDateString() }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button @click="openEdit(patient)" class="mr-2 text-xs font-medium text-shopify-green hover:underline">Edit</button>
                                        <button @click="deletePatient(patient)" class="text-xs font-medium text-shopify-critical hover:underline">Delete</button>
                                    </td>
                                </tr>
                                <tr v-if="patients.data.length === 0">
                                    <td colspan="7" class="px-4 py-8 text-center text-sm text-shopify-ink-muted">No patients found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="patients.last_page > 1" class="flex items-center justify-between border-t border-shopify-border-subdued px-4 py-3">
                        <span class="text-xs text-shopify-ink-muted">Page {{ patients.current_page }} of {{ patients.last_page }}</span>
                        <div class="flex gap-1">
                            <button :disabled="patients.current_page <= 1" @click="goToPage(patients.current_page - 1)" class="rounded border border-shopify-border px-2.5 py-1 text-xs font-medium text-shopify-ink hover:bg-shopify-canvas-subdued disabled:opacity-50">Previous</button>
                            <button :disabled="patients.current_page >= patients.last_page" @click="goToPage(patients.current_page + 1)" class="rounded border border-shopify-border px-2.5 py-1 text-xs font-medium text-shopify-ink hover:bg-shopify-canvas-subdued disabled:opacity-50">Next</button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40">
                <Card class="w-full max-w-lg shadow-polaris-elevated">
                    <CardHeader>
                        <CardTitle class="text-base font-semibold text-shopify-ink">{{ editingPatient ? 'Edit Patient' : 'Add Patient' }}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form @submit.prevent="submit" class="space-y-4">
                            <div class="space-y-1.5">
                                <label class="text-sm font-medium text-shopify-ink">Full Name <span class="text-shopify-ink-muted">(required)</span></label>
                                <Input v-model="form.name" placeholder="Patient name" required />
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium text-shopify-ink">MR Number</label>
                                    <Input v-model="form.mr_number" placeholder="Auto" />
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium text-shopify-ink">Date of Birth</label>
                                    <Input v-model="form.date_of_birth" type="date" />
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium text-shopify-ink">Gender</label>
                                    <select v-model="form.gender" class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring">
                                        <option value="">Select</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-sm font-medium text-shopify-ink">Phone</label>
                                    <Input v-model="form.phone" placeholder="Phone" />
                                </div>
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="showForm = false" class="rounded-md border border-shopify-border px-3 py-1.5 text-sm font-medium text-shopify-ink hover:bg-shopify-canvas-subdued">Cancel</button>
                                <Button type="submit" class="bg-shopify-green text-white hover:bg-[#00A47C]">{{ editingPatient ? 'Update' : 'Create' }}</Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
