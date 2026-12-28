<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    Boxes,
    CheckCircle2,
    Clock,
    Cog,
    Edit2,
    Eye,
    Factory,
    Filter,
    HardHat,
    History,
    ImagePlus,
    Layers,
    Plus,
    Search,
    ShieldAlert,
    Sliders,
    Sparkles,
    Trash2,
    Wrench,
    X,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

interface MachineMaintenanceLogItem {
    id: number;
    maintenance_type: string;
    issue_description: string;
    technician_name: string | null;
    started_at: string;
    completed_at: string | null;
    status: string;
    cost: number | string;
    spare_parts_used: string | null;
    notes: string | null;
    created_at: string;
}

interface SparePartLedgerItem {
    id: number;
    quantity_out: number | string;
    unit_cost: number | string;
    purpose: string | null;
    created_at: string;
    sparePart?: { name: string; uom: string; section: string };
}

interface MachineItem {
    id: number;
    code: string;
    name: string;
    brand: string | null;
    model_number: string | null;
    serial_number: string | null;
    stage: 'PM' | 'DESIGN' | 'QC';
    line_location: string | null;
    capacity_per_hour: number | null;
    status: 'operational' | 'idle' | 'maintenance' | 'breakdown';
    purchase_date: string | null;
    last_serviced_at: string | null;
    notes: string | null;
    image_path: string | null;
    image_url?: string | null;
    maintenance_logs?: MachineMaintenanceLogItem[];
    spare_part_ledgers?: SparePartLedgerItem[];
}

interface SparePartOption {
    id: number;
    code: string;
    name: string;
    section: string;
    uom: string;
    current_stock: number | string;
    unit_price: number | string;
}

const props = defineProps<{
    machines: MachineItem[];
    stats: {
        total: number;
        operational: number;
        idle: number;
        maintenance: number;
        breakdown: number;
    };
    filters: {
        status: string;
        stage: string;
        search: string;
    };
    spareParts: SparePartOption[];
}>();

const searchQuery = ref(props.filters.search || '');
const selectedStatus = ref(props.filters.status || '');
const selectedStage = ref(props.filters.stage || '');

// Modals
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showStatusModal = ref(false);
const showServiceModal = ref(false);
const showCompleteServiceModal = ref(false);
const showHistoryModal = ref(false);
const previewImageModal = ref<string | null>(null);
const imagePreview = ref<string | null>(null);

const activeMachine = ref<MachineItem | null>(null);
const activeLog = ref<MachineMaintenanceLogItem | null>(null);

// Forms
const createForm = useForm<{
    code: string;
    name: string;
    brand: string;
    model_number: string;
    serial_number: string;
    stage: 'PM' | 'DESIGN' | 'QC';
    line_location: string;
    capacity_per_hour: number;
    purchase_date: string;
    status: 'operational' | 'idle' | 'maintenance' | 'breakdown';
    notes: string;
    image: File | null;
}>({
    code: '',
    name: '',
    brand: '',
    model_number: '',
    serial_number: '',
    stage: 'PM',
    line_location: 'Main Floor Line 1',
    capacity_per_hour: 1000,
    purchase_date: '',
    status: 'operational',
    notes: '',
    image: null,
});

const editForm = useForm<{
    name: string;
    brand: string;
    model_number: string;
    serial_number: string;
    stage: 'PM' | 'DESIGN' | 'QC';
    line_location: string;
    capacity_per_hour: number;
    purchase_date: string;
    status: 'operational' | 'idle' | 'maintenance' | 'breakdown';
    notes: string;
    image: File | null;
}>({
    name: '',
    brand: '',
    model_number: '',
    serial_number: '',
    stage: 'PM',
    line_location: '',
    capacity_per_hour: 0,
    purchase_date: '',
    status: 'operational',
    notes: '',
    image: null,
});

const statusForm = useForm({
    status: 'operational',
    notes: '',
});

const serviceForm = useForm({
    maintenance_type: 'breakdown',
    issue_description: '',
    technician_name: '',
    started_at: new Date().toISOString().split('T')[0],
    cost: 0,
    spare_parts_used: '',
    notes: '',
    set_status: 'maintenance',
});

const completeServiceForm = useForm({
    completed_at: new Date().toISOString().split('T')[0],
    cost: 0,
    spare_parts_used: '',
    notes: '',
});

const applyFilters = () => {
    router.get(
        route('machines.index'),
        {
            status: selectedStatus.value,
            stage: selectedStage.value,
            search: searchQuery.value,
        },
        { preserveState: true, replace: true }
    );
};

const filterByStatus = (st: string) => {
    selectedStatus.value = selectedStatus.value === st ? '' : st;
    applyFilters();
};

const filterByStage = (stg: string) => {
    selectedStage.value = selectedStage.value === stg ? '' : stg;
    applyFilters();
};

const clearSearch = () => {
    searchQuery.value = '';
    applyFilters();
};

const onImageSelected = (event: Event, targetForm: 'create' | 'edit') => {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (targetForm === 'create') {
            createForm.image = file;
        } else {
            editForm.image = file;
        }
        imagePreview.value = URL.createObjectURL(file);
    }
};

// Open Modals
const openCreateModal = () => {
    createForm.reset();
    createForm.code = 'MC-' + (props.stats.total + 1).toString().padStart(2, '0');
    createForm.image = null;
    imagePreview.value = null;
    showCreateModal.value = true;
};

const openEditModal = (m: MachineItem) => {
    activeMachine.value = m;
    editForm.name = m.name;
    editForm.brand = m.brand || '';
    editForm.model_number = m.model_number || '';
    editForm.serial_number = m.serial_number || '';
    editForm.stage = m.stage;
    editForm.line_location = m.line_location || '';
    editForm.capacity_per_hour = m.capacity_per_hour || 0;
    editForm.purchase_date = m.purchase_date || '';
    editForm.status = m.status;
    editForm.notes = m.notes || '';
    editForm.image = null;
    imagePreview.value = m.image_path ? `/storage/${m.image_path}` : null;
    showEditModal.value = true;
};

const openStatusModal = (m: MachineItem) => {
    activeMachine.value = m;
    statusForm.status = m.status;
    statusForm.notes = '';
    showStatusModal.value = true;
};

const openServiceModal = (m: MachineItem) => {
    activeMachine.value = m;
    serviceForm.reset();
    serviceForm.started_at = new Date().toISOString().split('T')[0];
    serviceForm.set_status = 'maintenance';
    showServiceModal.value = true;
};

const openCompleteServiceModal = (m: MachineItem, log: MachineMaintenanceLogItem) => {
    activeMachine.value = m;
    activeLog.value = log;
    completeServiceForm.completed_at = new Date().toISOString().split('T')[0];
    completeServiceForm.cost = Number(log.cost || 0);
    completeServiceForm.spare_parts_used = log.spare_parts_used || '';
    completeServiceForm.notes = log.notes || '';
    showCompleteServiceModal.value = true;
};

const openHistoryModal = (m: MachineItem) => {
    activeMachine.value = m;
    showHistoryModal.value = true;
};

// Submits
const submitCreate = () => {
    createForm.post(route('machines.store'), {
        forceFormData: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
            imagePreview.value = null;
        },
    });
};

const submitEdit = () => {
    if (!activeMachine.value) return;
    editForm
        .transform((data) => ({
            ...data,
            _method: 'PATCH',
        }))
        .post(route('machines.update', activeMachine.value.id), {
            forceFormData: true,
            onSuccess: () => {
                showEditModal.value = false;
                activeMachine.value = null;
                imagePreview.value = null;
            },
        });
};

const submitStatus = () => {
    if (!activeMachine.value) return;
    statusForm.post(route('machines.update-status', activeMachine.value.id), {
        onSuccess: () => {
            showStatusModal.value = false;
            activeMachine.value = null;
        },
    });
};

const removeMachine = (m: MachineItem) => {
    if (confirm(`Delete or archive machine "${m.name} (${m.code})"?`)) {
        router.delete(route('machines.destroy', m.id), { preserveScroll: true });
    }
};

const submitService = () => {
    if (!activeMachine.value) return;
    serviceForm.post(route('machines.maintenance-logs.store', activeMachine.value.id), {
        onSuccess: () => {
            showServiceModal.value = false;
            serviceForm.reset();
            activeMachine.value = null;
        },
    });
};

const submitCompleteService = () => {
    if (!activeLog.value) return;
    completeServiceForm.post(route('machines.maintenance-logs.complete', activeLog.value.id), {
        onSuccess: () => {
            showCompleteServiceModal.value = false;
            completeServiceForm.reset();
            activeLog.value = null;
            activeMachine.value = null;
        },
    });
};

// Status Helpers
const getStatusBadge = (status: string) => {
    switch (status) {
        case 'operational':
            return { label: 'Operational (Active)', bg: 'bg-emerald-50 text-emerald-800 border-emerald-200', dot: 'bg-emerald-500 animate-pulse' };
        case 'idle':
            return { label: 'Idle / Stop (Store Stock)', bg: 'bg-amber-50 text-amber-800 border-amber-200', dot: 'bg-amber-500' };
        case 'maintenance':
            return { label: 'Under Servicing', bg: 'bg-indigo-50 text-indigo-800 border-indigo-200', dot: 'bg-indigo-500 animate-pulse' };
        case 'breakdown':
            return { label: 'Breakdown / Down', bg: 'bg-rose-50 text-rose-800 border-rose-200', dot: 'bg-rose-500 animate-ping' };
        default:
            return { label: status, bg: 'bg-slate-50 text-slate-700 border-slate-200', dot: 'bg-slate-400' };
    }
};

const getStageBadge = (stage: string) => {
    switch (stage) {
        case 'PM':
            return { label: 'Material Prep', bg: 'bg-sky-100 text-sky-800' };
        case 'DESIGN':
            return { label: 'Design & Machining', bg: 'bg-purple-100 text-purple-800' };
        case 'QC':
            return { label: 'Quality & Packing', bg: 'bg-emerald-100 text-emerald-800' };
        default:
            return { label: stage, bg: 'bg-slate-100 text-slate-800' };
    }
};
</script>

<template>
    <Head title="Factory Machines Health &amp; Maintenance Board — Alam Buttons Ltd." />

    <ErpLayout title="Factory Machines &amp; Health Registry">
        <div class="space-y-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <!-- Header Banner -->
            <PageHeader
                title="Factory Machines &amp; Plant Health Registry"
                description="Live operational monitoring, servicing schedules, breakdown logs, and store reserve machine tracking for Alam Buttons Ltd."
            >
                <template #actions>
                    <div class="flex items-center gap-2">
                        <Link
                            :href="route('monthly-parts-statements.index')"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                        >
                            <Wrench class="h-4 w-4 text-emerald-600" />
                            <span>Spare Parts Store</span>
                        </Link>
                        <button
                            type="button"
                            @click="openCreateModal"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 transition-colors"
                        >
                            <Plus class="h-4 w-4" />
                            <span>+ Add New Machine</span>
                        </button>
                    </div>
                </template>
            </PageHeader>

            <!-- 5 KPI Status Summary Cards -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                <!-- Total Machines -->
                <div
                    class="rounded-2xl border p-4 shadow-xs transition-all cursor-pointer"
                    :class="selectedStatus === '' ? 'border-slate-800 bg-slate-900 text-white' : 'border-slate-200 bg-white hover:border-slate-300'"
                    @click="filterByStatus('')"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="selectedStatus === '' ? 'text-slate-300' : 'text-slate-500'">Total Machines</span>
                        <Factory class="h-4 w-4" :class="selectedStatus === '' ? 'text-slate-300' : 'text-slate-400'" />
                    </div>
                    <p class="mt-2 text-2xl font-mono font-black">{{ stats.total }}</p>
                    <span class="text-[11px]" :class="selectedStatus === '' ? 'text-slate-300' : 'text-slate-500'">Registered in factory</span>
                </div>

                <!-- Operational -->
                <div
                    class="rounded-2xl border p-4 shadow-xs transition-all cursor-pointer"
                    :class="selectedStatus === 'operational' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-emerald-200 bg-emerald-50/50 hover:bg-emerald-50'"
                    @click="filterByStatus('operational')"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="selectedStatus === 'operational' ? 'text-emerald-100' : 'text-emerald-800'">🟢 Active (Running)</span>
                        <Activity class="h-4 w-4" :class="selectedStatus === 'operational' ? 'text-emerald-100' : 'text-emerald-600'" />
                    </div>
                    <p class="mt-2 text-2xl font-mono font-black" :class="selectedStatus === 'operational' ? 'text-white' : 'text-emerald-700'">{{ stats.operational }}</p>
                    <span class="text-[11px]" :class="selectedStatus === 'operational' ? 'text-emerald-100' : 'text-emerald-600'">In full production</span>
                </div>

                <!-- Idle / Store Stock -->
                <div
                    class="rounded-2xl border p-4 shadow-xs transition-all cursor-pointer"
                    :class="selectedStatus === 'idle' ? 'border-amber-600 bg-amber-600 text-white' : 'border-amber-200 bg-amber-50/50 hover:bg-amber-50'"
                    @click="filterByStatus('idle')"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="selectedStatus === 'idle' ? 'text-amber-100' : 'text-amber-800'">🟡 Stop / Store Reserve</span>
                        <Clock class="h-4 w-4" :class="selectedStatus === 'idle' ? 'text-amber-100' : 'text-amber-600'" />
                    </div>
                    <p class="mt-2 text-2xl font-mono font-black" :class="selectedStatus === 'idle' ? 'text-white' : 'text-amber-700'">{{ stats.idle }}</p>
                    <span class="text-[11px]" :class="selectedStatus === 'idle' ? 'text-amber-100' : 'text-amber-600'">Standby / Off-shift</span>
                </div>

                <!-- Under Maintenance -->
                <div
                    class="rounded-2xl border p-4 shadow-xs transition-all cursor-pointer"
                    :class="selectedStatus === 'maintenance' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-indigo-200 bg-indigo-50/50 hover:bg-indigo-50'"
                    @click="filterByStatus('maintenance')"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="selectedStatus === 'maintenance' ? 'text-indigo-100' : 'text-indigo-800'">🔧 Under Servicing</span>
                        <Wrench class="h-4 w-4" :class="selectedStatus === 'maintenance' ? 'text-indigo-100' : 'text-indigo-600'" />
                    </div>
                    <p class="mt-2 text-2xl font-mono font-black" :class="selectedStatus === 'maintenance' ? 'text-white' : 'text-indigo-700'">{{ stats.maintenance }}</p>
                    <span class="text-[11px]" :class="selectedStatus === 'maintenance' ? 'text-indigo-100' : 'text-indigo-600'">Routine / Parts change</span>
                </div>

                <!-- Breakdown -->
                <div
                    class="rounded-2xl border p-4 shadow-xs transition-all cursor-pointer col-span-2 sm:col-span-1"
                    :class="selectedStatus === 'breakdown' ? 'border-rose-600 bg-rose-600 text-white' : 'border-rose-200 bg-rose-50/50 hover:bg-rose-50'"
                    @click="filterByStatus('breakdown')"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="selectedStatus === 'breakdown' ? 'text-rose-100' : 'text-rose-800'">🔴 Breakdown</span>
                        <AlertTriangle class="h-4 w-4" :class="selectedStatus === 'breakdown' ? 'text-rose-100' : 'text-rose-600'" />
                    </div>
                    <p class="mt-2 text-2xl font-mono font-black" :class="selectedStatus === 'breakdown' ? 'text-white' : 'text-rose-700'">{{ stats.breakdown }}</p>
                    <span class="text-[11px]" :class="selectedStatus === 'breakdown' ? 'text-rose-100' : 'text-rose-600'">Requires urgent mechanic</span>
                </div>
            </div>

            <!-- Filters & Search Toolbar -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <!-- Search Input -->
                <div class="relative flex-1 max-w-md">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search machine name, code, brand, line location..."
                        class="w-full rounded-xl border-slate-300 pl-9 pr-9 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                        @keyup.enter="applyFilters"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                        @click="clearSearch"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <!-- Stage Filter Pills -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-colors"
                        :class="selectedStage === '' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        @click="filterByStage('')"
                    >
                        All Stages
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-colors"
                        :class="selectedStage === 'PM' ? 'bg-sky-700 text-white' : 'bg-sky-50 text-sky-800 hover:bg-sky-100'"
                        @click="filterByStage('PM')"
                    >
                        Material Prep (PM)
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-colors"
                        :class="selectedStage === 'DESIGN' ? 'bg-purple-700 text-white' : 'bg-purple-50 text-purple-800 hover:bg-purple-100'"
                        @click="filterByStage('DESIGN')"
                    >
                        Design &amp; Machining
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-colors"
                        :class="selectedStage === 'QC' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                        @click="filterByStage('QC')"
                    >
                        Quality &amp; Packing
                    </button>
                </div>
            </div>

            <!-- Machines Grid Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                    v-for="m in machines"
                    :key="m.id"
                    class="rounded-2xl border bg-white p-5 shadow-xs transition-all hover:shadow-md flex flex-col justify-between"
                    :class="{
                        'border-emerald-300 ring-1 ring-emerald-400/20': m.status === 'operational',
                        'border-amber-300 bg-amber-50/10': m.status === 'idle',
                        'border-indigo-300 ring-1 ring-indigo-400/30': m.status === 'maintenance',
                        'border-rose-400 bg-rose-50/20 ring-2 ring-rose-400/30': m.status === 'breakdown',
                    }"
                >
                    <div>
                        <!-- Header: Image Thumbnail, Code & Live Status Badge -->
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                            <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                <!-- Machine Image / Visual Placeholder -->
                                <div
                                    class="relative h-14 w-14 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 flex items-center justify-center cursor-pointer group shadow-xs"
                                    @click="m.image_path ? (previewImageModal = `/storage/${m.image_path}`) : null"
                                >
                                    <img
                                        v-if="m.image_path"
                                        :src="`/storage/${m.image_path}`"
                                        :alt="m.name"
                                        class="h-full w-full object-cover transition-transform group-hover:scale-105"
                                    />
                                    <div v-else class="flex flex-col items-center justify-center text-slate-400">
                                        <Cog v-if="m.stage === 'DESIGN'" class="h-6 w-6 text-indigo-500" />
                                        <Layers v-else-if="m.stage === 'PM'" class="h-6 w-6 text-emerald-500" />
                                        <ShieldAlert v-else class="h-6 w-6 text-purple-500" />
                                    </div>
                                    <div v-if="m.image_path" class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                        <Eye class="h-4 w-4" />
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800 border border-slate-200">
                                        {{ m.code }}
                                    </span>
                                    <h3 class="mt-1 text-sm font-bold text-slate-900 leading-tight truncate" :title="m.name">
                                        {{ m.name }}
                                    </h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                                        {{ m.brand || 'Standard Unit' }} {{ m.model_number ? '• ' + m.model_number : '' }}
                                    </p>
                                </div>
                            </div>

                            <div class="text-right flex flex-col items-end gap-1 shrink-0">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                    :class="getStatusBadge(m.status).bg"
                                >
                                    <span class="h-2 w-2 rounded-full" :class="getStatusBadge(m.status).dot" />
                                    <span>{{ getStatusBadge(m.status).label }}</span>
                                </span>
                                <span
                                    class="rounded px-2 py-0.5 text-[10px] font-bold"
                                    :class="getStageBadge(m.stage).bg"
                                >
                                    {{ getStageBadge(m.stage).label }}
                                </span>
                            </div>
                        </div>

                        <!-- Specifications & Floor Placement -->
                        <div class="mt-3 space-y-1.5 text-xs text-slate-600">
                            <div class="flex justify-between">
                                <span class="text-slate-400">Line Location:</span>
                                <strong class="text-slate-800">{{ m.line_location || 'Floor Line 1' }}</strong>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Hourly Capacity:</span>
                                <strong class="font-mono text-slate-800">{{ m.capacity_per_hour ? m.capacity_per_hour.toLocaleString() + ' pcs/hr' : '—' }}</strong>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Last Serviced:</span>
                                <span class="font-mono" :class="m.last_serviced_at ? 'text-slate-700 font-semibold' : 'text-slate-400'">
                                    {{ m.last_serviced_at || 'No record' }}
                                </span>
                            </div>
                            <div v-if="m.notes" class="mt-2 rounded-lg bg-slate-50 p-2 text-[11px] text-slate-600 italic border border-slate-100">
                                "{{ m.notes }}"
                            </div>
                        </div>

                        <!-- Ongoing Active Service Alert (If in maintenance or breakdown) -->
                        <div
                            v-if="m.maintenance_logs && m.maintenance_logs.length > 0 && m.maintenance_logs[0].status === 'in_progress'"
                            class="mt-3 rounded-xl border border-indigo-200 bg-indigo-50/80 p-3 text-xs"
                        >
                            <div class="flex items-center justify-between text-indigo-900 font-bold mb-1">
                                <span class="flex items-center gap-1">
                                    <Wrench class="h-3.5 w-3.5 text-indigo-700" />
                                    <span>Active Service In-Progress</span>
                                </span>
                                <span class="text-[10px] font-mono text-indigo-700">{{ m.maintenance_logs[0].started_at }}</span>
                            </div>
                            <p class="text-[11px] text-indigo-800 line-clamp-2">
                                {{ m.maintenance_logs[0].issue_description }}
                            </p>
                            <div class="mt-2 flex items-center justify-between pt-1 border-t border-indigo-200/60">
                                <span class="text-[10px] text-indigo-700">Tech: <strong>{{ m.maintenance_logs[0].technician_name || 'Assigned' }}</strong></span>
                                <button
                                    type="button"
                                    class="rounded bg-indigo-600 px-2 py-0.5 text-[10px] font-bold text-white hover:bg-indigo-700"
                                    @click="openCompleteServiceModal(m, m.maintenance_logs[0])"
                                >
                                    ✓ Complete Service
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Card Actions Footer -->
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-1.5 text-xs">
                        <!-- Quick Status Switch -->
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 font-semibold text-slate-700 hover:bg-slate-100 transition-colors"
                            @click="openStatusModal(m)"
                        >
                            <Activity class="h-3.5 w-3.5 text-slate-500" />
                            <span>Status</span>
                        </button>

                        <!-- Log Service -->
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 font-semibold text-indigo-700 hover:bg-indigo-100 transition-colors"
                            @click="openServiceModal(m)"
                        >
                            <Wrench class="h-3.5 w-3.5 text-indigo-600" />
                            <span>Log Service</span>
                        </button>

                        <!-- History & Edit Dropdown/Button -->
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800"
                                title="View Service History & Spare Parts"
                                @click="openHistoryModal(m)"
                            >
                                <History class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-800"
                                title="Edit Machine Specs"
                                @click="openEditModal(m)"
                            >
                                <Edit2 class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg hover:bg-rose-50 text-slate-400 hover:text-rose-600"
                                title="Delete / Archive Machine"
                                @click="removeMachine(m)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="machines.length === 0" class="rounded-2xl border border-slate-200 bg-white p-12 text-center text-xs text-slate-500">
                <Factory class="mx-auto h-8 w-8 text-slate-300 mb-2" />
                <p class="font-bold text-slate-700 text-sm">No machines found</p>
                <p class="mt-1">Try adjusting your filters or click "+ Add New Machine" to register one.</p>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 1: ADD NEW MACHINE                                            -->
            <!-- =================================================================== -->
            <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <Factory class="h-4 w-4" />
                            </div>
                            <h3 class="text-sm font-bold text-slate-900">Add New Factory Machine</h3>
                        </div>
                        <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitCreate" class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Machine Code *</label>
                                <input
                                    v-model="createForm.code"
                                    type="text"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold focus:border-emerald-500"
                                    placeholder="e.g. PM-CAST-03"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Machine Stage *</label>
                                <select v-model="createForm.stage" required class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500">
                                    <option value="PM">Material Prep (PM)</option>
                                    <option value="DESIGN">Design &amp; Machining (DESIGN)</option>
                                    <option value="QC">Quality &amp; Packing (QC)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Machine Name *</label>
                            <input
                                v-model="createForm.name"
                                type="text"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="e.g. Automatic Blank Punching Unit 2"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Brand / Manufacturer</label>
                                <input
                                    v-model="createForm.brand"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                    placeholder="e.g. Golden Wheel"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Model Number</label>
                                <input
                                    v-model="createForm.model_number"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                    placeholder="e.g. AT-1200"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Line / Floor Location</label>
                                <input
                                    v-model="createForm.line_location"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                    placeholder="e.g. Main Floor Line 2 / Store Reserve"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Hourly Output (pcs/hr)</label>
                                <input
                                    v-model="createForm.capacity_per_hour"
                                    type="number"
                                    step="1"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono focus:border-emerald-500"
                                    placeholder="1500"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Initial Status *</label>
                                <select v-model="createForm.status" required class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500">
                                    <option value="operational">🟢 Operational (Active)</option>
                                    <option value="idle">🟡 Idle / Stop (Store Stock)</option>
                                    <option value="maintenance">🔧 Under Maintenance</option>
                                    <option value="breakdown">🔴 Breakdown</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Purchase Date</label>
                                <input
                                    v-model="createForm.purchase_date"
                                    type="date"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Serial Number</label>
                            <input
                                v-model="createForm.serial_number"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="Manufacturer Serial / Tag"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Machine Photo</label>
                            <div class="flex items-center gap-3">
                                <div v-if="imagePreview" class="h-14 w-14 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 shrink-0">
                                    <img :src="imagePreview" class="h-full w-full object-cover" />
                                </div>
                                <div v-else class="h-14 w-14 rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center text-slate-400 shrink-0">
                                    <ImagePlus class="h-5 w-5 text-slate-400" />
                                </div>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                                    @change="onImageSelected($event, 'create')"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Notes / Description</label>
                            <textarea
                                v-model="createForm.notes"
                                rows="2"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="Maintenance specifications, special tools needed..."
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showCreateModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="createForm.processing"
                                class="rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm disabled:opacity-50"
                            >
                                Save Machine
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 2: QUICK CHANGE STATUS                                        -->
            <!-- =================================================================== -->
            <div v-if="showStatusModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <Activity class="h-4 w-4 text-indigo-600" />
                            <span>Change Status: {{ activeMachine?.name }}</span>
                        </h3>
                        <button type="button" @click="showStatusModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitStatus" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Select New Status *</label>
                            <select v-model="statusForm.status" required class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500">
                                <option value="operational">🟢 Operational (Active / Running)</option>
                                <option value="idle">🟡 Idle / Stop (Store Stock / Standby)</option>
                                <option value="maintenance">🔧 Under Servicing / Maintenance</option>
                                <option value="breakdown">🔴 Breakdown (Immediate Attention Needed)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Reason / Shift Notes</label>
                            <textarea
                                v-model="statusForm.notes"
                                rows="3"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                placeholder="e.g. Turned off for shift break, or waiting for job order..."
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showStatusModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="statusForm.processing"
                                class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white hover:bg-indigo-700 shadow-sm"
                            >
                                Update Status
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 3: LOG MAINTENANCE / SERVICING                                -->
            <!-- =================================================================== -->
            <div v-if="showServiceModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                                <Wrench class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Log Maintenance: {{ activeMachine?.name }}
                                </h3>
                                <p class="text-[11px] text-slate-500">Record breakdown or routine overhaul ticket</p>
                            </div>
                        </div>
                        <button type="button" @click="showServiceModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitService" class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Maintenance Type *</label>
                                <select v-model="serviceForm.maintenance_type" required class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500">
                                    <option value="breakdown">Breakdown Repair</option>
                                    <option value="routine_service">Routine Servicing</option>
                                    <option value="preventive">Preventive Inspection</option>
                                    <option value="overhaul">Complete Overhaul</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Machine Status *</label>
                                <select v-model="serviceForm.set_status" required class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500">
                                    <option value="maintenance">🔧 Under Servicing</option>
                                    <option value="breakdown">🔴 Breakdown</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Issue / Problem Description *</label>
                            <textarea
                                v-model="serviceForm.issue_description"
                                rows="3"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                placeholder="Describe the symptom (e.g. Spindle belt broken, hydraulic pressure drop, strange noise)..."
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Assigned Mechanic / Tech</label>
                                <input
                                    v-model="serviceForm.technician_name"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                    placeholder="e.g. Master Mechanic Rafiq"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Service Started Date *</label>
                                <input
                                    v-model="serviceForm.started_at"
                                    type="date"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Spare Parts Required / Notes</label>
                            <input
                                v-model="serviceForm.spare_parts_used"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                placeholder="e.g. Belt HM-58 (1 Pis), Bearing 6205 (1 Pis)"
                            />
                            <p class="text-[10px] text-slate-500 mt-0.5">
                                Tip: Parts issued through the <strong>Spare Parts Store</strong> are also auto-logged to this machine.
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showServiceModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="serviceForm.processing"
                                class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white hover:bg-indigo-700 shadow-sm"
                            >
                                Start Service Ticket
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 4: COMPLETE MAINTENANCE                                       -->
            <!-- =================================================================== -->
            <div v-if="showCompleteServiceModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <CheckCircle2 class="h-4 w-4" />
                            </div>
                            <h3 class="text-sm font-bold text-slate-900">
                                Complete Service: {{ activeMachine?.name }}
                            </h3>
                        </div>
                        <button type="button" @click="showCompleteServiceModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitCompleteService" class="space-y-3">
                        <div class="rounded-xl bg-slate-50 p-3 text-xs border border-slate-200">
                            <p class="text-slate-500">Problem:</p>
                            <p class="font-medium text-slate-800">{{ activeLog?.issue_description }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Completion Date *</label>
                                <input
                                    v-model="completeServiceForm.completed_at"
                                    type="date"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Total Service Cost (৳)</label>
                                <input
                                    v-model="completeServiceForm.cost"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold focus:border-emerald-500"
                                    placeholder="0.00"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Spare Parts Actually Used</label>
                            <input
                                v-model="completeServiceForm.spare_parts_used"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="e.g. Belt HM-58 (1 Pis), Bearing 6205 (1 Pis)"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Completion Notes</label>
                            <textarea
                                v-model="completeServiceForm.notes"
                                rows="2"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="Tested at full speed, vibration eliminated, operational..."
                            />
                        </div>

                        <p class="text-[11px] text-emerald-800 font-semibold bg-emerald-50 p-2 rounded-lg border border-emerald-200">
                            ✓ Completing this ticket will automatically restore machine status to <strong>OPERATIONAL</strong>.
                        </p>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showCompleteServiceModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="completeServiceForm.processing"
                                class="rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm"
                            >
                                Confirm &amp; Restore Machine
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 5: SERVICE HISTORY & SPARE PARTS TIMELINE                     -->
            <!-- =================================================================== -->
            <div v-if="showHistoryModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                                <History class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Maintenance &amp; Parts History: {{ activeMachine?.name }}
                                </h3>
                                <p class="text-[11px] text-slate-500 font-mono">{{ activeMachine?.code }} • {{ activeMachine?.brand }} {{ activeMachine?.model_number }}</p>
                            </div>
                        </div>
                        <button type="button" @click="showHistoryModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <!-- Past Maintenance Tickets -->
                    <div class="space-y-3">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                            <Wrench class="h-4 w-4 text-indigo-600" />
                            <span>Service &amp; Breakdown Tickets</span>
                        </h4>

                        <div v-if="!activeMachine?.maintenance_logs || activeMachine.maintenance_logs.length === 0" class="rounded-xl bg-slate-50 p-4 text-center text-xs text-slate-400">
                            No past maintenance service tickets recorded for this machine.
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="log in activeMachine.maintenance_logs"
                                :key="log.id"
                                class="rounded-xl border p-3 text-xs"
                                :class="log.status === 'completed' ? 'border-emerald-200 bg-emerald-50/30' : 'border-indigo-200 bg-indigo-50/30'"
                            >
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-bold text-slate-800 uppercase text-[11px]">
                                        {{ log.maintenance_type.replace('_', ' ') }}
                                    </span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                        :class="log.status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800'"
                                    >
                                        {{ log.status === 'completed' ? 'COMPLETED' : 'IN PROGRESS' }}
                                    </span>
                                </div>
                                <p class="text-slate-700 font-medium">{{ log.issue_description }}</p>
                                <div class="mt-2 flex flex-wrap items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-200/50">
                                    <span>Started: <strong>{{ log.started_at }}</strong></span>
                                    <span v-if="log.completed_at">Completed: <strong>{{ log.completed_at }}</strong></span>
                                    <span>Tech: <strong>{{ log.technician_name || '—' }}</strong></span>
                                    <span>Cost: <strong class="text-emerald-700">৳ {{ Number(log.cost || 0).toLocaleString() }}</strong></span>
                                </div>
                                <div v-if="log.spare_parts_used" class="mt-1 text-[11px] text-indigo-900 bg-indigo-50/60 p-1 rounded font-mono">
                                    Parts: {{ log.spare_parts_used }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Spare Parts Issued to this Machine from Store -->
                    <div class="space-y-3 pt-3 border-t border-slate-200">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                            <Boxes class="h-4 w-4 text-emerald-600" />
                            <span>Spare Parts Issued from Factory Store</span>
                        </h4>

                        <div v-if="!activeMachine?.spare_part_ledgers || activeMachine.spare_part_ledgers.length === 0" class="rounded-xl bg-slate-50 p-4 text-center text-xs text-slate-400">
                            No spare parts issued to this machine yet.
                        </div>

                        <ul v-else class="divide-y divide-slate-100 text-xs">
                            <li v-for="l in activeMachine.spare_part_ledgers" :key="l.id" class="py-2 flex items-center justify-between">
                                <div>
                                    <span class="font-bold text-slate-800">{{ l.sparePart?.name }}</span>
                                    <span class="block text-[11px] text-slate-500">{{ l.purpose || 'Maintenance Replacement' }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-mono font-bold text-rose-700">-{{ l.quantity_out }} {{ l.sparePart?.uom }}</span>
                                    <span class="block text-[10px] text-slate-400">{{ new Date(l.created_at).toLocaleDateString() }}</span>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div class="flex items-center justify-end pt-2 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showHistoryModal = false"
                            class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 6: EDIT MACHINE SPECS                                         -->
            <!-- =================================================================== -->
            <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                                <Edit2 class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Edit Machine Specs</h3>
                                <p class="text-[11px] text-slate-500 font-mono">{{ activeMachine?.code }}</p>
                            </div>
                        </div>
                        <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitEdit" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Machine Name *</label>
                            <input
                                v-model="editForm.name"
                                type="text"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Machine Stage *</label>
                                <select v-model="editForm.stage" required class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500">
                                    <option value="PM">Material Prep (PM)</option>
                                    <option value="DESIGN">Design &amp; Machining (DESIGN)</option>
                                    <option value="QC">Quality &amp; Packing (QC)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Machine Status *</label>
                                <select v-model="editForm.status" required class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500">
                                    <option value="operational">🟢 Operational (Active)</option>
                                    <option value="idle">🟡 Idle / Stop (Store Stock)</option>
                                    <option value="maintenance">🔧 Under Maintenance</option>
                                    <option value="breakdown">🔴 Breakdown</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Brand</label>
                                <input
                                    v-model="editForm.brand"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Model Number</label>
                                <input
                                    v-model="editForm.model_number"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Line Location</label>
                                <input
                                    v-model="editForm.line_location"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Hourly Output (pcs/hr)</label>
                                <input
                                    v-model="editForm.capacity_per_hour"
                                    type="number"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono focus:border-indigo-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Serial Number</label>
                            <input
                                v-model="editForm.serial_number"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Update Machine Photo</label>
                            <div class="flex items-center gap-3">
                                <div v-if="imagePreview" class="h-14 w-14 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 shrink-0">
                                    <img :src="imagePreview" class="h-full w-full object-cover" />
                                </div>
                                <div v-else class="h-14 w-14 rounded-xl border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center text-slate-400 shrink-0">
                                    <ImagePlus class="h-5 w-5 text-slate-400" />
                                </div>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                                    @change="onImageSelected($event, 'edit')"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Notes / Description</label>
                            <textarea
                                v-model="editForm.notes"
                                rows="2"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showEditModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="editForm.processing"
                                class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white hover:bg-indigo-700 shadow-sm disabled:opacity-50"
                            >
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Full Image Preview Lightbox -->
            <div v-if="previewImageModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4" @click="previewImageModal = null">
                <div class="relative max-h-[90vh] max-w-3xl overflow-hidden rounded-2xl bg-black" @click.stop>
                    <button
                        type="button"
                        class="absolute top-3 right-3 rounded-full bg-black/60 p-2 text-white hover:bg-black transition-colors"
                        @click="previewImageModal = null"
                    >
                        <X class="h-5 w-5" />
                    </button>
                    <img :src="previewImageModal" class="max-h-[85vh] w-auto object-contain rounded-2xl" />
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
