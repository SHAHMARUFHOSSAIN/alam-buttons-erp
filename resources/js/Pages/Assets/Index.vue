<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Activity,
    AlertCircle,
    ArrowDownRight,
    ArrowLeftRight,
    ArrowUpRight,
    Boxes,
    Calendar,
    CheckCircle2,
    Clock,
    Cpu,
    DollarSign,
    Edit2,
    Eye,
    Factory,
    FileSpreadsheet,
    FileText,
    Filter,
    HardDrive,
    History,
    ImagePlus,
    Laptop,
    Monitor,
    PackageCheck,
    PackageMinus,
    PackagePlus,
    Plus,
    Printer,
    Search,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    Tag,
    UserCheck,
    Users,
    Warehouse,
    Wrench,
    X,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

interface ItAssetLogItem {
    id: number;
    action_type: string;
    action_date: string;
    assigned_to: string | null;
    department: string | null;
    location: string | null;
    condition_at_time: string | null;
    cost: number | string;
    notes: string | null;
    performed_by?: { name: string };
    created_at: string;
}

interface ItAssetItem {
    id: number;
    asset_tag: string;
    name: string;
    category: string;
    brand: string | null;
    model: string | null;
    serial_number: string | null;
    purchase_date: string | null;
    purchase_cost: number | string;
    supplier: string | null;
    warranty_expiry: string | null;
    status: 'in_store' | 'in_use' | 'under_repair' | 'scrapped';
    condition: 'new' | 'good' | 'fair' | 'damaged';
    current_user_name: string | null;
    current_department: string | null;
    current_location: string | null;
    issued_at: string | null;
    notes: string | null;
    image_path: string | null;
    image_url?: string | null;
    logs?: ItAssetLogItem[];
}

const props = defineProps<{
    assets: ItAssetItem[];
    stats: {
        total: number;
        in_use: number;
        in_store: number;
        under_repair: number;
        scrapped: number;
        total_valuation: number;
    };
    filters: {
        status: string;
        category: string;
        search: string;
    };
    categories: string[];
}>();

const searchQuery = ref(props.filters.search || '');
const selectedStatus = ref(props.filters.status || '');
const selectedCategory = ref(props.filters.category || '');

// Modals
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showIssueModal = ref(false);
const showReturnModal = ref(false);
const showRepairModal = ref(false);
const showCompleteRepairModal = ref(false);
const showHistoryModal = ref(false);
const previewImageModal = ref<string | null>(null);
const imagePreview = ref<string | null>(null);

const activeAsset = ref<ItAssetItem | null>(null);

// Forms
const createForm = useForm<{
    asset_tag: string;
    name: string;
    category: string;
    brand: string;
    model: string;
    serial_number: string;
    purchase_date: string;
    purchase_cost: number;
    supplier: string;
    warranty_expiry: string;
    status: 'in_store' | 'in_use' | 'under_repair' | 'scrapped';
    condition: 'new' | 'good' | 'fair' | 'damaged';
    current_user_name: string;
    current_department: string;
    current_location: string;
    notes: string;
    image: File | null;
}>({
    asset_tag: '',
    name: '',
    category: 'Computers & Laptops',
    brand: '',
    model: '',
    serial_number: '',
    purchase_date: new Date().toISOString().split('T')[0],
    purchase_cost: 0,
    supplier: '',
    warranty_expiry: '',
    status: 'in_store',
    condition: 'new',
    current_user_name: '',
    current_department: '',
    current_location: 'Factory Store Shelf',
    notes: '',
    image: null,
});

const editForm = useForm<{
    name: string;
    category: string;
    brand: string;
    model: string;
    serial_number: string;
    purchase_date: string;
    purchase_cost: number;
    supplier: string;
    warranty_expiry: string;
    condition: 'new' | 'good' | 'fair' | 'damaged';
    notes: string;
    image: File | null;
}>({
    name: '',
    category: 'Computers & Laptops',
    brand: '',
    model: '',
    serial_number: '',
    purchase_date: '',
    purchase_cost: 0,
    supplier: '',
    warranty_expiry: '',
    condition: 'good',
    notes: '',
    image: null,
});

const issueForm = useForm({
    current_user_name: '',
    current_department: 'Marketing',
    current_location: '',
    action_date: new Date().toISOString().split('T')[0],
    condition: 'good',
    notes: '',
});

const returnForm = useForm({
    action_date: new Date().toISOString().split('T')[0],
    condition: 'good',
    location: 'Factory Store Shelf',
    notes: '',
});

const repairForm = useForm({
    action_date: new Date().toISOString().split('T')[0],
    repair_center: 'External Authorized Service Center',
    issue_description: '',
    cost: 0,
});

const completeRepairForm = useForm({
    action_date: new Date().toISOString().split('T')[0],
    condition: 'good',
    cost: 0,
    notes: '',
    return_to: 'in_store',
});

const applyFilters = () => {
    router.get(
        route('assets.index'),
        {
            status: selectedStatus.value,
            category: selectedCategory.value,
            search: searchQuery.value,
        },
        { preserveState: true, replace: true }
    );
};

const filterByStatus = (st: string) => {
    selectedStatus.value = selectedStatus.value === st ? '' : st;
    applyFilters();
};

const filterByCategory = (cat: string) => {
    selectedCategory.value = selectedCategory.value === cat ? '' : cat;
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
    createForm.purchase_date = new Date().toISOString().split('T')[0];
    createForm.status = 'in_store';
    createForm.condition = 'new';
    createForm.image = null;
    imagePreview.value = null;
    showCreateModal.value = true;
};

const openEditModal = (a: ItAssetItem) => {
    activeAsset.value = a;
    editForm.name = a.name;
    editForm.category = a.category;
    editForm.brand = a.brand || '';
    editForm.model = a.model || '';
    editForm.serial_number = a.serial_number || '';
    editForm.purchase_date = a.purchase_date || '';
    editForm.purchase_cost = Number(a.purchase_cost || 0);
    editForm.supplier = a.supplier || '';
    editForm.warranty_expiry = a.warranty_expiry || '';
    editForm.condition = a.condition;
    editForm.notes = a.notes || '';
    editForm.image = null;
    imagePreview.value = a.image_path ? `/storage/${a.image_path}` : null;
    showEditModal.value = true;
};

const openIssueModal = (a: ItAssetItem) => {
    activeAsset.value = a;
    issueForm.reset();
    issueForm.action_date = new Date().toISOString().split('T')[0];
    issueForm.condition = a.condition === 'damaged' ? 'fair' : a.condition;
    showIssueModal.value = true;
};

const openReturnModal = (a: ItAssetItem) => {
    activeAsset.value = a;
    returnForm.reset();
    returnForm.action_date = new Date().toISOString().split('T')[0];
    returnForm.condition = a.condition;
    showReturnModal.value = true;
};

const openRepairModal = (a: ItAssetItem) => {
    activeAsset.value = a;
    repairForm.reset();
    repairForm.action_date = new Date().toISOString().split('T')[0];
    showRepairModal.value = true;
};

const openCompleteRepairModal = (a: ItAssetItem) => {
    activeAsset.value = a;
    completeRepairForm.reset();
    completeRepairForm.action_date = new Date().toISOString().split('T')[0];
    completeRepairForm.condition = 'good';
    completeRepairForm.return_to = 'in_store';
    showCompleteRepairModal.value = true;
};

const openHistoryModal = (a: ItAssetItem) => {
    activeAsset.value = a;
    showHistoryModal.value = true;
};

// Submits
const submitCreate = () => {
    createForm.post(route('assets.store'), {
        forceFormData: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
            imagePreview.value = null;
        },
    });
};

const submitEdit = () => {
    if (!activeAsset.value) return;
    editForm
        .transform((data) => ({
            ...data,
            _method: 'PATCH',
        }))
        .post(route('assets.update', activeAsset.value.id), {
            forceFormData: true,
            onSuccess: () => {
                showEditModal.value = false;
                activeAsset.value = null;
                imagePreview.value = null;
            },
        });
};

const submitIssue = () => {
    if (!activeAsset.value) return;
    issueForm.post(route('assets.issue', activeAsset.value.id), {
        onSuccess: () => {
            showIssueModal.value = false;
            issueForm.reset();
            activeAsset.value = null;
        },
    });
};

const submitReturn = () => {
    if (!activeAsset.value) return;
    returnForm.post(route('assets.return', activeAsset.value.id), {
        onSuccess: () => {
            showReturnModal.value = false;
            returnForm.reset();
            activeAsset.value = null;
        },
    });
};

const submitRepair = () => {
    if (!activeAsset.value) return;
    repairForm.post(route('assets.repair', activeAsset.value.id), {
        onSuccess: () => {
            showRepairModal.value = false;
            repairForm.reset();
            activeAsset.value = null;
        },
    });
};

const submitCompleteRepair = () => {
    if (!activeAsset.value) return;
    completeRepairForm.post(route('assets.repair-complete', activeAsset.value.id), {
        onSuccess: () => {
            showCompleteRepairModal.value = false;
            completeRepairForm.reset();
            activeAsset.value = null;
        },
    });
};

// Status badge styling
const getStatusBadge = (status: string) => {
    switch (status) {
        case 'in_use':
            return { label: 'In Active Use', bg: 'bg-emerald-50 text-emerald-800 border-emerald-200', dot: 'bg-emerald-500' };
        case 'in_store':
            return { label: 'In Store (Ready Stock)', bg: 'bg-blue-50 text-blue-800 border-blue-200', dot: 'bg-blue-500' };
        case 'under_repair':
            return { label: 'Under Repair', bg: 'bg-rose-50 text-rose-800 border-rose-200', dot: 'bg-rose-500 animate-pulse' };
        case 'scrapped':
            return { label: 'Scrapped / Disposed', bg: 'bg-slate-100 text-slate-700 border-slate-300', dot: 'bg-slate-400' };
        default:
            return { label: status, bg: 'bg-slate-50 text-slate-700 border-slate-200', dot: 'bg-slate-400' };
    }
};

const getConditionBadge = (cond: string) => {
    switch (cond) {
        case 'new':
            return 'bg-emerald-100 text-emerald-800 font-bold';
        case 'good':
            return 'bg-sky-100 text-sky-800';
        case 'fair':
            return 'bg-amber-100 text-amber-800';
        case 'damaged':
            return 'bg-rose-100 text-rose-800 font-bold';
        default:
            return 'bg-slate-100 text-slate-700';
    }
};

const isWarrantyValid = (dateStr: string | null) => {
    if (!dateStr) return null;
    const exp = new Date(dateStr);
    const now = new Date();
    return exp > now;
};
</script>

<template>
    <Head title="IT &amp; Office Devices / Fixed Assets Store — Alam Buttons Ltd." />

    <ErpLayout title="IT &amp; Office Devices / Assets Store">
        <div class="space-y-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <!-- Header Banner -->
            <PageHeader
                title="IT &amp; Office Devices / Fixed Assets Store"
                description="Central inventory control for computers, printers, networking hardware, CCTV, UPS, and office equipment with date-wise allocation tracking."
            >
                <template #actions>
                    <div class="flex items-center gap-2">
                        <Link
                            :href="route('machines.index')"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                        >
                            <Factory class="h-4 w-4 text-slate-500" />
                            <span>Factory Machines</span>
                        </Link>
                        <button
                            type="button"
                            @click="openCreateModal"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 transition-colors"
                        >
                            <PackagePlus class="h-4 w-4" />
                            <span>+ Stock In (New Device)</span>
                        </button>
                    </div>
                </template>
            </PageHeader>

            <!-- 5 KPI Status Cards -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                <!-- Total Assets -->
                <div
                    class="rounded-2xl border p-4 shadow-xs transition-all cursor-pointer"
                    :class="selectedStatus === '' ? 'border-slate-800 bg-slate-900 text-white' : 'border-slate-200 bg-white hover:border-slate-300'"
                    @click="filterByStatus('')"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="selectedStatus === '' ? 'text-slate-300' : 'text-slate-500'">Total Devices</span>
                        <Laptop class="h-4 w-4" :class="selectedStatus === '' ? 'text-slate-300' : 'text-slate-400'" />
                    </div>
                    <p class="mt-2 text-2xl font-mono font-black">{{ stats.total }}</p>
                    <span class="text-[11px]" :class="selectedStatus === '' ? 'text-slate-300' : 'text-slate-500'">All registered inventory</span>
                </div>

                <!-- In Active Use -->
                <div
                    class="rounded-2xl border p-4 shadow-xs transition-all cursor-pointer"
                    :class="selectedStatus === 'in_use' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-emerald-200 bg-emerald-50/50 hover:bg-emerald-50'"
                    @click="filterByStatus('in_use')"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="selectedStatus === 'in_use' ? 'text-emerald-100' : 'text-emerald-800'">🟢 In Active Use</span>
                        <UserCheck class="h-4 w-4" :class="selectedStatus === 'in_use' ? 'text-emerald-100' : 'text-emerald-600'" />
                    </div>
                    <p class="mt-2 text-2xl font-mono font-black" :class="selectedStatus === 'in_use' ? 'text-white' : 'text-emerald-700'">{{ stats.in_use }}</p>
                    <span class="text-[11px]" :class="selectedStatus === 'in_use' ? 'text-emerald-100' : 'text-emerald-600'">Assigned to users/rooms</span>
                </div>

                <!-- In Store Stock (Ready) -->
                <div
                    class="rounded-2xl border p-4 shadow-xs transition-all cursor-pointer"
                    :class="selectedStatus === 'in_store' ? 'border-blue-600 bg-blue-600 text-white' : 'border-blue-200 bg-blue-50/50 hover:bg-blue-50'"
                    @click="filterByStatus('in_store')"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="selectedStatus === 'in_store' ? 'text-blue-100' : 'text-blue-800'">🔵 Store Stock (Ready)</span>
                        <Warehouse class="h-4 w-4" :class="selectedStatus === 'in_store' ? 'text-blue-100' : 'text-blue-600'" />
                    </div>
                    <p class="mt-2 text-2xl font-mono font-black" :class="selectedStatus === 'in_store' ? 'text-white' : 'text-blue-700'">{{ stats.in_store }}</p>
                    <span class="text-[11px]" :class="selectedStatus === 'in_store' ? 'text-blue-100' : 'text-blue-600'">Available for deployment</span>
                </div>

                <!-- Under Repair -->
                <div
                    class="rounded-2xl border p-4 shadow-xs transition-all cursor-pointer"
                    :class="selectedStatus === 'under_repair' ? 'border-rose-600 bg-rose-600 text-white' : 'border-rose-200 bg-rose-50/50 hover:bg-rose-50'"
                    @click="filterByStatus('under_repair')"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider" :class="selectedStatus === 'under_repair' ? 'text-rose-100' : 'text-rose-800'">🔴 Under Repair</span>
                        <Wrench class="h-4 w-4" :class="selectedStatus === 'under_repair' ? 'text-rose-100' : 'text-rose-600'" />
                    </div>
                    <p class="mt-2 text-2xl font-mono font-black" :class="selectedStatus === 'under_repair' ? 'text-white' : 'text-rose-700'">{{ stats.under_repair }}</p>
                    <span class="text-[11px]" :class="selectedStatus === 'under_repair' ? 'text-rose-100' : 'text-rose-600'">In service center</span>
                </div>

                <!-- Total Valuation -->
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs col-span-2 sm:col-span-1">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Asset Valuation</span>
                        <DollarSign class="h-4 w-4 text-emerald-600" />
                    </div>
                    <p class="mt-2 text-xl font-mono font-bold text-slate-800">৳ {{ stats.total_valuation.toLocaleString() }}</p>
                    <span class="text-[11px] text-slate-400">Total equipment cost</span>
                </div>
            </div>

            <!-- Filters & Category Navigation -->
            <div class="space-y-3">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <!-- Search Input -->
                    <div class="relative flex-1 max-w-md">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search asset tag, device name, brand, serial, user, department..."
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

                    <!-- Category Filter Pills -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-colors"
                            :class="selectedCategory === '' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            @click="filterByCategory('')"
                        >
                            All Categories ({{ stats.total }})
                        </button>
                        <button
                            v-for="cat in categories"
                            :key="cat"
                            type="button"
                            class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-colors"
                            :class="selectedCategory === cat ? 'bg-indigo-700 text-white' : 'bg-indigo-50 text-indigo-800 hover:bg-indigo-100'"
                            @click="filterByCategory(cat)"
                        >
                            {{ cat }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Main Devices Inventory Table -->
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <th class="py-3 px-3 text-center w-28">Asset Tag</th>
                                <th class="py-3 px-4 min-w-[200px]">Device Name &amp; Category</th>
                                <th class="py-3 px-3">Brand &amp; Model</th>
                                <th class="py-3 px-3">Serial / Service Tag</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-4 min-w-[180px]">Current Use / Location</th>
                                <th class="py-3 px-3">Warranty</th>
                                <th class="py-3 px-2 text-center">Condition</th>
                                <th class="py-3 px-3 text-center min-w-[200px]">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="a in assets"
                                :key="a.id"
                                class="hover:bg-slate-50/80 transition-colors"
                            >
                                <!-- Asset Tag -->
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-900">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 border border-slate-200">
                                        {{ a.asset_tag }}
                                    </span>
                                </td>

                                <!-- Device Name & Category (with Thumbnail) -->
                                <td class="py-2.5 px-4">
                                    <div class="flex items-center gap-2.5">
                                        <!-- Asset Photo / Category Icon Thumbnail -->
                                        <div
                                            class="relative h-10 w-10 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 flex items-center justify-center cursor-pointer group shadow-2xs"
                                            @click="a.image_path ? (previewImageModal = `/storage/${a.image_path}`) : null"
                                        >
                                            <img
                                                v-if="a.image_path"
                                                :src="`/storage/${a.image_path}`"
                                                :alt="a.name"
                                                class="h-full w-full object-cover transition-transform group-hover:scale-105"
                                            />
                                            <div v-else class="flex flex-col items-center justify-center text-slate-400">
                                                <Laptop v-if="a.category.includes('Computers')" class="h-4 w-4 text-indigo-500" />
                                                <Printer v-else-if="a.category.includes('Printers')" class="h-4 w-4 text-emerald-500" />
                                                <ShieldAlert v-else-if="a.category.includes('CCTV')" class="h-4 w-4 text-purple-500" />
                                                <Monitor v-else class="h-4 w-4 text-slate-400" />
                                            </div>
                                            <div v-if="a.image_path" class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                                <Eye class="h-3 w-3" />
                                            </div>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-bold text-slate-800 text-xs truncate" :title="a.name">{{ a.name }}</p>
                                            <span class="inline-block text-[10px] text-slate-500 font-medium">
                                                {{ a.category }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Brand & Model -->
                                <td class="py-2.5 px-3 text-slate-700 font-medium">
                                    {{ a.brand || '—' }} <span v-if="a.model" class="text-slate-500 font-normal">({{ a.model }})</span>
                                </td>

                                <!-- Serial Number -->
                                <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600">
                                    {{ a.serial_number || '—' }}
                                </td>

                                <!-- Status Badge -->
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                        :class="getStatusBadge(a.status).bg"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full" :class="getStatusBadge(a.status).dot" />
                                        <span>{{ getStatusBadge(a.status).label }}</span>
                                    </span>
                                </td>

                                <!-- Current Use / Location -->
                                <td class="py-2.5 px-4">
                                    <div v-if="a.status === 'in_use' && a.current_user_name">
                                        <p class="font-bold text-slate-800 flex items-center gap-1">
                                            <Users class="h-3 w-3 text-indigo-600" />
                                            <span>{{ a.current_user_name }}</span>
                                        </p>
                                        <span class="text-[10px] text-slate-500 block">
                                            {{ a.current_department }} • {{ a.current_location || 'Office' }}
                                        </span>
                                    </div>
                                    <div v-else-if="a.status === 'in_store'">
                                        <span class="font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded text-[11px]">
                                            📦 {{ a.current_location || 'Store Shelf' }}
                                        </span>
                                    </div>
                                    <div v-else-if="a.status === 'under_repair'">
                                        <span class="font-semibold text-rose-700 bg-rose-50 px-2 py-0.5 rounded text-[11px]">
                                            🔧 {{ a.current_location || 'External Repair Center' }}
                                        </span>
                                    </div>
                                    <div v-else class="text-slate-400 italic">
                                        {{ a.current_location || '—' }}
                                    </div>
                                </td>

                                <!-- Warranty -->
                                <td class="py-2.5 px-3 whitespace-nowrap text-[11px]">
                                    <div v-if="a.warranty_expiry">
                                        <span v-if="isWarrantyValid(a.warranty_expiry)" class="text-emerald-700 font-semibold">
                                            Till {{ a.warranty_expiry }}
                                        </span>
                                        <span v-else class="text-slate-400 line-through">
                                            Expired ({{ a.warranty_expiry }})
                                        </span>
                                    </div>
                                    <span v-else class="text-slate-400">—</span>
                                </td>

                                <!-- Condition -->
                                <td class="py-2.5 px-2 text-center whitespace-nowrap">
                                    <span class="rounded px-1.5 py-0.5 text-[10px] uppercase font-bold" :class="getConditionBadge(a.condition)">
                                        {{ a.condition }}
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <!-- If In Store: Assign / Issue -->
                                        <button
                                            v-if="a.status === 'in_store'"
                                            type="button"
                                            class="inline-flex items-center gap-0.5 rounded bg-emerald-50 px-2 py-1 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition-colors"
                                            title="Assign device to employee / room"
                                            @click="openIssueModal(a)"
                                        >
                                            <UserCheck class="h-3 w-3" />
                                            <span>Assign</span>
                                        </button>

                                        <!-- If In Use: Return to Store -->
                                        <button
                                            v-if="a.status === 'in_use'"
                                            type="button"
                                            class="inline-flex items-center gap-0.5 rounded bg-blue-50 px-2 py-1 text-[11px] font-bold text-blue-700 hover:bg-blue-100 border border-blue-200 transition-colors"
                                            title="Return device to store"
                                            @click="openReturnModal(a)"
                                        >
                                            <PackageCheck class="h-3 w-3" />
                                            <span>Return</span>
                                        </button>

                                        <!-- If Under Repair: Complete Repair -->
                                        <button
                                            v-if="a.status === 'under_repair'"
                                            type="button"
                                            class="inline-flex items-center gap-0.5 rounded bg-indigo-50 px-2 py-1 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100 border border-indigo-200 transition-colors"
                                            title="Mark repair completed"
                                            @click="openCompleteRepairModal(a)"
                                        >
                                            <CheckCircle2 class="h-3 w-3" />
                                            <span>Repaired</span>
                                        </button>

                                        <!-- Send to repair button (if not already under repair) -->
                                        <button
                                            v-if="a.status !== 'under_repair' && a.status !== 'scrapped'"
                                            type="button"
                                            class="inline-flex items-center gap-0.5 rounded bg-rose-50 px-1.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100 border border-rose-200 transition-colors"
                                            title="Send device for repair"
                                            @click="openRepairModal(a)"
                                        >
                                            <Wrench class="h-3 w-3" />
                                        </button>

                                        <!-- History Audit Timeline -->
                                        <button
                                            type="button"
                                            class="inline-flex items-center justify-center h-6 w-6 rounded bg-slate-100 text-slate-600 hover:bg-slate-200"
                                            title="View Full Date-Wise Audit History"
                                            @click="openHistoryModal(a)"
                                        >
                                            <History class="h-3 w-3" />
                                        </button>

                                        <!-- Edit Specs -->
                                        <button
                                            type="button"
                                            class="inline-flex items-center justify-center h-6 w-6 rounded hover:bg-slate-100 text-slate-500 hover:text-slate-800"
                                            title="Edit Device Details"
                                            @click="openEditModal(a)"
                                        >
                                            <Edit2 class="h-3 w-3" />
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="assets.length === 0">
                                <td colspan="9" class="py-12 text-center text-xs text-slate-400">
                                    <Laptop class="mx-auto h-8 w-8 text-slate-300 mb-2" />
                                    <p class="font-bold text-slate-700">No IT or office devices found</p>
                                    <p class="mt-1">Click "+ Stock In (New Device)" to register equipment into store.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 1: STOCK IN / REGISTER NEW DEVICE                             -->
            <!-- =================================================================== -->
            <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <PackagePlus class="h-4 w-4" />
                            </div>
                            <h3 class="text-sm font-bold text-slate-900">Stock In / Register New Device</h3>
                        </div>
                        <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitCreate" class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Asset Tag (Optional / Auto)</label>
                                <input
                                    v-model="createForm.asset_tag"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold focus:border-emerald-500"
                                    placeholder="e.g. AST-IT-014 (Auto)"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Device Category *</label>
                                <select v-model="createForm.category" required class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500">
                                    <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Device Name / Specification *</label>
                            <input
                                v-model="createForm.name"
                                type="text"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="e.g. Core i5 Desktop PC - Accounts Unit"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Brand / Make</label>
                                <input
                                    v-model="createForm.brand"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                    placeholder="e.g. Dell / HP / Lenovo"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Model Number</label>
                                <input
                                    v-model="createForm.model"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                    placeholder="e.g. OptiPlex 3080"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Serial / Service Tag Number</label>
                                <input
                                    v-model="createForm.serial_number"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono focus:border-emerald-500"
                                    placeholder="e.g. CN-009871"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Initial Condition</label>
                                <select v-model="createForm.condition" class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500">
                                    <option value="new">Brand New</option>
                                    <option value="good">Good (Used)</option>
                                    <option value="fair">Fair</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Purchase Date</label>
                                <input
                                    v-model="createForm.purchase_date"
                                    type="date"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Purchase Cost (৳)</label>
                                <input
                                    v-model="createForm.purchase_cost"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold focus:border-emerald-500"
                                    placeholder="0.00"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Warranty Expiry</label>
                                <input
                                    v-model="createForm.warranty_expiry"
                                    type="date"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier / Vendor</label>
                                <input
                                    v-model="createForm.supplier"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                    placeholder="e.g. Star Tech, Ryans"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Initial Status</label>
                                <select v-model="createForm.status" class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500">
                                    <option value="in_store">🔵 Store Stock (Ready / Standby)</option>
                                    <option value="in_use">🟢 In Active Use (Deploy now)</option>
                                </select>
                            </div>
                        </div>

                        <!-- If Deploy Now is chosen, show user assignment fields -->
                        <div v-if="createForm.status === 'in_use'" class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3 space-y-2">
                            <span class="text-xs font-bold text-emerald-900 block">Immediate Assignment Details:</span>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Employee / Assigned To</label>
                                    <input
                                        v-model="createForm.current_user_name"
                                        type="text"
                                        class="w-full rounded-lg border-emerald-300 text-xs focus:border-emerald-500"
                                        placeholder="e.g. Accounts Officer"
                                    />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Department</label>
                                    <input
                                        v-model="createForm.current_department"
                                        type="text"
                                        class="w-full rounded-lg border-emerald-300 text-xs focus:border-emerald-500"
                                        placeholder="e.g. Accounts, Marketing, Store"
                                    />
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Device Photo</label>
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
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Store Location / Shelf</label>
                            <input
                                v-model="createForm.current_location"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="e.g. Store IT Rack A-2"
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
                                class="rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm"
                            >
                                Confirm Stock In
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 2: ASSIGN / ISSUE DEVICE                                      -->
            <!-- =================================================================== -->
            <div v-if="showIssueModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <UserCheck class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Issue Device: {{ activeAsset?.name }}
                                </h3>
                                <p class="text-[11px] text-slate-500 font-mono">{{ activeAsset?.asset_tag }}</p>
                            </div>
                        </div>
                        <button type="button" @click="showIssueModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitIssue" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Assigned Employee / User Name *</label>
                            <input
                                v-model="issueForm.current_user_name"
                                type="text"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="e.g. Marketing Manager / QC In-Charge"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Department *</label>
                                <select v-model="issueForm.current_department" required class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500">
                                    <option value="Marketing">Marketing</option>
                                    <option value="Accounts">Accounts &amp; Commercial</option>
                                    <option value="Store">Store &amp; Inventory</option>
                                    <option value="Production">Production Floor</option>
                                    <option value="Designer">Design &amp; Tooling</option>
                                    <option value="QC">Quality Control</option>
                                    <option value="Admin">Management &amp; Admin</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Issue Date *</label>
                                <input
                                    v-model="issueForm.action_date"
                                    type="date"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Location / Room</label>
                            <input
                                v-model="issueForm.current_location"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="e.g. 2nd Floor Marketing Desk 1"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Condition on Handover</label>
                            <select v-model="issueForm.condition" class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500">
                                <option value="good">Good / Working</option>
                                <option value="new">Brand New</option>
                                <option value="fair">Fair (Has minor wear)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Purpose / Notes</label>
                            <input
                                v-model="issueForm.notes"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="e.g. Handover for official sales order operations"
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showIssueModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="issueForm.processing"
                                class="rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm"
                            >
                                Confirm Issue
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 3: RETURN DEVICE TO STORE                                     -->
            <!-- =================================================================== -->
            <div v-if="showReturnModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                                <PackageCheck class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Return to Store: {{ activeAsset?.name }}
                                </h3>
                                <p class="text-[11px] text-slate-500">Returning from {{ activeAsset?.current_user_name }}</p>
                            </div>
                        </div>
                        <button type="button" @click="showReturnModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitReturn" class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Return Date *</label>
                                <input
                                    v-model="returnForm.action_date"
                                    type="date"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-blue-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Return Condition *</label>
                                <select v-model="returnForm.condition" class="w-full rounded-xl border-slate-300 text-xs focus:border-blue-500">
                                    <option value="good">Good / Functional</option>
                                    <option value="fair">Fair (Needs cleaning)</option>
                                    <option value="damaged">Damaged / Non-functional</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Shelf / Store Rack Location</label>
                            <input
                                v-model="returnForm.location"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-blue-500"
                                placeholder="e.g. Store Shelf IT-Rack B"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Reason for Return / Inspection Notes</label>
                            <textarea
                                v-model="returnForm.notes"
                                rows="2"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-blue-500"
                                placeholder="e.g. Employee transferred, device replaced with laptop, etc."
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showReturnModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="returnForm.processing"
                                class="rounded-xl bg-blue-600 px-5 py-2 text-xs font-bold text-white hover:bg-blue-700 shadow-sm"
                            >
                                Confirm Return to Store
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 4: SEND TO REPAIR                                             -->
            <!-- =================================================================== -->
            <div v-if="showRepairModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-700">
                                <Wrench class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Send to Repair: {{ activeAsset?.name }}
                                </h3>
                                <p class="text-[11px] text-slate-500 font-mono">{{ activeAsset?.asset_tag }}</p>
                            </div>
                        </div>
                        <button type="button" @click="showRepairModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitRepair" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Issue / Fault Description *</label>
                            <textarea
                                v-model="repairForm.issue_description"
                                rows="3"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-rose-500"
                                placeholder="Describe problem (e.g. Paper roller broken, power supply failure, display flickering)..."
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Date Sent *</label>
                                <input
                                    v-model="repairForm.action_date"
                                    type="date"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-rose-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Estimated Cost (৳)</label>
                                <input
                                    v-model="repairForm.cost"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono focus:border-rose-500"
                                    placeholder="Optional"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Repair Center / Vendor</label>
                            <input
                                v-model="repairForm.repair_center"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-rose-500"
                                placeholder="e.g. IDB Bhaban Star Tech Lab / Internal IT"
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showRepairModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="repairForm.processing"
                                class="rounded-xl bg-rose-600 px-5 py-2 text-xs font-bold text-white hover:bg-rose-700 shadow-sm"
                            >
                                Send for Repair
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 5: COMPLETE REPAIR & RESTORE                                  -->
            <!-- =================================================================== -->
            <div v-if="showCompleteRepairModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <CheckCircle2 class="h-4 w-4" />
                            </div>
                            <h3 class="text-sm font-bold text-slate-900">
                                Complete Repair: {{ activeAsset?.name }}
                            </h3>
                        </div>
                        <button type="button" @click="showCompleteRepairModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitCompleteRepair" class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Return Date *</label>
                                <input
                                    v-model="completeRepairForm.action_date"
                                    type="date"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Final Repair Cost (৳)</label>
                                <input
                                    v-model="completeRepairForm.cost"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold focus:border-emerald-500"
                                    placeholder="0.00"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Condition</label>
                                <select v-model="completeRepairForm.condition" class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500">
                                    <option value="good">Good / Fully Repaired</option>
                                    <option value="new">Like New</option>
                                    <option value="fair">Fair</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Return Destination *</label>
                                <select v-model="completeRepairForm.return_to" class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500">
                                    <option value="in_store">🔵 Return to Store Stock</option>
                                    <option value="in_use">🟢 Restore to User Directly</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Service / Replacement Notes</label>
                            <textarea
                                v-model="completeRepairForm.notes"
                                rows="2"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="Parts replaced, warranty claimed, tested working..."
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showCompleteRepairModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="completeRepairForm.processing"
                                class="rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm"
                            >
                                Complete &amp; Save
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 6: DEVICE COMPLETE AUDIT TIMELINE (Date-wise logs)            -->
            <!-- =================================================================== -->
            <div v-if="showHistoryModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                                <History class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Device Audit History: {{ activeAsset?.name }}
                                </h3>
                                <p class="text-[11px] text-slate-500 font-mono">{{ activeAsset?.asset_tag }} • Serial: {{ activeAsset?.serial_number || 'N/A' }}</p>
                            </div>
                        </div>
                        <button type="button" @click="showHistoryModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div v-if="!activeAsset?.logs || activeAsset.logs.length === 0" class="rounded-xl bg-slate-50 p-4 text-center text-xs text-slate-400">
                        No movement or audit logs recorded for this device yet.
                    </div>

                    <!-- Date-wise Timeline Steps -->
                    <div v-else class="space-y-3 relative before:absolute before:inset-0 before:left-3 before:h-full before:w-0.5 before:bg-slate-200">
                        <div
                            v-for="log in activeAsset.logs"
                            :key="log.id"
                            class="relative flex items-start gap-3 pl-6"
                        >
                            <span
                                class="absolute left-1.5 mt-1.5 h-3.5 w-3.5 rounded-full border-2 border-white shadow-xs"
                                :class="{
                                    'bg-emerald-500': log.action_type === 'purchase_in' || log.action_type === 'repair_return',
                                    'bg-indigo-500': log.action_type === 'issue',
                                    'bg-blue-500': log.action_type === 'return',
                                    'bg-rose-500': log.action_type === 'repair_send',
                                    'bg-slate-400': log.action_type === 'disposed',
                                }"
                            />
                            <div class="flex-1 rounded-xl border border-slate-200 bg-slate-50/50 p-3 text-xs">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-bold text-slate-800 uppercase text-[11px]">
                                        {{ log.action_type.replace('_', ' ') }}
                                    </span>
                                    <span class="font-mono text-slate-500 text-[11px] font-semibold">{{ log.action_date }}</span>
                                </div>
                                <p v-if="log.assigned_to" class="text-slate-700">
                                    User: <strong>{{ log.assigned_to }}</strong> <span v-if="log.department">({{ log.department }})</span>
                                </p>
                                <p v-if="log.location" class="text-slate-500 text-[11px]">
                                    Location: {{ log.location }}
                                </p>
                                <p v-if="log.notes" class="mt-1 text-slate-600 bg-white p-1.5 rounded border border-slate-200 text-[11px]">
                                    {{ log.notes }}
                                </p>
                                <div class="mt-1 flex justify-between text-[10px] text-slate-400">
                                    <span v-if="Number(log.cost) > 0">Cost: <strong>৳ {{ Number(log.cost).toLocaleString() }}</strong></span>
                                    <span>Logged by: {{ log.performed_by?.name || 'Store Keeper' }}</span>
                                </div>
                            </div>
                        </div>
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
            <!-- MODAL 7: EDIT DEVICE CORE SPECS                                     -->
            <!-- =================================================================== -->
            <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <Edit2 class="h-4 w-4 text-slate-600" />
                            <span>Edit Device: {{ activeAsset?.name }}</span>
                        </h3>
                        <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitEdit" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Device Name *</label>
                            <input
                                v-model="editForm.name"
                                type="text"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Category *</label>
                                <select v-model="editForm.category" required class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500">
                                    <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Condition *</label>
                                <select v-model="editForm.condition" class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500">
                                    <option value="new">New</option>
                                    <option value="good">Good</option>
                                    <option value="fair">Fair</option>
                                    <option value="damaged">Damaged</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Brand</label>
                                <input v-model="editForm.brand" type="text" class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Model Number</label>
                                <input v-model="editForm.model" type="text" class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Serial Number</label>
                                <input v-model="editForm.serial_number" type="text" class="w-full rounded-xl border-slate-300 text-xs font-mono focus:border-indigo-500" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Purchase Cost (৳)</label>
                                <input v-model="editForm.purchase_cost" type="number" step="0.01" class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold focus:border-indigo-500" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Purchase Date</label>
                                <input v-model="editForm.purchase_date" type="date" class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Warranty Expiry</label>
                                <input v-model="editForm.warranty_expiry" type="date" class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier / Vendor</label>
                            <input v-model="editForm.supplier" type="text" class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Update Device Photo</label>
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
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Notes</label>
                            <textarea v-model="editForm.notes" rows="2" class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500" />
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
                                class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white hover:bg-indigo-700 shadow-sm"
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
