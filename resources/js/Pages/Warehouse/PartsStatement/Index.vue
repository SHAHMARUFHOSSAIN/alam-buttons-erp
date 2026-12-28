<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowUpRight,
    Boxes,
    Calendar,
    Check,
    ChevronLeft,
    ChevronRight,
    Clock,
    DollarSign,
    Edit2,
    Factory,
    FileSpreadsheet,
    FileText,
    Filter,
    Layers,
    PackageMinus,
    PackagePlus,
    Plus,
    Printer,
    Save,
    Search,
    Sliders,
    Sparkles,
    Trash2,
    Wrench,
    X,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

interface StatementSummary {
    id: number;
    month_year: string;
    title: string;
    total_stock: string | number;
    total_used: string | number;
    total_balance: string | number;
    total_stock_price: string | number;
    total_used_price: string | number;
    total_balance_price: string | number;
}

interface StatementItem {
    id: number | null;
    spare_part_id: number | null;
    code?: string;
    sl_no: number;
    section: string;
    item_name: string;
    uom: string;
    unit_price: number | string;
    reorder_level?: number | string;
    shelf_location?: string | null;
    prvs_stock: number | string;
    prvs_stock_price: number | string;
    store_in: number | string;
    store_in_price: number | string;
    total_stock: number | string;
    total_stock_price: number | string;
    used: number | string;
    used_price: number | string;
    new_balance: number | string;
    balance_price: number | string;
    remarks: string | null;
}

interface StatementDetail {
    id: number | null;
    month_year: string;
    title: string;
    total_prvs_stock: number | string;
    total_store_in: number | string;
    total_stock: number | string;
    total_used: number | string;
    total_balance: number | string;
    total_prvs_stock_price: number | string;
    total_store_in_price: number | string;
    total_stock_price: number | string;
    total_used_price: number | string;
    total_balance_price: number | string;
    presented_by: string;
    notes: string | null;
    items?: StatementItem[];
}

interface DailyLog {
    id: number;
    transaction_type: string;
    reference_type: string | null;
    quantity_in: string | number;
    quantity_out: string | number;
    balance_after: string | number;
    unit_cost: string | number;
    purpose: string | null;
    issued_to: string | null;
    notes: string | null;
    created_at: string;
    spare_part?: { id: number; code: string; name: string; uom: string; section: string };
    machine?: { id: number; code: string; name: string };
    createdBy?: { id: number; name: string };
}

interface DailyData {
    date: string;
    formatted_date: string;
    total_used_qty: number;
    total_used_cost: number;
    total_in_qty: number;
    total_in_cost: number;
    total_logs_count: number;
    distinct_parts_used: number;
    machines_serviced_count: number;
    used_parts_breakdown: Record<string, number>;
    machines_breakdown: Record<string, number>;
    logs: DailyLog[];
}

interface SparePartOption {
    id: number;
    code: string;
    name: string;
    section: string;
    uom: string;
    unit_price: number | string;
    current_stock: number | string;
    reorder_level?: number | string;
    shelf_location?: string | null;
}

interface MachineOption {
    id: number;
    code: string;
    name: string;
    stage?: string | null;
    status?: string | null;
}

const props = defineProps<{
    tab: string;
    selectedMonth: string;
    selectedMonthLabel: string;
    selectedDate: string;
    formattedDate: string;
    monthOptions: Array<{ value: string; label: string; is_saved: boolean }>;
    savedStatements: StatementSummary[];
    currentStatement: StatementDetail | null;
    groupedItems: Record<string, StatementItem[]>;
    sections: string[];
    isSavedSnapshot: boolean;
    dailyData: DailyData;
    spareParts: SparePartOption[];
    machines: MachineOption[];
    search?: string;
    sectionFilter?: string;
}>();

const currentTab = ref(props.tab || 'monthly');
const currentMonth = ref(props.selectedMonth);
const currentDate = ref(props.selectedDate);
const searchQuery = ref(props.search || '');
const activeSection = ref(props.sectionFilter || '');
const showValuation = ref(false); // Toggle: Quantity Only (PDF) vs With Valuation (৳)

// Active Item Tracking for Row-Level Quick Actions
const selectedItemForAction = ref<StatementItem | null>(null);

// Modal 1: Stock In (Receipt)
const showStockInModal = ref(false);
const stockInForm = useForm({
    spare_part_id: '' as string | number,
    statement_item_id: null as number | null,
    statement_id: null as number | null,
    quantity: 1,
    unit_cost: '' as string | number,
    supplier: '',
    notes: '',
});

// Modal 2: Stock Out (Issue to Machine / Floor)
const showIssueModal = ref(false);
const issueForm = useForm({
    spare_part_id: '' as string | number,
    statement_item_id: null as number | null,
    statement_id: null as number | null,
    quantity: 1,
    machine_id: '',
    issued_to: '',
    purpose: 'Machine Maintenance / Replacement',
    notes: '',
});

// Modal 3: Set / Edit Unit Price & Row Values (or Master Spare Part when dynamic)
const showItemEditModal = ref(false);
const editingItem = ref<StatementItem | null>(null);
const itemEditForm = useForm({
    unit_price: 0,
    prvs_stock: 0,
    store_in: 0,
    used: 0,
    remarks: '',
});
const partEditForm = useForm({
    name: '',
    section: 'Spare Parts Items (Button)',
    uom: 'Pis',
    unit_price: 0,
    reorder_level: 5,
    shelf_location: '',
});

// Modal 4: Add New Master Spare Part
const showAddPartModal = ref(false);
const addPartForm = useForm({
    name: '',
    code: '',
    section: props.sections[0] || 'Spare Parts Items (Button)',
    uom: 'Pis',
    unit_price: '' as string | number,
    opening_stock: 0 as number | string,
    reorder_level: 5 as number | string,
    shelf_location: '',
});

// Watch props sync
watch(() => props.selectedMonth, (val) => { currentMonth.value = val; });
watch(() => props.selectedDate, (val) => { currentDate.value = val; });
watch(() => props.tab, (val) => { currentTab.value = val; });

const switchTab = (tab: string) => {
    currentTab.value = tab;
    router.get(
        route('monthly-parts-statements.index'),
        {
            tab,
            month: currentMonth.value,
            date: currentDate.value,
            search: searchQuery.value,
            section: activeSection.value,
        },
        { preserveState: true, replace: true }
    );
};

const changeMonth = (targetMonth?: string) => {
    const monthVal = targetMonth || currentMonth.value;
    if (!monthVal) return;
    currentMonth.value = monthVal;
    router.get(
        route('monthly-parts-statements.index'),
        {
            tab: 'monthly',
            month: monthVal,
            date: currentDate.value,
            search: searchQuery.value,
            section: activeSection.value,
        },
        { preserveState: true }
    );
};

const shiftMonth = (offset: number) => {
    const val = currentMonth.value || '2026-08';
    const parts = val.split('-');
    let year = parseInt(parts[0], 10) || 2026;
    let month = (parseInt(parts[1], 10) || 8) + offset;

    if (month > 12) {
        month = 1;
        year += 1;
    } else if (month < 1) {
        month = 12;
        year -= 1;
    }

    const nextMonth = `${year}-${String(month).padStart(2, '0')}`;
    changeMonth(nextMonth);
};

const changeDate = (targetDate?: string) => {
    const dateVal = targetDate || currentDate.value;
    if (!dateVal) return;
    currentDate.value = dateVal;
    router.get(
        route('monthly-parts-statements.index'),
        {
            tab: 'daily',
            month: currentMonth.value,
            date: dateVal,
        },
        { preserveState: true }
    );
};

const shiftDate = (offset: number) => {
    const current = new Date(currentDate.value || new Date());
    current.setDate(current.getDate() + offset);
    currentDate.value = current.toISOString().split('T')[0];
    changeDate();
};

const setDateQuick = (daysOffset: number) => {
    const d = new Date();
    d.setDate(d.getDate() + daysOffset);
    currentDate.value = d.toISOString().split('T')[0];
    changeDate();
};

const applyFilter = () => {
    router.get(
        route('monthly-parts-statements.index'),
        {
            tab: currentTab.value,
            month: currentMonth.value,
            date: currentDate.value,
            search: searchQuery.value,
            section: activeSection.value,
        },
        { preserveState: true, replace: true }
    );
};

const filterBySection = (sec: string) => {
    activeSection.value = activeSection.value === sec ? '' : sec;
    applyFilter();
};

const clearSearch = () => {
    searchQuery.value = '';
    applyFilter();
};

// ==========================================
// Quick Action Handlers for Item Rows
// ==========================================

// 1. Stock In Trigger (Row or Top Button)
const openStockIn = (item?: StatementItem) => {
    stockInForm.reset();
    selectedItemForAction.value = item || null;

    if (item) {
        stockInForm.spare_part_id = item.spare_part_id || '';
        stockInForm.statement_item_id = item.id;
        stockInForm.statement_id = props.currentStatement?.id ?? null;
        stockInForm.unit_cost = Number(item.unit_price) > 0 ? Number(item.unit_price) : '';
        stockInForm.quantity = 1;
    } else if (props.spareParts.length > 0) {
        stockInForm.spare_part_id = props.spareParts[0].id;
        stockInForm.unit_cost = Number(props.spareParts[0].unit_price) || '';
    }

    showStockInModal.value = true;
};

const onStockInPartChange = () => {
    const part = props.spareParts.find((p) => p.id === Number(stockInForm.spare_part_id));
    if (part) {
        stockInForm.unit_cost = Number(part.unit_price) || '';
    }
};

const submitStockIn = () => {
    stockInForm.post(route('monthly-parts-statements.stock-in'), {
        preserveScroll: true,
        onSuccess: () => {
            showStockInModal.value = false;
            stockInForm.reset();
            selectedItemForAction.value = null;
        },
    });
};

// 2. Issue / Stock Out Trigger (Row or Top Button)
const openIssue = (item?: StatementItem) => {
    issueForm.reset();
    selectedItemForAction.value = item || null;

    if (item) {
        issueForm.spare_part_id = item.spare_part_id || '';
        issueForm.statement_item_id = item.id;
        issueForm.statement_id = props.currentStatement?.id ?? null;
        issueForm.quantity = 1;
        issueForm.purpose = 'Machine Maintenance / Replacement';
    } else if (props.spareParts.length > 0) {
        issueForm.spare_part_id = props.spareParts[0].id;
        issueForm.purpose = 'Machine Maintenance / Replacement';
    }

    showIssueModal.value = true;
};

const submitIssue = () => {
    issueForm.post(route('monthly-parts-statements.issue'), {
        preserveScroll: true,
        onSuccess: () => {
            showIssueModal.value = false;
            issueForm.reset();
            selectedItemForAction.value = null;
        },
    });
};

// 3. Edit Item / Price Modal Trigger
const openEditItemModal = (item: StatementItem) => {
    editingItem.value = item;
    if (item.id) {
        itemEditForm.unit_price = Number(item.unit_price || 0);
        itemEditForm.prvs_stock = Number(item.prvs_stock || 0);
        itemEditForm.store_in = Number(item.store_in || 0);
        itemEditForm.used = Number(item.used || 0);
        itemEditForm.remarks = item.remarks || '';
    } else {
        partEditForm.name = item.item_name;
        partEditForm.section = item.section || props.sections[0] || 'Spare Parts Items (Button)';
        partEditForm.uom = item.uom || 'Pis';
        partEditForm.unit_price = Number(item.unit_price || 0);
        partEditForm.reorder_level = Number(item.reorder_level ?? 5);
        partEditForm.shelf_location = item.shelf_location || '';
    }
    showItemEditModal.value = true;
};

const submitItemEdit = () => {
    if (!editingItem.value) return;
    if (editingItem.value.id) {
        itemEditForm.patch(route('monthly-parts-statements.update-item', editingItem.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                showItemEditModal.value = false;
                editingItem.value = null;
            },
        });
    } else if (editingItem.value.spare_part_id) {
        partEditForm.patch(route('monthly-parts-statements.parts.update', editingItem.value.spare_part_id), {
            preserveScroll: true,
            onSuccess: () => {
                showItemEditModal.value = false;
                editingItem.value = null;
            },
        });
    }
};

// 4. Add New Master Spare Part Modal Trigger
const openAddPartModal = () => {
    addPartForm.reset();
    addPartForm.clearErrors();
    addPartForm.section = activeSection.value || props.sections[0] || 'Spare Parts Items (Button)';
    addPartForm.uom = 'Pis';
    addPartForm.opening_stock = 0;
    addPartForm.reorder_level = 5;
    showAddPartModal.value = true;
};

const submitAddPart = () => {
    addPartForm.post(route('monthly-parts-statements.parts.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showAddPartModal.value = false;
            addPartForm.reset();
        },
    });
};

const removeSparePart = (item: StatementItem) => {
    if (!item.spare_part_id) return;
    if (confirm(`Delete or remove "${item.item_name}" from active spare parts?`)) {
        router.delete(route('monthly-parts-statements.parts.destroy', item.spare_part_id), { preserveScroll: true });
    }
};

// Live computed balance inside edit modal
const computedEditTotalStock = computed(() => {
    return Number(itemEditForm.prvs_stock || 0) + Number(itemEditForm.store_in || 0);
});

const computedEditBalance = computed(() => {
    return Math.max(0, computedEditTotalStock.value - Number(itemEditForm.used || 0));
});

// Helper formatters
const money = (val: number | string) => {
    const num = Number(val || 0);
    return num === 0 ? '—' : '৳ ' + Math.round(num).toLocaleString('en-US');
};

const moneyZero = (val: number | string) => {
    const num = Number(val || 0);
    return '৳ ' + Math.round(num).toLocaleString('en-US');
};

const qty = (val: number | string) => {
    const num = Number(val || 0);
    return num.toLocaleString('en-US') + ' Pis';
};

// Section Subtotal Computations
const calculateSubtotals = (items: StatementItem[]) => {
    let prvs = 0;
    let prvsPrice = 0;
    let inQty = 0;
    let inPrice = 0;
    let stock = 0;
    let stockPrice = 0;
    let used = 0;
    let usedPrice = 0;
    let bal = 0;
    let balPrice = 0;

    for (const it of items) {
        prvs += Number(it.prvs_stock || 0);
        prvsPrice += Number(it.prvs_stock_price || 0);
        inQty += Number(it.store_in || 0);
        inPrice += Number(it.store_in_price || 0);
        stock += Number(it.total_stock || 0);
        stockPrice += Number(it.total_stock_price || 0);
        used += Number(it.used || 0);
        usedPrice += Number(it.used_price || 0);
        bal += Number(it.new_balance || 0);
        balPrice += Number(it.balance_price || 0);
    }

    return { prvs, prvsPrice, inQty, inPrice, stock, stockPrice, used, usedPrice, bal, balPrice };
};

const totalItemsCount = computed(() => {
    let count = 0;
    for (const sec in props.groupedItems) {
        count += props.groupedItems[sec].length;
    }
    return count;
});
</script>

<template>
    <Head title="Spare Parts &amp; Maintenance Store Statement — Alam Buttons Ltd." />

    <ErpLayout title="Spare Parts &amp; Maintenance Store">
        <div class="space-y-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <!-- Header Banner -->
            <PageHeader
                title="Monthly Statement Of Store (Parts &amp; Ohters)"
                description="Dedicated store statement for mechanical spare parts, belts, bearings, packing cartons, consumables &amp; maintenance materials."
            >
                <template #actions>
                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Print Official Statement -->
                        <a
                            :href="route('monthly-parts-statements.print', { month: selectedMonth, show_price: showValuation })"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                        >
                            <Printer class="h-4 w-4 text-slate-500" />
                            <span>Print Official Report</span>
                        </a>

                        <!-- Add New Master Spare Part Button -->
                        <button
                            type="button"
                            @click="openAddPartModal()"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-slate-800 transition-colors"
                        >
                            <Plus class="h-4 w-4" />
                            <span>+ Add New Part</span>
                        </button>

                        <!-- General Stock In Button -->
                        <button
                            type="button"
                            @click="openStockIn()"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition-colors"
                        >
                            <PackagePlus class="h-4 w-4" />
                            <span>+ Store In (Receive)</span>
                        </button>

                        <!-- General Issue Part Button -->
                        <button
                            type="button"
                            @click="openIssue()"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-700 transition-colors"
                        >
                            <PackageMinus class="h-4 w-4" />
                            <span>- Issue Part to Machine</span>
                        </button>
                    </div>
                </template>
            </PageHeader>

            <!-- Navigation Tabs: Monthly Statement vs Daily Consumption -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                <div class="inline-flex rounded-xl bg-slate-100 p-1 shadow-inner">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-bold transition-all"
                        :class="currentTab === 'monthly' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        @click="switchTab('monthly')"
                    >
                        <FileSpreadsheet class="h-4 w-4" />
                        <span>Monthly Statement (Store Official)</span>
                    </button>

                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-bold transition-all"
                        :class="currentTab === 'daily' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        @click="switchTab('daily')"
                    >
                        <Clock class="h-4 w-4" />
                        <span>Daily Parts Issuance &amp; Maintenance</span>
                        <span
                            v-if="dailyData.total_logs_count > 0"
                            class="rounded-full bg-indigo-100 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700"
                        >
                            {{ dailyData.total_logs_count }}
                        </span>
                    </button>
                </div>

                <!-- Display Mode Toggle (Quantity Only vs Show Valuation) -->
                <div v-if="currentTab === 'monthly'" class="flex items-center gap-2">
                    <span class="text-xs font-medium text-slate-600">Display Valuation (৳):</span>
                    <button
                        type="button"
                        @click="showValuation = !showValuation"
                        class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                        :class="showValuation ? 'bg-emerald-600' : 'bg-slate-300'"
                    >
                        <span
                            class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                            :class="showValuation ? 'translate-x-5' : 'translate-x-0'"
                        />
                    </button>
                    <span class="text-xs font-bold" :class="showValuation ? 'text-emerald-700' : 'text-slate-500'">
                        {{ showValuation ? 'Quantity + Prices (৳)' : 'Quantity Only (PDF Match)' }}
                    </span>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- TAB 1: MONTHLY STATEMENT (STORE OFFICIAL)                           -->
            <!-- =================================================================== -->
            <div v-if="currentTab === 'monthly'" class="space-y-5">
                <!-- Month Selection Bar & Quick Controls -->
                <div class="rounded-2xl border border-slate-200 bg-gradient-to-r from-emerald-50 via-teal-50 to-white p-4 shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="rounded-md bg-emerald-700 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                    Official Statement
                                </span>
                                <h3 class="text-base font-bold text-slate-800">
                                    Monthly Statement Of Store (Parts &amp; Ohters)
                                </h3>
                            </div>
                            <p class="text-xs text-slate-600">
                                Month: <strong class="text-emerald-900 font-mono text-sm">{{ selectedMonthLabel }}</strong>
                                &nbsp;•&nbsp; Presented By: <strong class="text-slate-800">{{ currentStatement?.presented_by ?? 'MD. Khalilur Rahaman (Store In-Charge Officer)' }}</strong>
                            </p>
                        </div>

                        <!-- Month Switcher Controls -->
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Prev Month Button -->
                            <button
                                type="button"
                                title="Previous Month"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                                @click="shiftMonth(-1)"
                            >
                                <ChevronLeft class="h-5 w-5" />
                            </button>

                            <!-- Month Dropdown Selector -->
                            <select
                                :value="currentMonth"
                                class="h-9 rounded-xl border-slate-300 bg-white text-xs font-bold text-slate-800 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 pr-8"
                                @change="changeMonth(($event.target as HTMLSelectElement).value)"
                            >
                                <option v-for="opt in monthOptions" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>

                            <!-- Native Month Picker -->
                            <div class="relative inline-flex items-center rounded-xl border border-slate-300 bg-white px-2 py-1 shadow-sm">
                                <Calendar class="h-4 w-4 text-slate-400 mr-1.5" />
                                <input
                                    :value="currentMonth"
                                    type="month"
                                    class="border-0 bg-transparent p-0 text-xs font-bold text-slate-800 focus:ring-0 cursor-pointer"
                                    @change="changeMonth(($event.target as HTMLInputElement).value)"
                                />
                            </div>

                            <!-- Next Month Button -->
                            <button
                                type="button"
                                title="Next Month"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                                @click="shiftMonth(1)"
                            >
                                <ChevronRight class="h-5 w-5" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 5 Grand Total KPI Cards -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Prvs Stock</span>
                        <p class="mt-1 text-base sm:text-lg font-mono font-bold text-slate-800">
                            {{ qty(currentStatement?.total_prvs_stock ?? 0) }}
                        </p>
                        <p v-if="showValuation" class="text-xs font-mono text-emerald-700 font-semibold">
                            {{ money(currentStatement?.total_prvs_stock_price ?? 0) }}
                        </p>
                        <span class="text-[10px] text-slate-400">Opening balance</span>
                    </div>

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 shadow-sm">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-800">Store In</span>
                        <p class="mt-1 text-base sm:text-lg font-mono font-bold text-emerald-700">
                            +{{ qty(currentStatement?.total_store_in ?? 0) }}
                        </p>
                        <p v-if="showValuation" class="text-xs font-mono text-emerald-700 font-semibold">
                            +{{ money(currentStatement?.total_store_in_price ?? 0) }}
                        </p>
                        <span class="text-[10px] text-emerald-600">New parts received</span>
                    </div>

                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-3.5 shadow-sm">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-800">Total Stock</span>
                        <p class="mt-1 text-base sm:text-lg font-mono font-bold text-indigo-700">
                            {{ qty(currentStatement?.total_stock ?? 0) }}
                        </p>
                        <p v-if="showValuation" class="text-xs font-mono text-indigo-700 font-semibold">
                            {{ money(currentStatement?.total_stock_price ?? 0) }}
                        </p>
                        <span class="text-[10px] text-indigo-600">Available pool</span>
                    </div>

                    <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-3.5 shadow-sm">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-800">Used (Issued)</span>
                        <p class="mt-1 text-base sm:text-lg font-mono font-bold text-rose-700">
                            -{{ qty(currentStatement?.total_used ?? 0) }}
                        </p>
                        <p v-if="showValuation" class="text-xs font-mono text-rose-700 font-semibold">
                            -{{ money(currentStatement?.total_used_price ?? 0) }}
                        </p>
                        <span class="text-[10px] text-rose-600">Issued to factory machines</span>
                    </div>

                    <div class="col-span-2 sm:col-span-1 rounded-xl border border-teal-300 bg-teal-50 p-3.5 shadow-sm ring-1 ring-teal-400/30">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-teal-900">Closing Balance</span>
                        <p class="mt-1 text-base sm:text-lg font-mono font-black text-teal-950">
                            {{ qty(currentStatement?.total_balance ?? 0) }}
                        </p>
                        <p v-if="showValuation" class="text-xs font-mono text-teal-800 font-bold">
                            {{ money(currentStatement?.total_balance_price ?? 0) }}
                        </p>
                        <span class="text-[10px] font-medium text-teal-800">Physical store inventory</span>
                    </div>
                </div>

                <!-- Search & Category Filters -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <!-- Search Input -->
                    <div class="relative flex-1 max-w-md">
                        <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search part name, belt code, bearing, tool..."
                            class="w-full rounded-xl border-slate-300 pl-9 pr-9 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                            @keyup.enter="applyFilter"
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

                    <!-- Category Quick Filter Pills -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-colors"
                            :class="activeSection === '' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            @click="filterBySection('')"
                        >
                            All Sections ({{ totalItemsCount }})
                        </button>
                        <button
                            v-for="sec in sections"
                            :key="sec"
                            type="button"
                            class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-colors"
                            :class="activeSection === sec ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100'"
                            @click="filterBySection(sec)"
                        >
                            {{ sec.replace(' Items', '') }}
                            <span v-if="groupedItems[sec]">({{ groupedItems[sec].length }})</span>
                        </button>
                    </div>
                </div>

                <!-- Main Official Parts Table (Formatted identically to the factory PDF with row-level +In, -Out, ৳Edit) -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <!-- Official Table Header Matching PDF Green Style -->
                            <thead>
                                <tr class="bg-[#92D050] text-slate-900 font-bold border-b border-slate-300">
                                    <th class="py-2.5 px-3 text-center w-12 border-r border-slate-300">SL</th>
                                    <th class="py-2.5 px-4 min-w-[200px] border-r border-slate-300">Name Of Items</th>
                                    <th v-if="showValuation" class="py-2.5 px-3 text-right border-r border-slate-300 bg-[#7fb840]">Unit Price (৳)</th>
                                    <th class="py-2.5 px-3 text-center border-r border-slate-300" :colspan="showValuation ? 2 : 1">Prvs. Stock</th>
                                    <th class="py-2.5 px-3 text-center border-r border-slate-300" :colspan="showValuation ? 2 : 1">Store In</th>
                                    <th class="py-2.5 px-3 text-center border-r border-slate-300" :colspan="showValuation ? 2 : 1">Total Stock</th>
                                    <th class="py-2.5 px-3 text-center border-r border-slate-300" :colspan="showValuation ? 2 : 1">Used</th>
                                    <th class="py-2.5 px-3 text-center border-r border-slate-300" :colspan="showValuation ? 2 : 1">New Balance</th>
                                    <th class="py-2.5 px-3 text-center min-w-[190px]">Actions (+In / -Out / ৳Edit)</th>
                                </tr>
                                <!-- Subheader row when Valuation is enabled -->
                                <tr v-if="showValuation" class="bg-[#a6db6a] text-[10px] font-bold text-slate-800 border-b border-slate-300">
                                    <th class="py-1 px-3 text-center border-r border-slate-300">#</th>
                                    <th class="py-1 px-4 border-r border-slate-300">Item Specification</th>
                                    <th class="py-1 px-3 text-right border-r border-slate-300">Rate</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Qty</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Total ৳</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Qty</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Total ৳</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Qty</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Total ৳</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Qty</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Total ৳</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Qty</th>
                                    <th class="py-1 px-2 text-right border-r border-slate-300">Total ৳</th>
                                    <th class="py-1 px-2 text-center">Row Operations</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-if="totalItemsCount === 0">
                                    <td :colspan="showValuation ? 14 : 9" class="py-12 px-6 text-center">
                                        <div class="mx-auto max-w-md space-y-3">
                                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                                                <Wrench class="h-6 w-6" />
                                            </div>
                                            <h3 class="text-sm font-bold text-slate-800">
                                                No Spare Parts Found
                                            </h3>
                                            <p class="text-xs text-slate-500">
                                                Add spare parts, belts, bearings, tools, or documents to start tracking Store In, Machine Issuance, and monthly stock balances.
                                            </p>
                                            <button
                                                type="button"
                                                @click="openAddPartModal()"
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-slate-800 transition-colors"
                                            >
                                                <Plus class="h-4 w-4" />
                                                <span>+ Add New Spare Part</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <template v-for="(items, sectionName) in groupedItems" :key="sectionName">
                                    <!-- Section Header Row Matching PDF Red Header -->
                                    <tr class="bg-rose-50 border-y border-rose-200">
                                        <td
                                            :colspan="showValuation ? 14 : 9"
                                            class="py-2 px-4 font-bold text-rose-800 tracking-wide text-xs"
                                        >
                                            <span class="inline-flex items-center gap-2">
                                                <span class="h-2 w-2 rounded-full bg-rose-600"></span>
                                                {{ sectionName }}
                                                <span class="text-[11px] font-normal text-rose-600 font-mono">({{ items.length }} items)</span>
                                            </span>
                                        </td>
                                    </tr>

                                    <!-- Section Item Rows -->
                                    <tr
                                        v-for="(item, idx) in items"
                                        :key="item.id || idx"
                                        class="hover:bg-amber-50/40 transition-colors border-b border-slate-100"
                                        :class="idx % 2 === 1 ? 'bg-slate-50/40' : 'bg-white'"
                                    >
                                        <!-- SL No -->
                                        <td class="py-2 px-3 text-center text-slate-500 font-mono text-[11px] border-r border-slate-100">
                                            {{ item.sl_no }}
                                        </td>

                                        <!-- Item Name -->
                                        <td class="py-2 px-4 font-medium text-slate-800 border-r border-slate-100">
                                            <div class="flex items-center justify-between">
                                                <span>{{ item.item_name }}</span>
                                                <span v-if="Number(item.new_balance) <= 2 && Number(item.total_stock) > 0" class="text-[9px] font-bold text-rose-600 bg-rose-50 px-1 py-0.5 rounded">
                                                    Low
                                                </span>
                                            </div>
                                            <div v-if="item.remarks" class="text-[10px] text-slate-400 mt-0.5 font-sans italic">
                                                {{ item.remarks }}
                                            </div>
                                        </td>

                                        <!-- Unit Price (when valuation enabled) -->
                                        <td v-if="showValuation" class="py-2 px-3 text-right font-mono border-r border-slate-100">
                                            <button
                                                type="button"
                                                class="group inline-flex items-center gap-1 text-slate-700 hover:text-emerald-700 font-semibold"
                                                title="Click to edit unit price"
                                                @click="openEditItemModal(item)"
                                            >
                                                <span>{{ Number(item.unit_price) > 0 ? '৳ ' + Number(item.unit_price).toFixed(2) : '—' }}</span>
                                                <Edit2 class="h-3 w-3 opacity-0 group-hover:opacity-100 text-emerald-600 transition-opacity" />
                                            </button>
                                        </td>

                                        <!-- Prvs Stock -->
                                        <td class="py-2 px-3 text-right font-mono text-slate-700 border-r border-slate-100" :class="{ 'bg-slate-50': Number(item.prvs_stock) === 0 }">
                                            {{ item.prvs_stock }} Pis
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono text-slate-500 text-[11px] border-r border-slate-100">
                                            {{ money(item.prvs_stock_price) }}
                                        </td>

                                        <!-- Store In -->
                                        <td
                                            class="py-2 px-3 text-right font-mono border-r border-slate-100"
                                            :class="Number(item.store_in) > 0 ? 'font-bold text-emerald-700 bg-emerald-50/40' : 'text-slate-400'"
                                        >
                                            {{ Number(item.store_in) > 0 ? item.store_in + ' Pis' : '—' }}
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono text-emerald-600 text-[11px] border-r border-slate-100">
                                            {{ money(item.store_in_price) }}
                                        </td>

                                        <!-- Total Stock -->
                                        <td class="py-2 px-3 text-right font-mono font-semibold text-slate-800 border-r border-slate-100">
                                            {{ item.total_stock }} Pis
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono text-slate-700 text-[11px] border-r border-slate-100">
                                            {{ money(item.total_stock_price) }}
                                        </td>

                                        <!-- Used -->
                                        <td
                                            class="py-2 px-3 text-right font-mono border-r border-slate-100"
                                            :class="Number(item.used) > 0 ? 'font-bold text-rose-700 bg-rose-50/40' : 'text-slate-400'"
                                        >
                                            {{ Number(item.used) > 0 ? item.used + ' Pis' : '—' }}
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono text-rose-600 text-[11px] border-r border-slate-100">
                                            {{ money(item.used_price) }}
                                        </td>

                                        <!-- New Balance -->
                                        <td
                                            class="py-2 px-3 text-right font-mono font-bold border-r border-slate-100"
                                            :class="Number(item.new_balance) === 0 ? 'text-slate-400' : 'text-slate-900 bg-teal-50/30'"
                                        >
                                            {{ item.new_balance }} Pis
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono font-bold text-teal-800 text-[11px] border-r border-slate-100">
                                            {{ money(item.balance_price) }}
                                        </td>

                                        <!-- ITEM ROW QUICK ACTIONS: +In, -Out, ৳Edit -->
                                        <td class="py-2 px-2 text-center whitespace-nowrap">
                                            <div class="inline-flex items-center justify-center gap-1">
                                                <!-- + In Button -->
                                                <button
                                                    type="button"
                                                    title="Record Stock In for this item"
                                                    class="inline-flex items-center gap-0.5 rounded bg-emerald-50 px-2 py-1 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition-colors shadow-2xs"
                                                    @click="openStockIn(item)"
                                                >
                                                    <PackagePlus class="h-3.5 w-3.5 text-emerald-600" />
                                                    <span>+In</span>
                                                </button>

                                                <!-- - Out Button -->
                                                <button
                                                    type="button"
                                                    title="Issue this part to machine or floor"
                                                    class="inline-flex items-center gap-0.5 rounded bg-amber-50 px-2 py-1 text-[11px] font-bold text-amber-800 hover:bg-amber-100 border border-amber-200 transition-colors shadow-2xs"
                                                    :disabled="Number(item.new_balance) <= 0"
                                                    :class="{ 'opacity-50 cursor-not-allowed': Number(item.new_balance) <= 0 }"
                                                    @click="openIssue(item)"
                                                >
                                                    <PackageMinus class="h-3.5 w-3.5 text-amber-700" />
                                                    <span>-Out</span>
                                                </button>

                                                <!-- ৳ Edit Row / Price Button -->
                                                <button
                                                    type="button"
                                                    title="Edit Unit Price, Stock, & Remarks"
                                                    class="inline-flex items-center gap-0.5 rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200 border border-slate-300 transition-colors shadow-2xs"
                                                    @click="openEditItemModal(item)"
                                                >
                                                    <Edit2 class="h-3 w-3 text-slate-600" />
                                                    <span>৳ Edit</span>
                                                </button>

                                                <!-- Delete / Remove Part Button -->
                                                <button
                                                    v-if="item.spare_part_id"
                                                    type="button"
                                                    title="Delete or Archive Spare Part"
                                                    class="inline-flex items-center justify-center rounded bg-rose-50 px-1.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-100 border border-rose-200 transition-colors shadow-2xs"
                                                    @click="removeSparePart(item)"
                                                >
                                                    <Trash2 class="h-3 w-3" />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Section Sub-total Row (Matching PDF Yellow Total Row) -->
                                    <tr class="bg-[#ffff99] font-bold text-slate-900 border-b-2 border-slate-300 text-xs">
                                        <td class="py-2 px-3 text-center border-r border-slate-300">Total =</td>
                                        <td class="py-2 px-4 border-r border-slate-300">
                                            Subtotal for {{ sectionName }}
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-3 text-right border-r border-slate-300 font-mono">—</td>
                                        <td class="py-2 px-3 text-right font-mono border-r border-slate-300">
                                            {{ calculateSubtotals(items).prvs }} Pis
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono border-r border-slate-300">
                                            {{ money(calculateSubtotals(items).prvsPrice) }}
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono border-r border-slate-300">
                                            {{ calculateSubtotals(items).inQty }} Pis
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono border-r border-slate-300">
                                            {{ money(calculateSubtotals(items).inPrice) }}
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono border-r border-slate-300">
                                            {{ calculateSubtotals(items).stock }} Pis
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono border-r border-slate-300">
                                            {{ money(calculateSubtotals(items).stockPrice) }}
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono border-r border-slate-300 text-rose-800">
                                            {{ calculateSubtotals(items).used }} Pis
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono border-r border-slate-300 text-rose-800">
                                            {{ money(calculateSubtotals(items).usedPrice) }}
                                        </td>
                                        <td class="py-2 px-3 text-right font-mono text-teal-950 font-black border-r border-slate-300">
                                            {{ calculateSubtotals(items).bal }} Pis
                                        </td>
                                        <td v-if="showValuation" class="py-2 px-2 text-right font-mono text-teal-950 font-black border-r border-slate-300">
                                            {{ money(calculateSubtotals(items).balPrice) }}
                                        </td>
                                        <td class="py-2 px-2 text-center text-[10px] text-slate-500 font-normal">
                                            Subtotal OK
                                        </td>
                                    </tr>
                                </template>
                            </tbody>

                            <!-- Grand Total Table Footer -->
                            <tfoot class="bg-[#00B0F0] text-white font-black text-xs">
                                <tr>
                                    <td class="py-3 px-3 text-center border-r border-sky-400">GRAND</td>
                                    <td class="py-3 px-4 border-r border-sky-400 uppercase tracking-wider">
                                        All Factory Spare Parts ({{ totalItemsCount }} items)
                                    </td>
                                    <td v-if="showValuation" class="py-3 px-3 text-right border-r border-sky-400 font-mono">—</td>
                                    <td class="py-3 px-3 text-right font-mono border-r border-sky-400">
                                        {{ currentStatement?.total_prvs_stock ?? 0 }} Pis
                                    </td>
                                    <td v-if="showValuation" class="py-3 px-2 text-right font-mono border-r border-sky-400">
                                        {{ moneyZero(currentStatement?.total_prvs_stock_price ?? 0) }}
                                    </td>
                                    <td class="py-3 px-3 text-right font-mono border-r border-sky-400">
                                        +{{ currentStatement?.total_store_in ?? 0 }} Pis
                                    </td>
                                    <td v-if="showValuation" class="py-3 px-2 text-right font-mono border-r border-sky-400">
                                        +{{ moneyZero(currentStatement?.total_store_in_price ?? 0) }}
                                    </td>
                                    <td class="py-3 px-3 text-right font-mono border-r border-sky-400">
                                        {{ currentStatement?.total_stock ?? 0 }} Pis
                                    </td>
                                    <td v-if="showValuation" class="py-3 px-2 text-right font-mono border-r border-sky-400">
                                        {{ moneyZero(currentStatement?.total_stock_price ?? 0) }}
                                    </td>
                                    <td class="py-3 px-3 text-right font-mono border-r border-sky-400">
                                        -{{ currentStatement?.total_used ?? 0 }} Pis
                                    </td>
                                    <td v-if="showValuation" class="py-3 px-2 text-right font-mono border-r border-sky-400">
                                        -{{ moneyZero(currentStatement?.total_used_price ?? 0) }}
                                    </td>
                                    <td class="py-3 px-3 text-right font-mono text-white text-sm border-r border-sky-400">
                                        {{ currentStatement?.total_balance ?? 0 }} Pis
                                    </td>
                                    <td v-if="showValuation" class="py-3 px-2 text-right font-mono text-white text-sm border-r border-sky-400">
                                        {{ moneyZero(currentStatement?.total_balance_price ?? 0) }}
                                    </td>
                                    <td class="py-3 px-2 text-center text-xs text-sky-100">Grand Total</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Officer Signature Footer Matching User's PDF -->
                    <div class="p-6 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div class="text-xs text-slate-500">
                            Alam Buttons Ltd. • Internal Maintenance &amp; Spare Parts Inventory Control
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-semibold uppercase text-slate-500">Presented By</span>
                            <p class="text-sm font-bold text-slate-900 mt-0.5">
                                {{ currentStatement?.presented_by ?? 'MD. Khalilur Rahaman' }}
                            </p>
                            <span class="text-xs text-slate-600">(Store In-Charge Officer)</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- TAB 2: DAILY PARTS ISSUANCE & USAGE                                 -->
            <!-- =================================================================== -->
            <div v-else-if="currentTab === 'daily'" class="space-y-5">
                <!-- Daily Date Switcher Bar -->
                <div class="rounded-2xl border border-slate-200 bg-gradient-to-r from-indigo-50 via-sky-50 to-white p-4 shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="rounded-md bg-indigo-700 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                    Maintenance Issuance Log
                                </span>
                                <h3 class="text-base font-bold text-slate-800">
                                    Daily Spare Parts Usage &amp; Machine Servicing
                                </h3>
                            </div>
                            <p class="text-xs text-slate-600">
                                Tracking date: <strong class="text-indigo-900 font-mono text-sm">{{ formattedDate }}</strong>
                            </p>
                        </div>

                        <!-- Date Switcher Buttons -->
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                title="Previous Day"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                                @click="shiftDate(-1)"
                            >
                                <ChevronLeft class="h-5 w-5" />
                            </button>

                            <button
                                type="button"
                                class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50"
                                @click="setDateQuick(0)"
                            >
                                Today
                            </button>

                            <button
                                type="button"
                                class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50"
                                @click="setDateQuick(-1)"
                            >
                                Yesterday
                            </button>

                            <!-- Native Date Picker -->
                            <div class="relative inline-flex items-center rounded-xl border border-slate-300 bg-white px-2 py-1 shadow-sm">
                                <Calendar class="h-4 w-4 text-slate-400 mr-1.5" />
                                <input
                                    :value="currentDate"
                                    type="date"
                                    class="border-0 bg-transparent p-0 text-xs font-bold text-slate-800 focus:ring-0 cursor-pointer"
                                    @change="changeDate(($event.target as HTMLInputElement).value)"
                                />
                            </div>

                            <button
                                type="button"
                                title="Next Day"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                                @click="shiftDate(1)"
                            >
                                <ChevronRight class="h-5 w-5" />
                            </button>

                            <!-- Print Daily Report -->
                            <a
                                :href="route('monthly-parts-statements.daily-print', { date: currentDate })"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition-colors"
                            >
                                <Printer class="h-4 w-4 text-indigo-600" />
                                <span>Print Daily Sheet</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- 4 Daily KPI Cards -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-4 shadow-sm">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-800">Parts Issued Today</span>
                        <p class="mt-1 text-2xl font-mono font-black text-rose-700">
                            {{ dailyData.total_used_qty }} <span class="text-xs font-normal">Pis</span>
                        </p>
                        <span class="text-[10px] text-rose-600">{{ dailyData.distinct_parts_used }} different items</span>
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 shadow-sm">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-800">Issuance Cost (৳)</span>
                        <p class="mt-1 text-2xl font-mono font-black text-amber-700">
                            {{ moneyZero(dailyData.total_used_cost) }}
                        </p>
                        <span class="text-[10px] text-amber-600">Material consumption valuation</span>
                    </div>

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-sm">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-800">Stock In Received</span>
                        <p class="mt-1 text-2xl font-mono font-black text-emerald-700">
                            +{{ dailyData.total_in_qty }} <span class="text-xs font-normal">Pis</span>
                        </p>
                        <span class="text-[10px] text-emerald-600">{{ moneyZero(dailyData.total_in_cost) }} received</span>
                    </div>

                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 shadow-sm">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-800">Machines Serviced</span>
                        <p class="mt-1 text-2xl font-mono font-black text-indigo-700">
                            {{ dailyData.machines_serviced_count }}
                        </p>
                        <span class="text-[10px] text-indigo-600">Production units maintained</span>
                    </div>
                </div>

                <!-- Daily Detailed Issuance Logs Table -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                            Itemized Daily Parts Transactions ({{ dailyData.logs.length }} records)
                        </h4>
                    </div>

                    <div v-if="dailyData.logs.length === 0" class="p-8 text-center text-xs text-slate-400">
                        No transactions recorded for {{ formattedDate }}. Click "+In" or "-Out" on any part row to record.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                    <th class="py-2.5 px-3">Time</th>
                                    <th class="py-2.5 px-3">Type</th>
                                    <th class="py-2.5 px-4">Spare Part</th>
                                    <th class="py-2.5 px-3">Section</th>
                                    <th class="py-2.5 px-3 text-right">Quantity</th>
                                    <th class="py-2.5 px-3 text-right">Rate</th>
                                    <th class="py-2.5 px-3 text-right">Total Cost</th>
                                    <th class="py-2.5 px-4">Machine / Station</th>
                                    <th class="py-2.5 px-3">Issued To</th>
                                    <th class="py-2.5 px-3">Recorded By</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="log in dailyData.logs" :key="log.id" class="hover:bg-slate-50/80">
                                    <td class="py-2 px-3 text-slate-500 font-mono text-[11px]">
                                        {{ new Date(log.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}
                                    </td>
                                    <td class="py-2 px-3">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold"
                                            :class="log.transaction_type === 'issue' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800'"
                                        >
                                            {{ log.transaction_type === 'issue' ? 'ISSUE' : 'RECEIPT' }}
                                        </span>
                                    </td>
                                    <td class="py-2 px-4 font-semibold text-slate-800">
                                        {{ log.spare_part?.name ?? '—' }}
                                    </td>
                                    <td class="py-2 px-3 text-slate-500 text-[11px]">
                                        {{ log.spare_part?.section?.replace(' Items', '') ?? '—' }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono font-bold" :class="log.transaction_type === 'issue' ? 'text-rose-700' : 'text-emerald-700'">
                                        {{ log.transaction_type === 'issue' ? '-' + log.quantity_out : '+' + log.quantity_in }} {{ log.spare_part?.uom ?? 'Pis' }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono text-slate-600">
                                        {{ Number(log.unit_cost) > 0 ? '৳ ' + Number(log.unit_cost).toFixed(2) : '—' }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono font-bold text-slate-800">
                                        {{ money((Number(log.quantity_out) || Number(log.quantity_in)) * Number(log.unit_cost)) }}
                                    </td>
                                    <td class="py-2 px-4 text-slate-700">
                                        {{ log.machine?.name ?? log.purpose ?? 'Floor Maintenance' }}
                                    </td>
                                    <td class="py-2 px-3 text-slate-600">
                                        {{ log.issued_to ?? '—' }}
                                    </td>
                                    <td class="py-2 px-3 text-slate-500 text-[11px]">
                                        {{ log.createdBy?.name ?? 'System' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 1: RECEIVE STOCK IN (+In)                                     -->
            <!-- =================================================================== -->
            <div v-if="showStockInModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <PackagePlus class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    {{ selectedItemForAction ? 'Stock In: ' + selectedItemForAction.item_name : 'Receive Spare Parts (Stock In)' }}
                                </h3>
                                <p class="text-[11px] text-slate-500">Record physical stock arrival to inventory</p>
                            </div>
                        </div>
                        <button type="button" @click="showStockInModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitStockIn" class="space-y-3">
                        <!-- Part selection (Only if opened from top button, otherwise fixed display) -->
                        <div v-if="!selectedItemForAction">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Select Spare Part *</label>
                            <select
                                v-model="stockInForm.spare_part_id"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                                @change="onStockInPartChange"
                            >
                                <option value="">-- Choose Part / Item --</option>
                                <option v-for="p in spareParts" :key="p.id" :value="p.id">
                                    {{ p.name }} ({{ p.section.replace(' Items', '') }}) — Stock: {{ p.current_stock }} {{ p.uom }}
                                </option>
                            </select>
                        </div>
                        <div v-else class="rounded-xl bg-emerald-50/60 p-3 border border-emerald-200 text-xs flex items-center justify-between">
                            <div>
                                <span class="font-bold text-emerald-950 text-sm">{{ selectedItemForAction.item_name }}</span>
                                <span class="block text-emerald-700 text-[11px]">{{ selectedItemForAction.section }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] uppercase font-bold text-emerald-800">Current Stock</span>
                                <span class="block font-mono font-bold text-emerald-900 text-sm">{{ selectedItemForAction.new_balance }} Pis</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Quantity Received (Pis) *</label>
                                <input
                                    v-model="stockInForm.quantity"
                                    type="number"
                                    step="1"
                                    min="1"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-sm font-mono font-bold focus:border-emerald-500"
                                    placeholder="e.g. 10"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Unit Cost / Price (৳)</label>
                                <input
                                    v-model="stockInForm.unit_cost"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-sm font-mono font-bold focus:border-emerald-500"
                                    placeholder="e.g. 250.00"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier / Vendor</label>
                            <input
                                v-model="stockInForm.supplier"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="e.g. Dhaka Hardware &amp; Bearing Mart"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Remarks / Reference</label>
                            <input
                                v-model="stockInForm.notes"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500"
                                placeholder="Challan / Bill No."
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showStockInModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="stockInForm.processing"
                                class="rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm disabled:opacity-50"
                            >
                                Confirm Stock In
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 2: ISSUE PART (-Out)                                          -->
            <!-- =================================================================== -->
            <div v-if="showIssueModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-800">
                                <PackageMinus class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    {{ selectedItemForAction ? 'Issue Part: ' + selectedItemForAction.item_name : 'Issue Spare Part to Machine' }}
                                </h3>
                                <p class="text-[11px] text-slate-500">Record part consumption for maintenance</p>
                            </div>
                        </div>
                        <button type="button" @click="showIssueModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitIssue" class="space-y-3">
                        <!-- Part selection (Only if opened from top button, otherwise fixed display) -->
                        <div v-if="!selectedItemForAction">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Select Spare Part *</label>
                            <select
                                v-model="issueForm.spare_part_id"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">-- Choose Part / Item --</option>
                                <option v-for="p in spareParts" :key="p.id" :value="p.id">
                                    {{ p.name }} ({{ p.section.replace(' Items', '') }}) — Available: {{ p.current_stock }} {{ p.uom }}
                                </option>
                            </select>
                        </div>
                        <div v-else class="rounded-xl bg-amber-50/60 p-3 border border-amber-200 text-xs flex items-center justify-between">
                            <div>
                                <span class="font-bold text-amber-950 text-sm">{{ selectedItemForAction.item_name }}</span>
                                <span class="block text-amber-700 text-[11px]">{{ selectedItemForAction.section }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] uppercase font-bold text-amber-800">Available Stock</span>
                                <span class="block font-mono font-bold text-amber-900 text-sm">{{ selectedItemForAction.new_balance }} Pis</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Quantity to Issue (Pis) *</label>
                                <input
                                    v-model="issueForm.quantity"
                                    type="number"
                                    step="1"
                                    min="1"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-sm font-mono font-bold focus:border-amber-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Machine</label>
                                <select
                                    v-model="issueForm.machine_id"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-amber-500"
                                >
                                    <option value="">General Maintenance / Floor</option>
                                    <option v-for="m in machines" :key="m.id" :value="m.id">
                                        {{ m.name }} ({{ m.code }})
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Issued To (Mechanic / Operator)</label>
                            <input
                                v-model="issueForm.issued_to"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-amber-500"
                                placeholder="e.g. Technician Karim"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Purpose / Maintenance Details</label>
                            <input
                                v-model="issueForm.purpose"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-amber-500"
                                placeholder="e.g. Needle replacement on Button Polishing Line"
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
                                class="rounded-xl bg-amber-600 px-5 py-2 text-xs font-bold text-white hover:bg-amber-700 shadow-sm disabled:opacity-50"
                            >
                                Confirm Issue (-Out)
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 3: ROW-LEVEL FULL EDIT (Price, Prvs, In, Used, Remarks)       -->
            <!-- =================================================================== -->
            <div v-if="showItemEditModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                                <Sliders class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Edit Part: {{ editingItem?.item_name }}
                                </h3>
                                <p class="text-[11px] text-slate-500">Update rates, quantities, and audit remarks</p>
                            </div>
                        </div>
                        <button type="button" @click="showItemEditModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form v-if="editingItem?.id" @submit.prevent="submitItemEdit" class="space-y-3">
                        <!-- Part Info Banner -->
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200 text-xs flex justify-between items-center">
                            <div>
                                <span class="font-bold text-slate-900">{{ editingItem?.item_name }}</span>
                                <span class="block text-slate-500 text-[11px]">{{ editingItem?.section }}</span>
                            </div>
                            <span class="rounded bg-slate-200 px-2 py-0.5 font-mono font-bold text-slate-700 text-xs">
                                SL #{{ editingItem?.sl_no }}
                            </span>
                        </div>

                        <!-- Unit Price Field -->
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3">
                            <label class="block text-xs font-bold text-emerald-900 mb-1">
                                Unit Price / Rate (BDT ৳)
                            </label>
                            <input
                                v-model="itemEditForm.unit_price"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-full rounded-lg border-emerald-300 bg-white text-base font-mono font-bold text-emerald-900 focus:border-emerald-500 focus:ring-emerald-500"
                                placeholder="0.00"
                            />
                            <span class="text-[10px] text-emerald-700 mt-0.5 block">
                                Updates valuation for Previous Stock, Store In, Used, and Closing Balance.
                            </span>
                        </div>

                        <!-- Quantities Grid -->
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Prvs Stock</label>
                                <input
                                    v-model="itemEditForm.prvs_stock"
                                    type="number"
                                    step="1"
                                    min="0"
                                    class="w-full rounded-lg border-slate-300 text-xs font-mono font-bold focus:border-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-emerald-800 mb-1">Store In</label>
                                <input
                                    v-model="itemEditForm.store_in"
                                    type="number"
                                    step="1"
                                    min="0"
                                    class="w-full rounded-lg border-emerald-300 text-xs font-mono font-bold text-emerald-800 focus:border-emerald-500"
                                />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-rose-800 mb-1">Used (Issued)</label>
                                <input
                                    v-model="itemEditForm.used"
                                    type="number"
                                    step="1"
                                    min="0"
                                    class="w-full rounded-lg border-rose-300 text-xs font-mono font-bold text-rose-800 focus:border-rose-500"
                                />
                            </div>
                        </div>

                        <!-- Live Calculated Totals Preview -->
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs grid grid-cols-2 gap-2">
                            <div>
                                <span class="text-slate-500 text-[11px]">Computed Total Stock:</span>
                                <span class="block font-mono font-bold text-slate-800 text-sm">
                                    {{ computedEditTotalStock }} {{ editingItem?.uom || 'Pis' }}
                                </span>
                            </div>
                            <div>
                                <span class="text-slate-500 text-[11px]">Computed New Balance:</span>
                                <span class="block font-mono font-bold text-teal-900 text-sm">
                                    {{ computedEditBalance }} {{ editingItem?.uom || 'Pis' }}
                                </span>
                            </div>
                            <div class="col-span-2 pt-1 border-t border-slate-200 flex justify-between">
                                <span class="text-slate-600 font-semibold">Closing Stock Valuation:</span>
                                <span class="font-mono font-bold text-emerald-800">
                                    ৳ {{ (computedEditBalance * Number(itemEditForm.unit_price || 0)).toLocaleString() }}
                                </span>
                            </div>
                        </div>

                        <!-- Remarks Field -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Remarks / Note</label>
                            <input
                                v-model="itemEditForm.remarks"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                placeholder="e.g. China imported, Grade A, etc."
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showItemEditModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="itemEditForm.processing"
                                class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white hover:bg-indigo-700 shadow-sm disabled:opacity-50"
                            >
                                Save Changes
                            </button>
                        </div>
                    </form>

                    <!-- Dynamic Month Master Part Edit Form -->
                    <form v-else @submit.prevent="submitItemEdit" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Part / Item Name *</label>
                            <input
                                v-model="partEditForm.name"
                                type="text"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs font-semibold focus:border-indigo-500"
                            />
                            <p v-if="partEditForm.errors.name" class="mt-1 text-[11px] text-rose-600">{{ partEditForm.errors.name }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Section / Category *</label>
                                <select
                                    v-model="partEditForm.section"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                >
                                    <option v-for="sec in sections" :key="sec" :value="sec">{{ sec }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Unit (UOM) *</label>
                                <input
                                    v-model="partEditForm.uom"
                                    type="text"
                                    required
                                    list="spare-uom-options"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-emerald-800 mb-1">Unit Price (৳) *</label>
                                <input
                                    v-model="partEditForm.unit_price"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    class="w-full rounded-xl border-emerald-300 text-sm font-mono font-bold text-emerald-900 focus:border-emerald-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Reorder Alert Level</label>
                                <input
                                    v-model="partEditForm.reorder_level"
                                    type="number"
                                    step="1"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-sm font-mono focus:border-indigo-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Shelf / Rack Location</label>
                            <input
                                v-model="partEditForm.shelf_location"
                                type="text"
                                class="w-full rounded-xl border-slate-300 text-xs focus:border-indigo-500"
                                placeholder="e.g. Rack B-04"
                            />
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showItemEditModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="partEditForm.processing"
                                class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white hover:bg-indigo-700 shadow-sm disabled:opacity-50"
                            >
                                Save Part Info
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- MODAL 4: ADD NEW MASTER SPARE PART                                  -->
            <!-- =================================================================== -->
            <div v-if="showAddPartModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-900 text-white">
                                <Plus class="h-4 w-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Add New Spare Part / Store Item
                                </h3>
                                <p class="text-[11px] text-slate-500">Register a new item to track Store In, Machine Issue, and stock balance</p>
                            </div>
                        </div>
                        <button type="button" @click="showAddPartModal = false" class="text-slate-400 hover:text-slate-600">
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <form @submit.prevent="submitAddPart" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Part / Item Name *</label>
                            <input
                                v-model="addPartForm.name"
                                type="text"
                                required
                                class="w-full rounded-xl border-slate-300 text-xs font-semibold focus:border-slate-900 focus:ring-slate-900"
                                placeholder="e.g. Tool Bit 10 mm, Needle-1.8, Bearing 6204"
                            />
                            <p v-if="addPartForm.errors.name" class="mt-1 text-[11px] text-rose-600">{{ addPartForm.errors.name }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Section / Category *</label>
                                <select
                                    v-model="addPartForm.section"
                                    required
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-slate-900"
                                >
                                    <option v-for="sec in sections" :key="sec" :value="sec">{{ sec }}</option>
                                </select>
                                <p v-if="addPartForm.errors.section" class="mt-1 text-[11px] text-rose-600">{{ addPartForm.errors.section }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Item Code (Optional)</label>
                                <input
                                    v-model="addPartForm.code"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono uppercase focus:border-slate-900"
                                    placeholder="Auto-generated if blank"
                                />
                                <p v-if="addPartForm.errors.code" class="mt-1 text-[11px] text-rose-600">{{ addPartForm.errors.code }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Opening Stock</label>
                                <input
                                    v-model="addPartForm.opening_stock"
                                    type="number"
                                    step="1"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-sm font-mono font-bold focus:border-emerald-500"
                                />
                                <p v-if="addPartForm.errors.opening_stock" class="mt-1 text-[11px] text-rose-600">{{ addPartForm.errors.opening_stock }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Unit (UOM) *</label>
                                <input
                                    v-model="addPartForm.uom"
                                    type="text"
                                    required
                                    list="spare-uom-options"
                                    class="w-full rounded-xl border-slate-300 text-xs font-semibold focus:border-slate-900"
                                    placeholder="Pis"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Unit Price (৳)</label>
                                <input
                                    v-model="addPartForm.unit_price"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-sm font-mono font-bold focus:border-emerald-500"
                                    placeholder="0.00"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Reorder Alert Level</label>
                                <input
                                    v-model="addPartForm.reorder_level"
                                    type="number"
                                    step="1"
                                    min="0"
                                    class="w-full rounded-xl border-slate-300 text-xs font-mono focus:border-slate-900"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Shelf / Rack Location</label>
                                <input
                                    v-model="addPartForm.shelf_location"
                                    type="text"
                                    class="w-full rounded-xl border-slate-300 text-xs focus:border-slate-900"
                                    placeholder="e.g. Store Rack A-2"
                                />
                            </div>
                        </div>

                        <datalist id="spare-uom-options">
                            <option value="Pis" />
                            <option value="Box" />
                            <option value="Set" />
                            <option value="Pkt" />
                            <option value="Roll" />
                            <option value="Book" />
                            <option value="Kg" />
                            <option value="Ltr" />
                            <option value="Mtr" />
                        </datalist>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showAddPartModal = false"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="addPartForm.processing"
                                class="rounded-xl bg-slate-900 px-5 py-2 text-xs font-bold text-white hover:bg-slate-800 shadow-sm disabled:opacity-50"
                            >
                                Save Spare Part
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
