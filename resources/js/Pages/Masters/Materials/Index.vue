<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    ArrowDownRight,
    ArrowUpRight,
    Boxes,
    CheckCircle2,
    Clock,
    DollarSign,
    FileText,
    Filter,
    FlaskConical,
    History,
    PackageMinus,
    PackagePlus,
    Plus,
    RefreshCw,
    Search,
    ShieldAlert,
    X,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

interface MaterialItem {
    id: number;
    code: string;
    name: string;
    uom: string;
    current_stock: number | string;
    reorder_level: number | string;
    standard_cost: number | string;
    is_active?: boolean;
    category?: { id: number; name: string; code?: string };
}

interface StockLedgerItem {
    id: number;
    material_id: number;
    transaction_type: string;
    reference_type: string | null;
    reference_id: number | null;
    quantity_in: number | string;
    quantity_out: number | string;
    balance_after: number | string;
    unit_cost: number | string;
    notes: string | null;
    created_at: string;
    material?: { id: number; code: string; name: string; uom: string; category?: { id: number; name: string } };
    warehouse?: { id: number; code: string; name: string };
    createdBy?: { id: number; name: string; email: string };
}

const props = defineProps<{
    materials: { data: MaterialItem[]; links: any[]; from: number; to: number; total: number };
    ledgers: { data: StockLedgerItem[]; links: any[]; from: number; to: number; total: number };
    allMaterials: MaterialItem[];
    categories: Array<{ id: number; code: string; name: string }>;
    suppliers: Array<{ id: number; code: string; company_name: string }>;
    warehouses: Array<{ id: number; code: string; name: string; type: string }>;
    metrics: {
        total_items: number;
        low_stock_count: number;
        out_of_stock_count: number;
        healthy_stock_count: number;
        total_valuation: number;
    };
    filters: {
        search: string;
        category_id: number | null;
        stock_status: string;
        tab: string;
    };
}>();

const activeTab = ref(props.filters.tab || 'inventory');
const search = ref(props.filters.search ?? '');
const selectedCategory = ref<number | string>(props.filters.category_id ?? '');
const selectedStatus = ref(props.filters.stock_status ?? 'all');

const applyFilter = (customTab?: string) => {
    router.get(
        route('materials.index'),
        {
            search: search.value,
            category_id: selectedCategory.value || undefined,
            stock_status: selectedStatus.value,
            tab: customTab || activeTab.value,
        },
        { preserveState: true, replace: true }
    );
};

const switchTab = (tabName: string) => {
    activeTab.value = tabName;
    applyFilter(tabName);
};

const resetFilter = () => {
    search.value = '';
    selectedCategory.value = '';
    selectedStatus.value = 'all';
    applyFilter();
};

const money = (val: number | string) =>
    '৳ ' + Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const num = (val: number | string) =>
    Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const isLow = (m: MaterialItem) => Number(m.current_stock) <= Number(m.reorder_level) && Number(m.current_stock) > 0;
const isOut = (m: MaterialItem) => Number(m.current_stock) <= 0;

// -------------------------------------------------------------
// Modals State & Logic
// -------------------------------------------------------------
const showStockInModal = ref(false);
const showStockOutModal = ref(false);

const stockInForm = useForm({
    material_id: '' as number | string,
    quantity: '' as number | string,
    unit_cost: '' as number | string,
    warehouse_id: (props.warehouses[0]?.id ?? '') as number | string,
    supplier_name: '',
    challan_number: '',
    notes: '',
});

const stockOutForm = useForm({
    material_id: '' as number | string,
    quantity: '' as number | string,
    purpose: 'Factory Maintenance & Cleaning',
    issued_to: '',
    warehouse_id: (props.warehouses[0]?.id ?? '') as number | string,
    notes: '',
});

const openStockIn = (material?: MaterialItem) => {
    stockInForm.reset();
    if (material) {
        stockInForm.material_id = material.id;
        stockInForm.unit_cost = Number(material.standard_cost) || '';
    } else if (props.allMaterials.length > 0) {
        stockInForm.material_id = props.allMaterials[0].id;
        stockInForm.unit_cost = Number(props.allMaterials[0].standard_cost) || '';
    }
    showStockInModal.value = true;
};

const onStockInMaterialChange = () => {
    const mat = props.allMaterials.find((m) => m.id === Number(stockInForm.material_id));
    if (mat) {
        stockInForm.unit_cost = Number(mat.standard_cost) || '';
    }
};

const submitStockIn = () => {
    if (!stockInForm.material_id) return;
    stockInForm.post(route('materials.stock-in', stockInForm.material_id), {
        onSuccess: () => {
            showStockInModal.value = false;
            stockInForm.reset();
        },
    });
};

const openStockOut = (material?: MaterialItem) => {
    stockOutForm.reset();
    if (material) {
        stockOutForm.material_id = material.id;
    } else if (props.allMaterials.length > 0) {
        stockOutForm.material_id = props.allMaterials[0].id;
    }
    stockOutForm.purpose = 'Factory Maintenance & Cleaning';
    showStockOutModal.value = true;
};

const submitStockOut = () => {
    if (!stockOutForm.material_id) return;
    stockOutForm.post(route('materials.stock-out', stockOutForm.material_id), {
        onSuccess: () => {
            showStockOutModal.value = false;
            stockOutForm.reset();
        },
    });
};

const selectedStockInMat = computed(() =>
    props.allMaterials.find((m) => m.id === Number(stockInForm.material_id))
);

const selectedStockOutMat = computed(() =>
    props.allMaterials.find((m) => m.id === Number(stockOutForm.material_id))
);

const isStockOutExceeded = computed(() => {
    if (!selectedStockOutMat.value || !stockOutForm.quantity) return false;
    return Number(stockOutForm.quantity) > Number(selectedStockOutMat.value.current_stock);
});

const removeMaterial = (mat: MaterialItem) => {
    if (confirm(`Delete material "${mat.name} (${mat.code})"?`)) {
        router.delete(route('materials.destroy', mat.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Raw Materials & Chemicals Store" />
    <ErpLayout title="Raw Materials & Chemicals Store">
        <!-- Page Header -->
        <PageHeader
            title="Raw Materials & Chemicals Store"
            subtitle="Central inventory management: live balances, automated chemical recipe deductions, and quick manual stock in/out."
        >
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700"
                        @click="openStockIn()"
                    >
                        <PackagePlus class="h-4 w-4" />
                        <span>+ Record Stock In</span>
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-amber-700"
                        @click="openStockOut()"
                    >
                        <PackageMinus class="h-4 w-4" />
                        <span>- Issue Stock Out</span>
                    </button>
                    <Link
                        :href="route('monthly-statements.index')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-bold text-amber-900 shadow-sm transition-colors hover:bg-amber-100"
                    >
                        <FileText class="h-4 w-4 text-amber-700" />
                        <span>Monthly Statement (Chemicals)</span>
                    </Link>
                    <Link
                        :href="route('materials.create')"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50"
                    >
                        <Plus class="h-4 w-4 text-slate-500" />
                        <span>New Material Code</span>
                    </Link>
                </div>
            </template>
        </PageHeader>

        <!-- Top Metric Summary Cards -->
        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Materials</span>
                    <div class="rounded-lg bg-slate-100 p-2 text-slate-600">
                        <Boxes class="h-5 w-5" />
                    </div>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-2xl font-bold tracking-tight text-slate-900">{{ metrics.total_items }}</span>
                    <span class="text-xs text-slate-500">active items in store</span>
                </div>
                <div class="mt-2 text-xs text-emerald-600 font-medium">
                    {{ metrics.healthy_stock_count }} items healthy balance
                </div>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-800">Critical / Low Stock</span>
                    <div class="rounded-lg bg-amber-100 p-2 text-amber-700">
                        <AlertTriangle class="h-5 w-5" />
                    </div>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-2xl font-bold tracking-tight text-amber-900">{{ metrics.low_stock_count }}</span>
                    <span class="text-xs font-medium text-amber-700">at or below reorder level</span>
                </div>
                <div class="mt-2 text-xs text-amber-600">
                    Needs purchase requisition soon
                </div>
            </div>

            <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-rose-800">Stock Out (Zero)</span>
                    <div class="rounded-lg bg-rose-100 p-2 text-rose-700">
                        <ShieldAlert class="h-5 w-5" />
                    </div>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-2xl font-bold tracking-tight text-rose-900">{{ metrics.out_of_stock_count }}</span>
                    <span class="text-xs font-medium text-rose-700">empty stock items</span>
                </div>
                <div class="mt-2 text-xs text-rose-600">
                    Production floor may halt
                </div>
            </div>

            <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-800">Total Store Valuation</span>
                    <div class="rounded-lg bg-emerald-100 p-2 text-emerald-700">
                        <DollarSign class="h-5 w-5" />
                    </div>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-2xl font-bold tracking-tight text-emerald-900">{{ money(metrics.total_valuation) }}</span>
                </div>
                <div class="mt-2 text-xs text-emerald-700 font-medium">
                    Calculated standard inventory value
                </div>
            </div>
        </div>

        <!-- Tab Bar -->
        <div class="mb-4 border-b border-slate-200">
            <nav class="flex gap-4">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 border-b-2 py-3 px-1 text-sm font-semibold transition-colors"
                    :class="activeTab === 'inventory' ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    @click="switchTab('inventory')"
                >
                    <Boxes class="h-4 w-4" />
                    <span>Live Materials Stock ({{ materials.total }})</span>
                </button>

                <button
                    type="button"
                    class="inline-flex items-center gap-2 border-b-2 py-3 px-1 text-sm font-semibold transition-colors"
                    :class="activeTab === 'ledger' ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                    @click="switchTab('ledger')"
                >
                    <History class="h-4 w-4" />
                    <span>Stock Movement Ledger &amp; Auto-Deductions</span>
                </button>
            </nav>
        </div>

        <!-- Filter & Search Bar -->
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
            <div class="flex flex-1 flex-wrap items-center gap-2 min-w-[280px]">
                <div class="relative flex-1 min-w-[200px] max-w-sm">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search code, name, remarks..."
                        class="w-full erp-input pl-9 text-sm"
                        @keyup.enter="applyFilter()"
                    />
                </div>

                <select
                    v-if="activeTab === 'inventory'"
                    v-model="selectedCategory"
                    class="erp-input text-sm py-1.5 min-w-[160px]"
                    @change="applyFilter()"
                >
                    <option value="">All Categories</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                        {{ cat.name }}
                    </option>
                </select>

                <select
                    v-if="activeTab === 'inventory'"
                    v-model="selectedStatus"
                    class="erp-input text-sm py-1.5 min-w-[150px]"
                    @change="applyFilter()"
                >
                    <option value="all">All Stock Status</option>
                    <option value="low">⚠️ Low Stock Alerts</option>
                    <option value="out">🛑 Out of Stock (Zero)</option>
                    <option value="available">✅ Healthy Stock</option>
                </select>

                <button
                    type="button"
                    class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700"
                    @click="applyFilter()"
                >
                    Filter
                </button>

                <button
                    v-if="search || selectedCategory || selectedStatus !== 'all'"
                    type="button"
                    class="text-xs text-slate-500 hover:text-slate-800 underline"
                    @click="resetFilter"
                >
                    Clear Filters
                </button>
            </div>

            <div class="text-xs text-slate-500">
                <span v-if="activeTab === 'inventory'">Showing {{ materials.from || 0 }} - {{ materials.to || 0 }} of {{ materials.total }} materials</span>
                <span v-else>Showing {{ ledgers.from || 0 }} - {{ ledgers.to || 0 }} of {{ ledgers.total }} ledger logs</span>
            </div>
        </div>

        <!-- ============================================================= -->
        <!-- TAB 1: Live Materials Stock Table                             -->
        <!-- ============================================================= -->
        <div v-if="activeTab === 'inventory'" class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Material Code</th>
                            <th class="px-4 py-3">Item Name</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3 text-right">Current Stock</th>
                            <th class="px-4 py-3 text-right">Reorder Alert</th>
                            <th class="px-4 py-3 text-right">Standard Cost</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Quick Store Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="mat in materials.data"
                            :key="mat.id"
                            class="hover:bg-slate-50/80 transition-colors"
                            :class="{ 'bg-rose-50/30': isOut(mat), 'bg-amber-50/30': isLow(mat) }"
                        >
                            <td class="px-4 py-3 font-mono font-semibold text-slate-900">
                                {{ mat.code }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800">{{ mat.name }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">
                                <span class="rounded bg-slate-100 px-2 py-0.5 font-medium text-slate-600">
                                    {{ mat.category?.name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span
                                    class="font-mono text-sm font-bold"
                                    :class="{
                                        'text-rose-600': isOut(mat),
                                        'text-amber-600': isLow(mat),
                                        'text-slate-800': !isLow(mat) && !isOut(mat)
                                    }"
                                >
                                    {{ num(mat.current_stock) }}
                                </span>
                                <span class="ml-1 text-xs font-semibold text-slate-500 uppercase">{{ mat.uom }}</span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-500">
                                {{ num(mat.reorder_level) }} {{ mat.uom }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-700">
                                {{ money(mat.standard_cost) }} / {{ mat.uom }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    v-if="isOut(mat)"
                                    class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700"
                                >
                                    Out of Stock
                                </span>
                                <span
                                    v-else-if="isLow(mat)"
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800"
                                >
                                    Low Stock
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800"
                                >
                                    In Stock
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        title="Record Stock In for this material"
                                        class="inline-flex items-center gap-1 rounded bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors"
                                        @click="openStockIn(mat)"
                                    >
                                        <PackagePlus class="h-3.5 w-3.5" />
                                        <span>+ In</span>
                                    </button>

                                    <button
                                        type="button"
                                        title="Issue Stock Out for this material"
                                        class="inline-flex items-center gap-1 rounded bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-100 transition-colors"
                                        :disabled="Number(mat.current_stock) <= 0"
                                        :class="{ 'opacity-50 cursor-not-allowed': Number(mat.current_stock) <= 0 }"
                                        @click="openStockOut(mat)"
                                    >
                                        <PackageMinus class="h-3.5 w-3.5" />
                                        <span>- Out</span>
                                    </button>

                                    <Link
                                        :href="route('materials.edit', mat.id)"
                                        class="rounded px-2 py-1 text-xs font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        class="rounded px-2 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 hover:text-rose-800"
                                        @click="removeMaterial(mat)"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="!materials.data.length">
                            <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-400">
                                No raw materials found matching your filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="materials.links" :from="materials.from" :to="materials.to" :total="materials.total" />
        </div>

        <!-- ============================================================= -->
        <!-- TAB 2: Stock Movement Ledger & Recipe Auto-Deductions         -->
        <!-- ============================================================= -->
        <div v-else class="erp-panel">
            <div class="border-b border-slate-100 bg-slate-50/50 p-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Factory Store Transaction History</h3>
                        <p class="text-xs text-slate-500">
                            Transparent audit trail tracking manual receipts, manual issues, and automatic formula deductions when chemical recipes are mixed.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1 rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-semibold text-purple-800">
                            <FlaskConical class="h-3.5 w-3.5" /> Auto-Deducted by Recipe
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                            <ArrowDownRight class="h-3.5 w-3.5" /> Stock In (Receipt)
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                            <ArrowUpRight class="h-3.5 w-3.5" /> Stock Out (Issue)
                        </span>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Date &amp; Time</th>
                            <th class="px-4 py-3">Material</th>
                            <th class="px-4 py-3 text-center">Movement Type</th>
                            <th class="px-4 py-3 text-right">Qty In (+)</th>
                            <th class="px-4 py-3 text-right">Qty Out (-)</th>
                            <th class="px-4 py-3 text-right">Balance After</th>
                            <th class="px-4 py-3">Reference / Notes</th>
                            <th class="px-4 py-3">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="ledger in ledgers.data"
                            :key="ledger.id"
                            class="hover:bg-slate-50 transition-colors"
                        >
                            <td class="px-4 py-3 font-mono text-xs text-slate-600 whitespace-nowrap">
                                {{ new Date(ledger.created_at).toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold text-slate-800">
                                    {{ ledger.material?.code ?? '—' }}
                                </div>
                                <div class="text-xs text-slate-600">
                                    {{ ledger.material?.name ?? '—' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span
                                    v-if="ledger.reference_type === 'chemical_batch'"
                                    class="inline-flex items-center gap-1 rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-semibold text-purple-800"
                                >
                                    <FlaskConical class="h-3 w-3" />
                                    Recipe Batch Auto-Deduction
                                </span>
                                <span
                                    v-else-if="Number(ledger.quantity_in) > 0"
                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800"
                                >
                                    <ArrowDownRight class="h-3 w-3" />
                                    Stock In / Receipt
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800"
                                >
                                    <ArrowUpRight class="h-3 w-3" />
                                    Manual Issue
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs">
                                <span v-if="Number(ledger.quantity_in) > 0" class="font-bold text-emerald-600">
                                    +{{ num(ledger.quantity_in) }} {{ ledger.material?.uom }}
                                </span>
                                <span v-else class="text-slate-300">—</span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs">
                                <span v-if="Number(ledger.quantity_out) > 0" class="font-bold text-rose-600">
                                    -{{ num(ledger.quantity_out) }} {{ ledger.material?.uom }}
                                </span>
                                <span v-else class="text-slate-300">—</span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-slate-800">
                                {{ num(ledger.balance_after) }} {{ ledger.material?.uom }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700 max-w-xs">
                                <div class="truncate" :title="ledger.notes || ''">
                                    {{ ledger.notes || '—' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                                {{ ledger.createdBy?.name ?? 'System' }}
                            </td>
                        </tr>

                        <tr v-if="!ledgers.data.length">
                            <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-400">
                                No stock ledger transactions recorded yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="ledgers.links" :from="ledgers.from" :to="ledgers.to" :total="ledgers.total" />
        </div>

        <!-- ============================================================= -->
        <!-- MODAL 1: RECORD STOCK IN (RECEIPT)                            -->
        <!-- ============================================================= -->
        <div
            v-if="showStockInModal"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 bg-emerald-50 px-6 py-4">
                    <div class="flex items-center gap-2">
                        <div class="rounded-lg bg-emerald-600 p-1.5 text-white">
                            <PackagePlus class="h-5 w-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Record Stock In (Material Arrival)</h3>
                            <p class="text-xs text-slate-600">Stock balance will automatically increment.</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-200/50 hover:text-slate-700"
                        @click="showStockInModal = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitStockIn" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Select Raw Material *</label>
                        <select
                            v-model="stockInForm.material_id"
                            class="w-full erp-input text-sm font-medium"
                            required
                            @change="onStockInMaterialChange"
                        >
                            <option value="" disabled>-- Choose material --</option>
                            <option v-for="m in allMaterials" :key="m.id" :value="m.id">
                                [{{ m.code }}] {{ m.name }} (Current: {{ num(m.current_stock) }} {{ m.uom }})
                            </option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Quantity to In * ({{ selectedStockInMat?.uom ?? 'unit' }})
                            </label>
                            <input
                                v-model.number="stockInForm.quantity"
                                type="number"
                                step="0.001"
                                min="0.001"
                                placeholder="e.g. 50"
                                class="w-full erp-input text-sm font-mono font-semibold"
                                required
                            />
                            <div v-if="stockInForm.errors.quantity" class="mt-1 text-xs text-rose-600">
                                {{ stockInForm.errors.quantity }}
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Unit Cost (৳)
                            </label>
                            <input
                                v-model.number="stockInForm.unit_cost"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="Cost per unit"
                                class="w-full erp-input text-sm font-mono"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Supplier / Source
                            </label>
                            <input
                                v-model="stockInForm.supplier_name"
                                type="text"
                                placeholder="e.g. ChemSource BD"
                                class="w-full erp-input text-sm"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Challan / Invoice No
                            </label>
                            <input
                                v-model="stockInForm.challan_number"
                                type="text"
                                placeholder="e.g. CH-2026-99"
                                class="w-full erp-input text-sm"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Storage Warehouse
                        </label>
                        <select v-model="stockInForm.warehouse_id" class="w-full erp-input text-sm">
                            <option v-for="w in warehouses" :key="w.id" :value="w.id">
                                {{ w.name }} ({{ w.code }})
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Notes / Remarks
                        </label>
                        <textarea
                            v-model="stockInForm.notes"
                            rows="2"
                            placeholder="Optional receipt notes..."
                            class="w-full erp-input text-sm"
                        ></textarea>
                    </div>

                    <!-- Live Balance Preview -->
                    <div v-if="selectedStockInMat && Number(stockInForm.quantity) > 0" class="rounded-lg bg-emerald-50 p-3 text-xs text-emerald-800">
                        <div class="flex justify-between font-medium">
                            <span>Current Stock:</span>
                            <span class="font-mono">{{ num(selectedStockInMat.current_stock) }} {{ selectedStockInMat.uom }}</span>
                        </div>
                        <div class="flex justify-between font-bold mt-1">
                            <span>New Stock Balance After:</span>
                            <span class="font-mono text-emerald-700">
                                {{ num(Number(selectedStockInMat.current_stock) + Number(stockInForm.quantity)) }} {{ selectedStockInMat.uom }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700"
                            @click="showStockInModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white shadow hover:bg-emerald-700 transition-colors"
                            :disabled="stockInForm.processing"
                        >
                            <RefreshCw v-if="stockInForm.processing" class="h-4 w-4 animate-spin" />
                            <span>Confirm Stock In</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================================= -->
        <!-- MODAL 2: RECORD MANUAL STOCK OUT (ISSUE)                      -->
        <!-- ============================================================= -->
        <div
            v-if="showStockOutModal"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 bg-amber-50 px-6 py-4">
                    <div class="flex items-center gap-2">
                        <div class="rounded-lg bg-amber-600 p-1.5 text-white">
                            <PackageMinus class="h-5 w-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Record Manual Material Issue (Stock Out)</h3>
                            <p class="text-xs text-slate-600">Material will be deducted from current stock balance.</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-200/50 hover:text-slate-700"
                        @click="showStockOutModal = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitStockOut" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Select Raw Material *</label>
                        <select
                            v-model="stockOutForm.material_id"
                            class="w-full erp-input text-sm font-medium"
                            required
                        >
                            <option value="" disabled>-- Choose material --</option>
                            <option
                                v-for="m in allMaterials"
                                :key="m.id"
                                :value="m.id"
                                :disabled="Number(m.current_stock) <= 0"
                            >
                                [{{ m.code }}] {{ m.name }} (Available: {{ num(m.current_stock) }} {{ m.uom }})
                            </option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Quantity to Issue * ({{ selectedStockOutMat?.uom ?? 'unit' }})
                            </label>
                            <input
                                v-model.number="stockOutForm.quantity"
                                type="number"
                                step="0.001"
                                min="0.001"
                                :max="selectedStockOutMat ? Number(selectedStockOutMat.current_stock) : undefined"
                                placeholder="e.g. 5"
                                class="w-full erp-input text-sm font-mono font-semibold"
                                :class="{ 'border-rose-400 ring-rose-400': isStockOutExceeded }"
                                required
                            />
                            <div v-if="isStockOutExceeded" class="mt-1 text-xs text-rose-600 font-medium">
                                Exceeds available stock ({{ num(selectedStockOutMat?.current_stock ?? 0) }} {{ selectedStockOutMat?.uom }})!
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Issue Purpose *
                            </label>
                            <select v-model="stockOutForm.purpose" class="w-full erp-input text-sm" required>
                                <option value="Factory Maintenance & Cleaning">Factory Maintenance &amp; Cleaning</option>
                                <option value="Machine Lubrication & Floor Consumable">Machine Lubrication / Consumable</option>
                                <option value="Lab Trial / Sampling R&D">Lab Trial / Sampling R&amp;D</option>
                                <option value="Damaged / Expired / Scrap">Damaged / Expired / Scrap</option>
                                <option value="Emergency Floor Requirement">Emergency Floor Requirement</option>
                                <option value="Other Non-Recipe Use">Other Non-Recipe Use</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Issued To (Person / Department)
                            </label>
                            <input
                                v-model="stockOutForm.issued_to"
                                type="text"
                                placeholder="e.g. Maintenance Team, Mr. Salam"
                                class="w-full erp-input text-sm"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                                Source Warehouse
                            </label>
                            <select v-model="stockOutForm.warehouse_id" class="w-full erp-input text-sm">
                                <option v-for="w in warehouses" :key="w.id" :value="w.id">
                                    {{ w.name }} ({{ w.code }})
                                </option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Notes / Authorization Details
                        </label>
                        <textarea
                            v-model="stockOutForm.notes"
                            rows="2"
                            placeholder="Reason for manual withdrawal..."
                            class="w-full erp-input text-sm"
                        ></textarea>
                    </div>

                    <!-- Live Remaining Preview -->
                    <div
                        v-if="selectedStockOutMat && Number(stockOutForm.quantity) > 0 && !isStockOutExceeded"
                        class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800"
                    >
                        <div class="flex justify-between font-medium">
                            <span>Current Available:</span>
                            <span class="font-mono">{{ num(selectedStockOutMat.current_stock) }} {{ selectedStockOutMat.uom }}</span>
                        </div>
                        <div class="flex justify-between font-bold mt-1">
                            <span>Remaining Stock Balance:</span>
                            <span class="font-mono text-amber-900">
                                {{ num(Number(selectedStockOutMat.current_stock) - Number(stockOutForm.quantity)) }} {{ selectedStockOutMat.uom }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700"
                            @click="showStockOutModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-5 py-2 text-sm font-semibold text-white shadow hover:bg-amber-700 transition-colors"
                            :disabled="stockOutForm.processing || isStockOutExceeded"
                            :class="{ 'opacity-50 cursor-not-allowed': isStockOutExceeded }"
                        >
                            <RefreshCw v-if="stockOutForm.processing" class="h-4 w-4 animate-spin" />
                            <span>Confirm Stock Out</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </ErpLayout>
</template>
