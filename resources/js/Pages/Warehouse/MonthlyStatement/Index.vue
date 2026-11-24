<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    Boxes,
    Calendar,
    ChevronLeft,
    ChevronRight,
    Clock,
    DollarSign,
    FileSpreadsheet,
    FileText,
    Filter,
    FlaskConical,
    Layers,
    PackageMinus,
    PackagePlus,
    Printer,
    Save,
    Search,
    Sparkles,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

interface StatementSummary {
    id: number;
    month_year: string;
    title: string;
    total_stock_price: string | number;
    total_used_price: string | number;
    total_balance_price: string | number;
}

interface StatementItem {
    id: number;
    sl_no: number;
    section: string;
    item_name: string;
    uom: string;
    unit_price: number | string;
    prvs_stock: number | string;
    prvs_stock_price: number | string;
    new_unit_price: number | string;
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
    total_prvs_stock_price: number | string;
    total_store_in_price: number | string;
    total_stock_price: number | string;
    total_used_price: number | string;
    total_balance_price: number | string;
    notes: string | null;
    items: StatementItem[];
    createdBy?: { name: string };
}

interface DailyLog {
    id: number;
    transaction_type: string;
    reference_type: string | null;
    reference_id: number | null;
    quantity_in: string | number;
    quantity_out: string | number;
    balance_after: string | number;
    unit_cost: string | number;
    notes: string | null;
    created_at: string;
    material?: { id: number; code: string; name: string; uom: string; category?: { name: string } };
    warehouse?: { code: string; name: string };
    createdBy?: { id: number; name: string };
}

interface DailyData {
    date: string;
    formatted_date: string;
    total_used_qty: number;
    total_used_cost: number;
    total_in_qty: number;
    total_in_cost: number;
    recipe_batches_count: number;
    total_logs_count: number;
    distinct_items_used: number;
    used_breakdown: Record<string, number>;
    logs: DailyLog[];
    batches: any[];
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
    isSavedSnapshot: boolean;
    dailyData: DailyData;
}>();

const currentTab = ref(props.tab || 'monthly');
const currentMonth = ref(props.selectedMonth);
const currentDate = ref(props.selectedDate);
const searchQuery = ref('');

// Keep local state in sync when Inertia returns new props
watch(
    () => props.selectedMonth,
    (val) => {
        currentMonth.value = val;
    }
);
watch(
    () => props.selectedDate,
    (val) => {
        currentDate.value = val;
    }
);
watch(
    () => props.tab,
    (val) => {
        currentTab.value = val;
    }
);

const switchTab = (tab: string) => {
    currentTab.value = tab;
    router.get(
        route('monthly-statements.index'),
        {
            tab,
            month: currentMonth.value,
            date: currentDate.value,
        },
        { preserveState: true, replace: true }
    );
};

const changeMonth = (targetMonth?: string) => {
    const monthVal = targetMonth || currentMonth.value;
    if (!monthVal) return;
    currentMonth.value = monthVal;
    router.get(
        route('monthly-statements.index'),
        {
            tab: 'monthly',
            month: monthVal,
            date: currentDate.value,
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
        route('monthly-statements.index'),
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

const saveSnapshotForm = useForm({
    month: props.selectedMonth,
});

const saveSnapshot = () => {
    saveSnapshotForm.month = currentMonth.value;
    saveSnapshotForm.post(route('monthly-statements.save-snapshot'), {
        preserveScroll: true,
    });
};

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
    return num === 0 ? '—' : Number(num.toFixed(3)).toLocaleString('en-US');
};

const priceUnit = (val: number | string) => {
    const num = Number(val || 0);
    return num === 0 ? '—' : Number(num).toLocaleString('en-US');
};

// Filtered grouped items for monthly table
const filteredGroupedItems = computed(() => {
    if (!props.groupedItems) return {};
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.groupedItems;

    const result: Record<string, StatementItem[]> = {};
    for (const [section, items] of Object.entries(props.groupedItems)) {
        const matched = items.filter(
            (i) =>
                i.item_name.toLowerCase().includes(q) ||
                (i.remarks && i.remarks.toLowerCase().includes(q)) ||
                String(i.sl_no).includes(q)
        );
        if (matched.length > 0) {
            result[section] = matched;
        }
    }
    return result;
});
</script>

<template>
    <Head :title="`Store Chemical Statement &amp; Daily Uses - ${currentTab === 'monthly' ? selectedMonthLabel : formattedDate}`" />
    <ErpLayout title="Monthly Statement &amp; Daily Uses">
        <!-- Page Header -->
        <PageHeader
            title="ALAM BUTTONS LTD. — Store Chemical Statement &amp; Daily Uses"
            subtitle="Central factory store records: monthly chemical statements, daily consumption tracking, automated recipe deductions and closing stock valuation."
        >
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        v-if="currentTab === 'monthly'"
                        :href="route('monthly-statements.print', { month: currentMonth })"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-slate-800 transition-colors"
                    >
                        <Printer class="h-4 w-4" />
                        <span>Print Monthly Statement</span>
                    </a>

                    <a
                        v-else
                        :href="route('monthly-statements.daily-print', { date: currentDate })"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-slate-800 transition-colors"
                    >
                        <Printer class="h-4 w-4" />
                        <span>Print Daily Log</span>
                    </a>

                    <Link
                        :href="route('materials.index')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                    >
                        <PackagePlus class="h-4 w-4 text-emerald-600" />
                        <span>+ Record Stock In / Out</span>
                    </Link>
                </div>
            </template>
        </PageHeader>

        <!-- Main Tab Switcher -->
        <div class="mb-5 border-b border-slate-200">
            <nav class="flex gap-4">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 border-b-2 py-3 px-2 text-sm font-bold transition-colors"
                    :class="currentTab === 'monthly' ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                    @click="switchTab('monthly')"
                >
                    <Calendar class="h-4 w-4" />
                    <span>📅 Monthly Statement (Chemical &amp; Others)</span>
                </button>

                <button
                    type="button"
                    class="inline-flex items-center gap-2 border-b-2 py-3 px-2 text-sm font-bold transition-colors"
                    :class="currentTab === 'daily' ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                    @click="switchTab('daily')"
                >
                    <Clock class="h-4 w-4 text-rose-500" />
                    <span>⏱️ Daily Uses &amp; Today's Consumption</span>
                </button>
            </nav>
        </div>

        <!-- ========================================================================================= -->
        <!-- TAB 1: MONTHLY STATEMENT VIEW                                                             -->
        <!-- ========================================================================================= -->
        <div v-if="currentTab === 'monthly'" class="space-y-6">
            <!-- Unified Month Selector & Controls Bar -->
            <div class="rounded-2xl border border-amber-300 bg-gradient-to-r from-amber-50/95 via-orange-50/70 to-yellow-50/80 p-5 shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider shadow-xs"
                                :class="isSavedSnapshot ? 'bg-amber-200 text-amber-950 border border-amber-300' : 'bg-emerald-100 text-emerald-950 border border-emerald-300'"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="isSavedSnapshot ? 'bg-amber-700' : 'bg-emerald-600'" />
                                {{ isSavedSnapshot ? 'Audited Frozen Statement' : 'Live Real-Time Computed' }}
                            </span>
                        </div>
                        <h2 class="mt-1.5 text-xl font-black tracking-tight text-slate-900">
                            {{ currentStatement?.title ?? 'Monthly Statement Of Store (Chemical & Ohters)' }}
                        </h2>
                        <p class="text-sm font-semibold text-amber-900">
                            Active Statement Month: <span class="underline decoration-amber-500 font-bold text-slate-950">{{ selectedMonthLabel }}</span>
                        </p>
                    </div>

                    <!-- Clean, Matched Month Selection Controls -->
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

                        <!-- Standardized Month Dropdown (Strictly YYYY-MM values) -->
                        <div class="flex items-center gap-2 rounded-xl border border-amber-300 bg-white px-3 py-2 shadow-sm">
                            <Calendar class="h-4 w-4 text-amber-700" />
                            <label class="text-xs font-bold text-slate-700">Month:</label>
                            <select
                                :value="currentMonth"
                                class="bg-transparent text-xs font-black text-slate-900 focus:outline-none cursor-pointer pr-1"
                                @change="changeMonth(($event.target as HTMLSelectElement).value)"
                            >
                                <option
                                    v-for="opt in monthOptions"
                                    :key="opt.value"
                                    :value="opt.value"
                                    class="text-xs font-semibold py-1"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Synchronized Calendar Month Input -->
                        <div class="flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 py-2 shadow-sm" title="Pick any calendar month">
                            <span class="text-xs text-slate-500 font-medium">Picker:</span>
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

                        <!-- Freeze / Save Snapshot Button if live -->
                        <button
                            v-if="!isSavedSnapshot"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-amber-700 transition-colors"
                            :disabled="saveSnapshotForm.processing"
                            @click="saveSnapshot"
                        >
                            <Save class="h-4 w-4" />
                            <span>Freeze Statement</span>
                        </button>
                    </div>
                </div>

                <!-- Special Notes displayed exclusively on August 2026 -->
                <div v-if="selectedMonthLabel.includes('August')" class="mt-4 pt-3 border-t border-amber-200/80 flex flex-wrap items-center gap-2">
                    <div class="rounded-lg bg-white/90 px-3 py-1.5 text-xs text-slate-800 font-medium border border-amber-200">
                        <strong>Old Resine Use:</strong> 50 Drums = ৳ 25,31,500 &nbsp;|&nbsp; <strong>New Resine Use:</strong> 15 Drums = ৳ 7,91,985
                    </div>
                    <div class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs text-rose-800 font-bold border border-rose-200">
                        ⚠️ <strong>Loan Due:</strong> Styrene Monomer = 720 Kgs
                    </div>
                </div>
            </div>

            <!-- 5 Summary KPI Cards Matching the Sheet's Bottom Totals -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-sm">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Prvs Stock Price</span>
                    <p class="mt-1 text-base sm:text-lg font-mono font-bold text-slate-800">
                        {{ moneyZero(currentStatement?.total_prvs_stock_price ?? 0) }}
                    </p>
                    <span class="text-[10px] text-slate-400">Opening inventory value</span>
                </div>

                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 shadow-sm">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-800">Store In Price</span>
                    <p class="mt-1 text-base sm:text-lg font-mono font-bold text-emerald-700">
                        +{{ moneyZero(currentStatement?.total_store_in_price ?? 0) }}
                    </p>
                    <span class="text-[10px] text-emerald-600">Total new stock arrival</span>
                </div>

                <div class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-3.5 shadow-sm">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-800">Total Stock Price</span>
                    <p class="mt-1 text-base sm:text-lg font-mono font-bold text-indigo-700">
                        {{ moneyZero(currentStatement?.total_stock_price ?? 0) }}
                    </p>
                    <span class="text-[10px] text-indigo-600">Available pool value</span>
                </div>

                <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-3.5 shadow-sm">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-800">Used Price (Consumed)</span>
                    <p class="mt-1 text-base sm:text-lg font-mono font-bold text-rose-700">
                        -{{ moneyZero(currentStatement?.total_used_price ?? 0) }}
                    </p>
                    <span class="text-[10px] text-rose-600">Production &amp; floor use</span>
                </div>

                <div class="col-span-2 sm:col-span-1 rounded-xl border border-amber-300 bg-amber-50 p-3.5 shadow-sm ring-1 ring-amber-400/30">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-900">Closing Balance Price</span>
                    <p class="mt-1 text-base sm:text-lg font-mono font-black text-amber-950">
                        {{ moneyZero(currentStatement?.total_balance_price ?? 0) }}
                    </p>
                    <span class="text-[10px] font-medium text-amber-800">Remaining stock value</span>
                </div>
            </div>

            <!-- Filter & Search Toolbar -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <div class="relative flex-1 min-w-[240px] max-w-sm">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search chemical, pearl or pigment..."
                        class="w-full erp-input pl-9 text-xs"
                    />
                </div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span>Showing {{ currentStatement?.items?.length ?? 0 }} items across 3 categories</span>
                </div>
            </div>

            <!-- Main Statement Table (15 Columns) -->
            <div class="erp-panel overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100/90 text-slate-700 font-bold uppercase tracking-wider border-b-2 border-slate-300">
                            <tr class="divide-x divide-slate-200 text-center">
                                <th rowspan="2" class="px-2 py-2.5 w-10">SL</th>
                                <th rowspan="2" class="px-3 py-2.5 text-left min-w-[180px]">Name Of Items</th>
                                <th rowspan="2" class="px-2 py-2.5 w-16 text-right">Unit Price</th>
                                <th colspan="2" class="px-2 py-1.5 bg-slate-200/70 text-slate-800">Previous Stock</th>
                                <th rowspan="2" class="px-2 py-2.5 w-16 text-right bg-emerald-50 text-emerald-900">New Unit Price</th>
                                <th colspan="2" class="px-2 py-1.5 bg-emerald-100/70 text-emerald-900">Store In</th>
                                <th colspan="2" class="px-2 py-1.5 bg-indigo-100/60 text-indigo-900">Total Stock</th>
                                <th colspan="2" class="px-2 py-1.5 bg-rose-100/60 text-rose-900">Used / Consumed</th>
                                <th colspan="2" class="px-2 py-1.5 bg-amber-100/80 text-amber-950">New Balance (Closing)</th>
                                <th rowspan="2" class="px-3 py-2.5 text-left min-w-[200px]">Remarks / Notes</th>
                            </tr>
                            <tr class="divide-x divide-slate-200 text-center text-[10px]">
                                <!-- Previous Stock -->
                                <th class="px-2 py-1 text-right bg-slate-200/50">Stock</th>
                                <th class="px-2 py-1 text-right bg-slate-200/50">Price (৳)</th>
                                <!-- Store In -->
                                <th class="px-2 py-1 text-right bg-emerald-50">Qty</th>
                                <th class="px-2 py-1 text-right bg-emerald-50">Price (৳)</th>
                                <!-- Total Stock -->
                                <th class="px-2 py-1 text-right bg-indigo-50">Stock</th>
                                <th class="px-2 py-1 text-right bg-indigo-50">Price (৳)</th>
                                <!-- Used -->
                                <th class="px-2 py-1 text-right bg-rose-50">Used Qty</th>
                                <th class="px-2 py-1 text-right bg-rose-50">Used Price (৳)</th>
                                <!-- New Balance -->
                                <th class="px-2 py-1 text-right bg-amber-50 font-bold">Balance</th>
                                <th class="px-2 py-1 text-right bg-amber-50 font-bold">Balance Price (৳)</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 font-mono">
                            <template v-for="(items, section) in filteredGroupedItems" :key="section">
                                <!-- Section Header Row -->
                                <tr class="bg-gradient-to-r from-slate-200/90 via-slate-100 to-slate-200/70 font-sans">
                                    <td colspan="15" class="px-4 py-2 text-xs font-black uppercase tracking-wider text-slate-800">
                                        <div class="flex items-center gap-2">
                                            <FlaskConical v-if="section.includes('Chemical')" class="h-4 w-4 text-indigo-600" />
                                            <Sparkles v-else-if="section.includes('Pearl')" class="h-4 w-4 text-purple-600" />
                                            <Layers v-else class="h-4 w-4 text-amber-600" />
                                            <span>{{ section }}</span>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Item Rows -->
                                <tr
                                    v-for="item in items"
                                    :key="item.id"
                                    class="hover:bg-amber-50/30 transition-colors divide-x divide-slate-100"
                                    :class="{ 'bg-slate-50/50 text-slate-400': Number(item.total_stock) === 0 && Number(item.used) === 0 }"
                                >
                                    <td class="px-2 py-2 text-center text-slate-500 font-sans font-bold">
                                        {{ item.sl_no }}
                                    </td>
                                    <td class="px-3 py-2 text-left font-sans font-semibold text-slate-800">
                                        {{ item.item_name }}
                                    </td>
                                    <td class="px-2 py-2 text-right text-slate-600">
                                        {{ priceUnit(item.unit_price) }}
                                    </td>

                                    <!-- Previous Stock -->
                                    <td class="px-2 py-2 text-right text-slate-700">
                                        {{ qty(item.prvs_stock) }}
                                    </td>
                                    <td class="px-2 py-2 text-right text-slate-800 font-semibold">
                                        {{ money(item.prvs_stock_price) }}
                                    </td>

                                    <!-- New Unit Price -->
                                    <td class="px-2 py-2 text-right text-emerald-700">
                                        {{ priceUnit(item.new_unit_price) }}
                                    </td>

                                    <!-- Store In -->
                                    <td class="px-2 py-2 text-right" :class="Number(item.store_in) > 0 ? 'font-bold text-emerald-700 bg-emerald-50/30' : 'text-slate-400'">
                                        {{ qty(item.store_in) }}
                                    </td>
                                    <td class="px-2 py-2 text-right" :class="Number(item.store_in_price) > 0 ? 'font-semibold text-emerald-800 bg-emerald-50/30' : 'text-slate-400'">
                                        {{ money(item.store_in_price) }}
                                    </td>

                                    <!-- Total Stock -->
                                    <td class="px-2 py-2 text-right text-slate-800 font-semibold">
                                        {{ qty(item.total_stock) }}
                                    </td>
                                    <td class="px-2 py-2 text-right text-slate-900 font-bold">
                                        {{ money(item.total_stock_price) }}
                                    </td>

                                    <!-- Used -->
                                    <td class="px-2 py-2 text-right" :class="Number(item.used) > 0 ? 'font-bold text-rose-700 bg-rose-50/30' : 'text-slate-400'">
                                        {{ qty(item.used) }}
                                    </td>
                                    <td class="px-2 py-2 text-right" :class="Number(item.used_price) > 0 ? 'font-semibold text-rose-800 bg-rose-50/30' : 'text-slate-400'">
                                        {{ money(item.used_price) }}
                                    </td>

                                    <!-- New Balance (Closing) -->
                                    <td class="px-2 py-2 text-right bg-amber-50/40 font-bold" :class="Number(item.new_balance) > 0 ? 'text-amber-900' : 'text-slate-300'">
                                        {{ qty(item.new_balance) }}
                                    </td>
                                    <td class="px-2 py-2 text-right bg-amber-50/40 font-bold text-amber-950">
                                        {{ money(item.balance_price) }}
                                    </td>

                                    <!-- Remarks -->
                                    <td class="px-3 py-2 text-left font-sans text-[11px] text-slate-600">
                                        <span v-if="item.remarks" class="inline-block rounded bg-yellow-100 px-2 py-0.5 text-yellow-900 font-semibold">
                                            {{ item.remarks }}
                                        </span>
                                        <span v-else class="text-slate-300">—</span>
                                    </td>
                                </tr>
                            </template>

                            <!-- Grand Total Bottom Row -->
                            <tr class="bg-amber-300/80 font-bold text-slate-950 text-xs divide-x divide-amber-400 border-t-2 border-amber-500">
                                <td colspan="4" class="px-4 py-3 text-right font-sans uppercase tracking-wider font-black">
                                    Total=
                                </td>
                                <td class="px-2 py-3 text-right font-black">
                                    {{ moneyZero(currentStatement?.total_prvs_stock_price ?? 0) }}
                                </td>
                                <td class="px-2 py-3 text-right"></td>
                                <td class="px-2 py-3 text-right"></td>
                                <td class="px-2 py-3 text-right font-black text-emerald-950">
                                    {{ moneyZero(currentStatement?.total_store_in_price ?? 0) }}
                                </td>
                                <td class="px-2 py-3 text-right"></td>
                                <td class="px-2 py-3 text-right font-black text-indigo-950">
                                    {{ moneyZero(currentStatement?.total_stock_price ?? 0) }}
                                </td>
                                <td class="px-2 py-3 text-right"></td>
                                <td class="px-2 py-3 text-right font-black text-rose-950">
                                    {{ moneyZero(currentStatement?.total_used_price ?? 0) }}
                                </td>
                                <td class="px-2 py-3 text-right"></td>
                                <td class="px-2 py-3 text-right font-black text-amber-950">
                                    {{ moneyZero(currentStatement?.total_balance_price ?? 0) }}
                                </td>
                                <td class="px-3 py-3"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ========================================================================================= -->
        <!-- TAB 2: DAILY USES & CONSUMPTION (TODAY / DATE-WISE)                                       -->
        <!-- ========================================================================================= -->
        <div v-else class="space-y-6">
            <!-- Date Navigator & Quick Filters Bar -->
            <div class="rounded-2xl border border-rose-200 bg-gradient-to-r from-rose-50/80 via-white to-amber-50/70 p-5 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-rose-800">
                            <Clock class="h-3.5 w-3.5" />
                            Daily Chemical Consumption Log
                        </span>
                        <h2 class="mt-1 text-xl font-bold tracking-tight text-slate-900">
                            {{ formattedDate }}
                        </h2>
                        <p class="text-xs text-slate-600">
                            Live itemized record of all chemicals consumed in production recipe batches and manual issues for this day.
                        </p>
                    </div>

                    <!-- Clean Date Picker with Prev / Next Day Controls -->
                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Prev Day Button -->
                        <button
                            type="button"
                            title="Previous Day"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                            @click="shiftDate(-1)"
                        >
                            <ChevronLeft class="h-5 w-5" />
                        </button>

                        <div class="flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 shadow-sm">
                            <Calendar class="h-4 w-4 text-slate-500" />
                            <label class="text-xs font-semibold text-slate-600">Date:</label>
                            <input
                                :value="currentDate"
                                type="date"
                                class="border-0 bg-transparent p-0 text-xs font-bold text-slate-900 focus:ring-0 cursor-pointer"
                                @change="changeDate(($event.target as HTMLInputElement).value)"
                            />
                        </div>

                        <!-- Next Day Button -->
                        <button
                            type="button"
                            title="Next Day"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                            @click="shiftDate(1)"
                        >
                            <ChevronRight class="h-5 w-5" />
                        </button>

                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 shadow-sm hover:bg-slate-50 transition-colors"
                            @click="setDateQuick(0)"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm hover:bg-slate-50 transition-colors"
                            @click="setDateQuick(-1)"
                        >
                            Yesterday
                        </button>

                        <a
                            :href="route('monthly-statements.daily-print', { date: currentDate })"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-rose-700 transition-colors"
                        >
                            <Printer class="h-4 w-4" />
                            <span>Print Daily Log</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Daily Summary Metric Cards -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-rose-800">Chemical Used Today</span>
                        <div class="rounded-lg bg-rose-100 p-2 text-rose-700">
                            <PackageMinus class="h-5 w-5" />
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-2xl font-black font-mono tracking-tight text-rose-950">
                            {{ qty(dailyData.total_used_qty) }}
                        </span>
                        <span class="text-xs font-semibold text-rose-700">kg/drums</span>
                    </div>
                    <p class="mt-1 text-xs text-rose-600">Across {{ dailyData.distinct_items_used }} material items</p>
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-800">Consumption Cost Today</span>
                        <div class="rounded-lg bg-amber-100 p-2 text-amber-700">
                            <DollarSign class="h-5 w-5" />
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-2xl font-black font-mono tracking-tight text-amber-950">
                            {{ moneyZero(dailyData.total_used_cost) }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-amber-700 font-medium">Standard material valuation</p>
                </div>

                <div class="rounded-xl border border-purple-200 bg-purple-50/50 p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-purple-800">Recipe Batches Mixed</span>
                        <div class="rounded-lg bg-purple-100 p-2 text-purple-700">
                            <FlaskConical class="h-5 w-5" />
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-2xl font-black font-mono tracking-tight text-purple-950">
                            {{ dailyData.recipe_batches_count }}
                        </span>
                        <span class="text-xs font-semibold text-purple-700">casting batches</span>
                    </div>
                    <p class="mt-1 text-xs text-purple-600">Auto-deducted directly</p>
                </div>

                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">New Stock In Received</span>
                        <div class="rounded-lg bg-emerald-100 p-2 text-emerald-700">
                            <PackagePlus class="h-5 w-5" />
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-2xl font-black font-mono tracking-tight text-emerald-950">
                            {{ qty(dailyData.total_in_qty) }}
                        </span>
                        <span class="text-xs font-semibold text-emerald-700">kg</span>
                    </div>
                    <p class="mt-1 text-xs text-emerald-600">{{ moneyZero(dailyData.total_in_cost) }} received</p>
                </div>
            </div>

            <!-- Itemized Daily Consumption Table -->
            <div class="erp-panel">
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/60 p-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Itemized Chemical Usage Log — {{ formattedDate }}</h3>
                        <p class="text-xs text-slate-500">Every chemical batch mixed on the casting floor and manual withdrawal recorded for this day.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <Link
                            :href="route('materials.index')"
                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700"
                        >
                            <PackagePlus class="h-3.5 w-3.5" />
                            <span>+ Stock In</span>
                        </Link>
                        <Link
                            :href="route('materials.index')"
                            class="inline-flex items-center gap-1 rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-amber-700"
                        >
                            <PackageMinus class="h-3.5 w-3.5" />
                            <span>- Stock Out</span>
                        </Link>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-100/90 text-slate-700 font-bold uppercase tracking-wider">
                            <tr>
                                <th class="px-3 py-2.5 text-center w-16">Time</th>
                                <th class="px-4 py-2.5 text-left">Chemical / Material</th>
                                <th class="px-3 py-2.5 text-center">Movement Type</th>
                                <th class="px-3 py-2.5 text-right">Used / Issued</th>
                                <th class="px-3 py-2.5 text-right">Stock In</th>
                                <th class="px-3 py-2.5 text-right">Unit Rate</th>
                                <th class="px-3 py-2.5 text-right">Total Value</th>
                                <th class="px-3 py-2.5 text-right">Balance After</th>
                                <th class="px-4 py-2.5 text-left">Job / Reference / Notes</th>
                                <th class="px-3 py-2.5 text-left">Recorded By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-mono">
                            <tr
                                v-for="log in dailyData.logs"
                                :key="log.id"
                                class="hover:bg-slate-50 transition-colors"
                            >
                                <td class="px-3 py-3 text-center text-slate-600">
                                    {{ new Date(log.created_at).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) }}
                                </td>
                                <td class="px-4 py-3 text-left font-sans">
                                    <div class="font-bold text-slate-900">
                                        [{{ log.material?.code }}] {{ log.material?.name }}
                                    </div>
                                    <span class="text-[10px] text-slate-500 font-medium">
                                        {{ log.material?.category?.name ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-center font-sans">
                                    <span
                                        v-if="log.reference_type === 'chemical_batch'"
                                        class="inline-flex items-center gap-1 rounded-full bg-purple-100 px-2.5 py-0.5 text-[11px] font-bold text-purple-800"
                                    >
                                        <FlaskConical class="h-3 w-3" />
                                        Recipe Batch
                                    </span>
                                    <span
                                        v-else-if="Number(log.quantity_in) > 0"
                                        class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800"
                                    >
                                        <ArrowDownRight class="h-3 w-3" />
                                        Stock In
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800"
                                    >
                                        <ArrowUpRight class="h-3 w-3" />
                                        Manual Issue
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <span v-if="Number(log.quantity_out) > 0" class="font-bold text-rose-600">
                                        -{{ qty(log.quantity_out) }} {{ log.material?.uom }}
                                    </span>
                                    <span v-else class="text-slate-300">—</span>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <span v-if="Number(log.quantity_in) > 0" class="font-bold text-emerald-600">
                                        +{{ qty(log.quantity_in) }} {{ log.material?.uom }}
                                    </span>
                                    <span v-else class="text-slate-300">—</span>
                                </td>
                                <td class="px-3 py-3 text-right text-slate-600">
                                    {{ money(log.unit_cost) }}
                                </td>
                                <td class="px-3 py-3 text-right font-bold text-slate-900">
                                    {{ money(Number(log.quantity_out || log.quantity_in) * Number(log.unit_cost)) }}
                                </td>
                                <td class="px-3 py-3 text-right font-semibold text-slate-800">
                                    {{ qty(log.balance_after) }} {{ log.material?.uom }}
                                </td>
                                <td class="px-4 py-3 text-left font-sans text-xs text-slate-700 max-w-xs truncate" :title="log.notes || ''">
                                    {{ log.notes || '—' }}
                                </td>
                                <td class="px-3 py-3 text-left font-sans text-xs text-slate-500 whitespace-nowrap">
                                    {{ log.createdBy?.name ?? 'System' }}
                                </td>
                            </tr>

                            <tr v-if="!dailyData.logs.length">
                                <td colspan="10" class="px-4 py-12 text-center text-slate-400 font-sans">
                                    No chemical consumption or movements recorded on {{ formattedDate }}.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
