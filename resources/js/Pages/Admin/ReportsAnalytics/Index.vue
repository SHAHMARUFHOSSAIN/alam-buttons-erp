<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    BarChart3,
    Boxes,
    Calendar,
    CheckCircle2,
    Cpu,
    DollarSign,
    Factory,
    FileSpreadsheet,
    FlaskConical,
    Layers,
    PackageCheck,
    Printer,
    ShieldCheck,
    ShoppingCart,
    TrendingUp,
    Truck,
    Users,
    Warehouse,
    Wrench,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

interface TrendPoint {
    month_key: string;
    label: string;
    orders_amount: number;
    invoiced_amount: number;
    collected_amount: number;
    expenses_bdt: number;
    produced_pieces: number;
}

const props = defineProps<{
    filters: {
        preset: string;
        from: string;
        to: string;
        tab: string;
        range_label: string;
    };
    kpis: Record<string, number>;
    monthlyTrends: TrendPoint[];
    commercial: {
        order_statuses: Array<{ status: string; label: string; count: number; amount: number }>;
        top_buyers: Array<{
            customer_id: number;
            company_name: string;
            buyer_code: string;
            orders_count: number;
            total_gg: number;
            total_pieces: number;
            total_amount: number;
            open_due: number;
        }>;
        button_types: Array<{ type: string; lines_count: number; total_gg: number; total_pieces: number; revenue: number }>;
        top_styles: Array<{ style_code: string; button_type: string; total_gg: number; total_pieces: number; revenue: number }>;
        samples: {
            total: number;
            in_progress: number;
            approved: number;
            converted: number;
            rejected: number;
            approval_rate: number;
        };
    };
    production: {
        order_statuses: Array<{ status: string; label: string; count: number }>;
        floor_stages: Array<{
            stage: string;
            label: string;
            total_jobs: number;
            pending: number;
            in_progress: number;
            completed: number;
            good_pieces: number;
            defect_pieces: number;
            defect_rate: number;
        }>;
        qc: {
            total_inspections: number;
            passed_pieces: number;
            rejected_pieces: number;
            rework_pieces: number;
            pass_rate: number;
        };
        top_defects: Array<{ code: string; name: string; severity: string; pieces: number }>;
        scrap_by_type: Array<{ type: string; entries: number; pieces: number; kg: number }>;
        total_scrap_pieces: number;
        total_scrap_kg: number;
    };
    inventory: {
        materials_count: number;
        materials_low: number;
        materials_out: number;
        materials_value_bdt: number;
        low_materials_list: Array<{ code: string; name: string; uom: string; current_stock: number; reorder_level: number }>;
        parts_count: number;
        parts_low: number;
        parts_out: number;
        parts_value_bdt: number;
        parts_issued_cost_bdt: number;
        fg_total_produced: number;
        fg_order_allocated: number;
        fg_extra_free_stock: number;
        machines_total: number;
        machines_operational: number;
        machines_attention: number;
        machines_idle: number;
        machine_maint_cost_bdt: number;
        assets_total: number;
        assets_in_use: number;
        assets_in_store: number;
        assets_repair: number;
        assets_value_bdt: number;
    };
    financial: {
        invoiced_total: number;
        invoices_count: number;
        collected_total: number;
        payments_count: number;
        collection_rate: number;
        total_receivable: number;
        overdue_count: number;
        overdue_amount: number;
        payments_by_method: Array<{ method: string; count: number; amount: number }>;
        expenses_total_bdt: number;
        expenses_count: number;
        expenses_by_category: Array<{ category: string; count: number; amount: number; share_pct: number }>;
        supplier_billed_bdt: number;
        supplier_paid_bdt: number;
        supplier_payable_open_bdt: number;
    };
}>();

const activeTab = ref(props.filters.tab || 'overview');
const fromDate = ref(props.filters.from || '');
const toDate = ref(props.filters.to || '');

const presets = [
    { key: 'this_month', label: 'This Month' },
    { key: 'last_month', label: 'Last Month' },
    { key: 'last_90', label: 'Last 90 Days' },
    { key: 'this_year', label: 'This Year' },
    { key: 'all_time', label: 'All Time' },
];

const tabs = [
    { key: 'overview', label: 'Executive Overview', icon: BarChart3 },
    { key: 'commercial', label: 'Sales & Buyers', icon: ShoppingCart },
    { key: 'production', label: 'Production & QC', icon: Factory },
    { key: 'inventory', label: 'Inventory & Assets', icon: Warehouse },
    { key: 'financial', label: 'Financials & OpEx', icon: DollarSign },
];

const applyPreset = (preset: string) => {
    router.get(
        route('reports-analytics.index'),
        { preset, tab: activeTab.value },
        { preserveState: true, replace: true }
    );
};

const applyCustomRange = () => {
    if (!fromDate.value || !toDate.value) return;
    router.get(
        route('reports-analytics.index'),
        { preset: 'custom', from: fromDate.value, to: toDate.value, tab: activeTab.value },
        { preserveState: true, replace: true }
    );
};

const switchTab = (tabKey: string) => {
    activeTab.value = tabKey;
};

const printReport = () => window.print();

const moneyUsd = (val: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(val || 0);
const moneyBdt = (val: number) => '৳ ' + new Intl.NumberFormat('en-BD', { maximumFractionDigits: 0 }).format(Math.round(val || 0));
const num = (val: number) => new Intl.NumberFormat('en-US').format(val || 0);

const maxCommercialTrend = computed(() => {
    let maxVal = 1;
    for (const pt of props.monthlyTrends) {
        maxVal = Math.max(maxVal, pt.orders_amount, pt.invoiced_amount, pt.collected_amount);
    }
    return maxVal;
});

const maxProductionTrend = computed(() => {
    let maxVal = 1;
    for (const pt of props.monthlyTrends) {
        maxVal = Math.max(maxVal, pt.produced_pieces);
    }
    return maxVal;
});

const maxExpenseTrend = computed(() => {
    let maxVal = 1;
    for (const pt of props.monthlyTrends) {
        maxVal = Math.max(maxVal, pt.expenses_bdt);
    }
    return maxVal;
});

const barPct = (val: number, maxVal: number) => {
    if (val <= 0 || maxVal <= 0) return 0;
    return Math.max(4, Math.min(100, Math.round((val / maxVal) * 100)));
};
</script>

<template>
    <Head title="Executive Reports & Analytics — Admin & MD" />

    <ErpLayout title="Executive Reports &amp; Analytics">
        <div class="space-y-6">
            <!-- Header Banner -->
            <PageHeader
                title="Executive Reports &amp; Business Analytics"
                :subtitle="`Unified Admin & Managing Director Command Center · Period: ${filters.range_label}`"
            >
                <template #actions>
                    <Link
                        :href="route('accounts.reports.index')"
                        class="btn-secondary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 print:hidden"
                    >
                        <FileSpreadsheet class="h-4 w-4 text-slate-500" />
                        <span>Accounting Reports</span>
                    </Link>
                    <button
                        type="button"
                        class="btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white shadow-sm print:hidden"
                        @click="printReport"
                    >
                        <Printer class="h-4 w-4" />
                        <span>Print Executive Report</span>
                    </button>
                </template>
            </PageHeader>

            <!-- Period Filter Bar -->
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm print:hidden">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 inline-flex items-center gap-1 text-xs font-semibold text-slate-500">
                            <Calendar class="h-3.5 w-3.5" /> Period:
                        </span>
                        <button
                            v-for="p in presets"
                            :key="p.key"
                            type="button"
                            class="rounded-xl px-3 py-1.5 text-xs font-semibold transition-colors"
                            :class="
                                filters.preset === p.key
                                    ? 'bg-slate-900 text-white shadow-xs'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                            "
                            @click="applyPreset(p.key)"
                        >
                            {{ p.label }}
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            v-model="fromDate"
                            type="date"
                            class="h-8.5 rounded-xl border border-slate-200 px-2.5 text-xs font-medium text-slate-700 focus:border-brand-500 focus:ring-brand-500"
                        />
                        <span class="text-xs text-slate-400">to</span>
                        <input
                            v-model="toDate"
                            type="date"
                            class="h-8.5 rounded-xl border border-slate-200 px-2.5 text-xs font-medium text-slate-700 focus:border-brand-500 focus:ring-brand-500"
                        />
                        <button
                            type="button"
                            class="btn-secondary h-8.5 px-3 text-xs font-semibold text-slate-700"
                            @click="applyCustomRange"
                        >
                            Apply Dates
                        </button>
                    </div>
                </div>
            </div>

            <!-- Section Tabs -->
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3 print:hidden">
                <button
                    v-for="t in tabs"
                    :key="t.key"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold transition-all"
                    :class="
                        activeTab === t.key
                            ? 'bg-brand-600 text-white shadow-sm'
                            : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 hover:text-slate-900'
                    "
                    @click="switchTab(t.key)"
                >
                    <component :is="t.icon" class="h-3.5 w-3.5" />
                    <span>{{ t.label }}</span>
                </button>
            </div>

            <!-- Top 6 Executive KPIs (Always Visible) -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                <StatCard
                    label="Sales Orders"
                    :value="moneyUsd(kpis.order_value)"
                    :hint="`${num(kpis.orders_count)} orders · ${num(kpis.ordered_pieces)} pcs`"
                />
                <StatCard
                    label="Invoiced / Collected"
                    :value="moneyUsd(kpis.invoiced_total)"
                    tone="success"
                    :hint="`Collected: ${moneyUsd(kpis.collected_total)}`"
                />
                <StatCard
                    label="Open Receivables"
                    :value="moneyUsd(kpis.total_receivable)"
                    :tone="kpis.total_receivable > 0 ? 'warning' : 'success'"
                    :hint="`${financial.overdue_count} overdue invoices`"
                />
                <StatCard
                    label="Production &amp; QC"
                    :value="`${num(kpis.produced_pieces)} pcs`"
                    :hint="`QC Pass Rate: ${kpis.qc_pass_rate}%`"
                />
                <StatCard
                    label="Store Inventory (৳)"
                    :value="moneyBdt(kpis.total_store_inventory_bdt)"
                    :hint="`Extra FG: ${num(kpis.extra_free_stock_pieces)} pcs`"
                />
                <StatCard
                    label="Factory OpEx (৳)"
                    :value="moneyBdt(kpis.expenses_total_bdt)"
                    :tone="kpis.supplier_payable_open_bdt > 0 ? 'warning' : 'default'"
                    :hint="`Open AP: ${moneyBdt(kpis.supplier_payable_open_bdt)}`"
                />
            </div>

            <!-- ===================================================================== -->
            <!-- TAB 1: EXECUTIVE OVERVIEW                                             -->
            <!-- ===================================================================== -->
            <div v-if="activeTab === 'overview'" class="space-y-6">
                <!-- 6-Month Commercial & Production Trend Visuals -->
                <div class="grid gap-5 lg:grid-cols-3">
                    <!-- Commercial Trend (Orders vs Invoiced vs Collected) -->
                    <section class="erp-card p-5 lg:col-span-2">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">6-Month Commercial Revenue Trend (USD)</h2>
                                <p class="text-xs text-slate-500">Monthly comparison of buyer orders booked, invoices posted, and cash collected</p>
                            </div>
                            <div class="flex items-center gap-3 text-[11px] font-semibold">
                                <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-sm bg-indigo-500"></span> Orders</span>
                                <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span> Invoiced</span>
                                <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-sm bg-amber-500"></span> Collected</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-6 gap-3 pt-2">
                            <div v-for="pt in monthlyTrends" :key="pt.month_key" class="flex flex-col items-center">
                                <div class="flex h-44 w-full items-end justify-center gap-1.5 rounded-lg bg-slate-50/70 px-1.5 pb-2 pt-4 border border-slate-100">
                                    <div
                                        class="w-3 rounded-t bg-indigo-500 transition-all"
                                        :style="{ height: `${barPct(pt.orders_amount, maxCommercialTrend)}%` }"
                                        :title="`Orders: ${moneyUsd(pt.orders_amount)}`"
                                    ></div>
                                    <div
                                        class="w-3 rounded-t bg-emerald-500 transition-all"
                                        :style="{ height: `${barPct(pt.invoiced_amount, maxCommercialTrend)}%` }"
                                        :title="`Invoiced: ${moneyUsd(pt.invoiced_amount)}`"
                                    ></div>
                                    <div
                                        class="w-3 rounded-t bg-amber-500 transition-all"
                                        :style="{ height: `${barPct(pt.collected_amount, maxCommercialTrend)}%` }"
                                        :title="`Collected: ${moneyUsd(pt.collected_amount)}`"
                                    ></div>
                                </div>
                                <span class="mt-2 text-[11px] font-bold text-slate-700">{{ pt.label }}</span>
                                <span class="text-[10px] font-mono text-slate-500">{{ moneyUsd(pt.orders_amount) }}</span>
                            </div>
                        </div>
                    </section>

                    <!-- Production Output & OpEx 6-Month Pulse -->
                    <section class="erp-card p-5 space-y-4">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">6-Month Output &amp; OpEx Pulse</h2>
                            <p class="text-xs text-slate-500">Packed button output vs factory expenses</p>
                        </div>

                        <div class="space-y-2.5">
                            <div v-for="pt in monthlyTrends" :key="pt.month_key" class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-700">{{ pt.label }}</span>
                                    <span class="font-mono text-[11px] text-slate-600">
                                        {{ num(pt.produced_pieces) }} pcs · <span class="text-rose-700 font-semibold">{{ moneyBdt(pt.expenses_bdt) }}</span>
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-1.5">
                                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden" title="Button Output">
                                        <div class="h-full rounded-full bg-teal-500" :style="{ width: `${barPct(pt.produced_pieces, maxProductionTrend)}%` }"></div>
                                    </div>
                                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden" title="Factory Expenses">
                                        <div class="h-full rounded-full bg-rose-400" :style="{ width: `${barPct(pt.expenses_bdt, maxExpenseTrend)}%` }"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl bg-slate-50 p-3 text-xs border border-slate-100 flex items-center justify-between">
                            <span class="text-slate-600 font-medium">Dispatched in Period</span>
                            <span class="font-mono font-bold text-slate-900">{{ kpis.dispatched_gg }} GG ({{ num(kpis.dispatched_pieces) }} pcs)</span>
                        </div>
                    </section>
                </div>

                <!-- 3-Column Executive Health Snapshot -->
                <div class="grid gap-5 lg:grid-cols-3">
                    <!-- Column 1: Top Buyers + Sample Funnel -->
                    <section class="erp-card p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-900">Top Buyers (Selected Period)</h3>
                            <button type="button" class="text-xs font-semibold text-brand-600 hover:underline" @click="switchTab('commercial')">Full Sales Report &rarr;</button>
                        </div>

                        <div class="divide-y divide-slate-100">
                            <div v-for="b in commercial.top_buyers.slice(0, 5)" :key="b.customer_id" class="flex items-center justify-between py-2.5 text-xs">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ b.company_name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ b.orders_count }} orders · {{ b.total_gg }} GG</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-mono font-bold text-slate-900">{{ moneyUsd(b.total_amount) }}</p>
                                    <p v-if="b.open_due > 0" class="text-[10px] font-mono text-amber-700">Due: {{ moneyUsd(b.open_due) }}</p>
                                </div>
                            </div>
                            <p v-if="!commercial.top_buyers.length" class="py-6 text-center text-xs text-slate-400">No sales orders in selected period.</p>
                        </div>

                        <div class="rounded-xl bg-indigo-50/70 p-3 border border-indigo-100 text-xs flex items-center justify-between">
                            <div>
                                <p class="font-bold text-indigo-950">Sample Approval Rate</p>
                                <p class="text-[11px] text-indigo-700">{{ commercial.samples.approved }} approved of {{ commercial.samples.total }} requests</p>
                            </div>
                            <span class="text-lg font-mono font-black text-indigo-700">{{ commercial.samples.approval_rate }}%</span>
                        </div>
                    </section>

                    <!-- Column 2: Floor Production & QC Health -->
                    <section class="erp-card p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-900">Floor Pipeline &amp; Quality</h3>
                            <button type="button" class="text-xs font-semibold text-brand-600 hover:underline" @click="switchTab('production')">Floor Analytics &rarr;</button>
                        </div>

                        <div class="space-y-3">
                            <div v-for="st in production.floor_stages" :key="st.stage" class="rounded-xl border border-slate-100 bg-slate-50/60 p-3 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-800">{{ st.label }}</span>
                                    <span class="font-mono text-[11px] font-semibold" :class="st.defect_rate > 5 ? 'text-rose-600' : 'text-emerald-700'">
                                        {{ st.defect_rate }}% defect
                                    </span>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                                    <span>{{ st.completed }}/{{ st.total_jobs }} jobs done · {{ st.in_progress }} active</span>
                                    <span class="font-mono font-semibold text-slate-700">{{ num(st.good_pieces) }} pcs</span>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl bg-rose-50/70 p-3 border border-rose-100 text-xs flex items-center justify-between">
                            <div>
                                <p class="font-bold text-rose-950">Total Scrap &amp; Wastage</p>
                                <p class="text-[11px] text-rose-700">Recorded across all stages</p>
                            </div>
                            <span class="font-mono font-bold text-rose-800">{{ num(production.total_scrap_pieces) }} pcs · {{ production.total_scrap_kg }} kg</span>
                        </div>
                    </section>

                    <!-- Column 3: Store Valuation, Machines & OpEx -->
                    <section class="erp-card p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-900">Assets, Store &amp; Finance</h3>
                            <button type="button" class="text-xs font-semibold text-brand-600 hover:underline" @click="switchTab('financial')">Financials &rarr;</button>
                        </div>

                        <div class="space-y-2.5 text-xs">
                            <div class="flex items-center justify-between rounded-xl border border-slate-100 p-3">
                                <span class="text-slate-600 font-medium">Raw Materials &amp; Chemicals</span>
                                <span class="font-mono font-bold text-slate-900">{{ moneyBdt(inventory.materials_value_bdt) }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl border border-slate-100 p-3">
                                <span class="text-slate-600 font-medium">Spare Parts Inventory</span>
                                <span class="font-mono font-bold text-slate-900">{{ moneyBdt(inventory.parts_value_bdt) }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl border border-slate-100 p-3">
                                <span class="text-slate-600 font-medium">Machines Operational</span>
                                <span class="font-mono font-bold" :class="inventory.machines_attention > 0 ? 'text-amber-700' : 'text-emerald-700'">
                                    {{ inventory.machines_operational }} / {{ inventory.machines_total }} active
                                </span>
                            </div>
                            <div class="flex items-center justify-between rounded-xl border border-slate-100 p-3">
                                <span class="text-slate-600 font-medium">IT &amp; Office Assets</span>
                                <span class="font-mono font-bold text-slate-900">{{ inventory.assets_total }} ({{ moneyBdt(inventory.assets_value_bdt) }})</span>
                            </div>
                        </div>

                        <div class="rounded-xl bg-emerald-50/70 p-3 border border-emerald-100 text-xs flex items-center justify-between">
                            <div>
                                <p class="font-bold text-emerald-950">Invoice Collection Rate</p>
                                <p class="text-[11px] text-emerald-700">{{ financial.payments_count }} payments received</p>
                            </div>
                            <span class="text-lg font-mono font-black text-emerald-700">{{ financial.collection_rate }}%</span>
                        </div>
                    </section>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- TAB 2: SALES & BUYERS                                                 -->
            <!-- ===================================================================== -->
            <div v-else-if="activeTab === 'commercial'" class="space-y-6">
                <div class="grid gap-5 lg:grid-cols-3">
                    <!-- Order Status Pipeline -->
                    <section class="erp-card p-5">
                        <h2 class="mb-4 text-sm font-bold text-slate-900">Sales Order Status Breakdown</h2>
                        <div class="space-y-3">
                            <div v-for="row in commercial.order_statuses" :key="row.status" class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2.5 text-xs">
                                <div class="flex items-center gap-2">
                                    <StatusBadge :status="row.status" />
                                    <span class="font-mono text-slate-500">({{ row.count }})</span>
                                </div>
                                <span class="font-mono font-bold text-slate-800">{{ moneyUsd(row.amount) }}</span>
                            </div>
                        </div>

                        <div class="mt-5 rounded-xl border border-indigo-200 bg-indigo-50/60 p-4 space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-indigo-950">Sample Development Funnel</span>
                                <span class="font-mono font-bold text-indigo-700">{{ commercial.samples.approval_rate }}% Approved</span>
                            </div>
                            <div class="grid grid-cols-4 gap-2 pt-1 text-center">
                                <div class="rounded-lg bg-white p-2">
                                    <p class="font-mono text-sm font-bold text-slate-900">{{ commercial.samples.total }}</p>
                                    <p class="text-[10px] text-slate-500">Total</p>
                                </div>
                                <div class="rounded-lg bg-white p-2">
                                    <p class="font-mono text-sm font-bold text-amber-700">{{ commercial.samples.in_progress }}</p>
                                    <p class="text-[10px] text-slate-500">Lab/Floor</p>
                                </div>
                                <div class="rounded-lg bg-white p-2">
                                    <p class="font-mono text-sm font-bold text-emerald-700">{{ commercial.samples.approved }}</p>
                                    <p class="text-[10px] text-slate-500">Approved</p>
                                </div>
                                <div class="rounded-lg bg-white p-2">
                                    <p class="font-mono text-sm font-bold text-rose-700">{{ commercial.samples.rejected }}</p>
                                    <p class="text-[10px] text-slate-500">Rejected</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Top Buyers Table -->
                    <section class="erp-panel lg:col-span-2">
                        <div class="border-b border-slate-100 px-5 py-3.5 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Top Buyers &amp; Accounts Receivable Standing</h2>
                            <Link :href="route('customers.index')" class="text-xs font-semibold text-brand-600 hover:underline">Manage Buyers &rarr;</Link>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Buyer</th>
                                        <th class="px-4 py-2.5 text-right">Orders</th>
                                        <th class="px-4 py-2.5 text-right">Qty (GG)</th>
                                        <th class="px-4 py-2.5 text-right">Pieces</th>
                                        <th class="px-4 py-2.5 text-right">Order Value</th>
                                        <th class="px-4 py-2.5 text-right">Open Due</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="b in commercial.top_buyers" :key="b.customer_id" class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5">
                                            <Link :href="route('customers.show', b.customer_id)" class="font-semibold text-slate-800 hover:text-brand-600">{{ b.company_name }}</Link>
                                            <span class="block text-[10px] text-slate-400">{{ b.buyer_code }}</span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-mono">{{ b.orders_count }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono">{{ b.total_gg }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono text-slate-600">{{ num(b.total_pieces) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900">{{ moneyUsd(b.total_amount) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono font-semibold" :class="b.open_due > 0 ? 'text-amber-700' : 'text-emerald-700'">
                                            {{ moneyUsd(b.open_due) }}
                                        </td>
                                    </tr>
                                    <tr v-if="!commercial.top_buyers.length">
                                        <td colspan="6" class="px-4 py-8 text-center text-slate-400">No buyer order activity for this period.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <!-- Button Types & Top Styles -->
                <div class="grid gap-5 lg:grid-cols-2">
                    <section class="erp-panel">
                        <div class="border-b border-slate-100 px-5 py-3.5">
                            <h2 class="text-sm font-bold text-slate-900">Revenue by Button Category</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Button Type</th>
                                        <th class="px-4 py-2.5 text-right">Lines</th>
                                        <th class="px-4 py-2.5 text-right">GG</th>
                                        <th class="px-4 py-2.5 text-right">Pieces</th>
                                        <th class="px-4 py-2.5 text-right">Value</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="bt in commercial.button_types" :key="bt.type" class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5 font-semibold text-slate-800">{{ bt.type }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono">{{ bt.lines_count }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono">{{ bt.total_gg }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono text-slate-600">{{ num(bt.total_pieces) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900">{{ moneyUsd(bt.revenue) }}</td>
                                    </tr>
                                    <tr v-if="!commercial.button_types.length">
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">No order items in selected period.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="erp-panel">
                        <div class="border-b border-slate-100 px-5 py-3.5">
                            <h2 class="text-sm font-bold text-slate-900">Top Selling Button Styles</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Style Code</th>
                                        <th class="px-4 py-2.5">Type</th>
                                        <th class="px-4 py-2.5 text-right">GG</th>
                                        <th class="px-4 py-2.5 text-right">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="st in commercial.top_styles" :key="st.style_code" class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5 font-mono font-bold text-slate-800">{{ st.style_code }}</td>
                                        <td class="px-4 py-2.5 text-slate-600">{{ st.button_type }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono">{{ st.total_gg }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900">{{ moneyUsd(st.revenue) }}</td>
                                    </tr>
                                    <tr v-if="!commercial.top_styles.length">
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-400">No styles ordered in selected period.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- TAB 3: PRODUCTION & QC                                                -->
            <!-- ===================================================================== -->
            <div v-else-if="activeTab === 'production'" class="space-y-6">
                <div class="grid gap-5 lg:grid-cols-2">
                    <!-- Production Floor Stage Performance -->
                    <section class="erp-card p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Floor Department Performance</h2>
                            <Link :href="route('production-orders.index')" class="text-xs font-semibold text-brand-600 hover:underline">Production Orders &rarr;</Link>
                        </div>

                        <div class="space-y-3">
                            <div v-for="st in production.floor_stages" :key="st.stage" class="rounded-xl border border-slate-200 p-4 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-900">{{ st.label }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold" :class="st.defect_rate > 5 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'">
                                        {{ st.defect_rate }}% Defect Rate
                                    </span>
                                </div>
                                <div class="grid grid-cols-4 gap-2 text-center text-xs pt-1">
                                    <div class="rounded-lg bg-slate-50 p-2">
                                        <p class="font-mono font-bold text-slate-800">{{ st.pending }}</p>
                                        <p class="text-[10px] text-slate-500">Pending</p>
                                    </div>
                                    <div class="rounded-lg bg-indigo-50 p-2">
                                        <p class="font-mono font-bold text-indigo-700">{{ st.in_progress }}</p>
                                        <p class="text-[10px] text-indigo-600">Running</p>
                                    </div>
                                    <div class="rounded-lg bg-emerald-50 p-2">
                                        <p class="font-mono font-bold text-emerald-700">{{ st.completed }}</p>
                                        <p class="text-[10px] text-emerald-600">Done</p>
                                    </div>
                                    <div class="rounded-lg bg-teal-50 p-2">
                                        <p class="font-mono font-bold text-teal-800">{{ num(st.good_pieces) }}</p>
                                        <p class="text-[10px] text-teal-700">Good Pcs</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2">
                            <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Production Order Statuses</h3>
                            <div class="grid grid-cols-3 gap-2 text-xs">
                                <div v-for="po in production.order_statuses" :key="po.status" class="flex items-center justify-between rounded-lg bg-slate-50 px-2.5 py-2">
                                    <span class="text-slate-600">{{ po.label }}</span>
                                    <span class="font-mono font-bold text-slate-900">{{ po.count }}</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- QC Pass Rate, Top Defects & Scrap Ledger -->
                    <section class="erp-card p-5 space-y-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Quality Control &amp; Scrap Analytics</h2>
                            <Link :href="route('qc-inspections.index')" class="text-xs font-semibold text-brand-600 hover:underline">QC Inspections &rarr;</Link>
                        </div>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 text-center text-xs">
                            <div class="rounded-xl bg-slate-50 p-3">
                                <p class="font-mono text-base font-black text-slate-900">{{ production.qc.total_inspections }}</p>
                                <p class="text-[10px] text-slate-500">Inspections</p>
                            </div>
                            <div class="rounded-xl bg-emerald-50 p-3">
                                <p class="font-mono text-base font-black text-emerald-700">{{ num(production.qc.passed_pieces) }}</p>
                                <p class="text-[10px] text-emerald-700">Passed Pcs</p>
                            </div>
                            <div class="rounded-xl bg-amber-50 p-3">
                                <p class="font-mono text-base font-black text-amber-700">{{ num(production.qc.rework_pieces) }}</p>
                                <p class="text-[10px] text-amber-700">Rework Pcs</p>
                            </div>
                            <div class="rounded-xl bg-rose-50 p-3">
                                <p class="font-mono text-base font-black text-rose-700">{{ num(production.qc.rejected_pieces) }}</p>
                                <p class="text-[10px] text-rose-700">Rejected Pcs</p>
                            </div>
                        </div>

                        <div>
                            <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Top Recorded QC Defects</h3>
                            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                                <div v-for="d in production.top_defects" :key="d.code" class="flex items-center justify-between px-3 py-2 text-xs">
                                    <div>
                                        <span class="font-semibold text-slate-800">{{ d.name }}</span>
                                        <span class="ml-2 rounded px-1.5 py-0.5 text-[10px] font-bold uppercase" :class="d.severity === 'critical' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'">{{ d.severity }}</span>
                                    </div>
                                    <span class="font-mono font-bold text-rose-700">{{ num(d.pieces) }} pcs</span>
                                </div>
                                <p v-if="!production.top_defects.length" class="px-3 py-4 text-center text-xs text-slate-400">No QC defects logged in this period.</p>
                            </div>
                        </div>

                        <div>
                            <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Scrap &amp; Wastage Breakdown</h3>
                            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                                <div v-for="sc in production.scrap_by_type" :key="sc.type" class="flex items-center justify-between px-3 py-2 text-xs">
                                    <span class="font-semibold text-slate-800">{{ sc.type }} ({{ sc.entries }} logs)</span>
                                    <span class="font-mono font-bold text-slate-700">{{ num(sc.pieces) }} pcs · {{ sc.kg }} kg</span>
                                </div>
                                <p v-if="!production.scrap_by_type.length" class="px-3 py-4 text-center text-xs text-slate-400">No scrap records in this period.</p>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- TAB 4: INVENTORY & ASSETS                                             -->
            <!-- ===================================================================== -->
            <div v-else-if="activeTab === 'inventory'" class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Chemicals &amp; Raw Store" :value="moneyBdt(inventory.materials_value_bdt)" :hint="`${inventory.materials_count} items · ${inventory.materials_low + inventory.materials_out} low/out`" />
                    <StatCard label="Spare Parts Store" :value="moneyBdt(inventory.parts_value_bdt)" :hint="`${inventory.parts_count} items · Issued in period: ${moneyBdt(inventory.parts_issued_cost_bdt)}`" />
                    <StatCard label="Extra Free Button Stock" :value="`${num(inventory.fg_extra_free_stock)} pcs`" tone="success" :hint="`Allocated: ${num(inventory.fg_order_allocated)} pcs`" />
                    <StatCard label="Machines &amp; Maintenance" :value="`${inventory.machines_operational}/${inventory.machines_total} OK`" :tone="inventory.machines_attention > 0 ? 'warning' : 'success'" :hint="`Maint cost: ${moneyBdt(inventory.machine_maint_cost_bdt)}`" />
                </div>

                <div class="grid gap-5 lg:grid-cols-2">
                    <!-- Low Stock Materials Alert -->
                    <section class="erp-panel">
                        <div class="border-b border-slate-100 px-5 py-3.5 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Raw Materials Low / Out-of-Stock Alerts</h2>
                            <Link :href="route('materials.index')" class="text-xs font-semibold text-brand-600 hover:underline">Open Raw Store &rarr;</Link>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Material</th>
                                        <th class="px-4 py-2.5 text-right">Current Stock</th>
                                        <th class="px-4 py-2.5 text-right">Reorder Level</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="m in inventory.low_materials_list" :key="m.code" class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5">
                                            <span class="font-semibold text-slate-800">{{ m.name }}</span>
                                            <span class="ml-1.5 font-mono text-[10px] text-slate-400">{{ m.code }}</span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-mono font-bold" :class="m.current_stock <= 0 ? 'text-rose-600' : 'text-amber-700'">
                                            {{ m.current_stock }} {{ m.uom }}
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-mono text-slate-500">{{ m.reorder_level }} {{ m.uom }}</td>
                                    </tr>
                                    <tr v-if="!inventory.low_materials_list.length">
                                        <td colspan="3" class="px-4 py-8 text-center text-emerald-700 font-medium">All raw materials are above reorder level.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <!-- Machines, Spare Parts & IT Assets Health -->
                    <section class="erp-card p-5 space-y-4">
                        <h2 class="text-sm font-bold text-slate-900">Factory Assets, Spare Parts &amp; Equipment Summary</h2>

                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div class="rounded-xl border border-slate-200 p-3.5 space-y-1">
                                <span class="text-[11px] font-semibold uppercase text-slate-500">Spare Parts Alerts</span>
                                <p class="text-sm font-bold text-slate-900">{{ inventory.parts_low }} Low · {{ inventory.parts_out }} Zero</p>
                                <Link :href="route('monthly-parts-statements.index')" class="inline-block text-[11px] font-semibold text-brand-600 hover:underline">Parts Statement &rarr;</Link>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-3.5 space-y-1">
                                <span class="text-[11px] font-semibold uppercase text-slate-500">Machine Fleet Status</span>
                                <p class="text-sm font-bold text-slate-900">{{ inventory.machines_operational }} Running · {{ inventory.machines_attention }} Maint/Down</p>
                                <Link :href="route('machines.index')" class="inline-block text-[11px] font-semibold text-brand-600 hover:underline">Manage Machines &rarr;</Link>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-3.5 space-y-1">
                                <span class="text-[11px] font-semibold uppercase text-slate-500">IT &amp; Office Assets</span>
                                <p class="text-sm font-bold text-slate-900">{{ inventory.assets_in_use }} In Use · {{ inventory.assets_in_store }} In Store · {{ inventory.assets_repair }} Repair</p>
                                <Link :href="route('assets.index')" class="inline-block text-[11px] font-semibold text-brand-600 hover:underline">Manage Assets &rarr;</Link>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-3.5 space-y-1">
                                <span class="text-[11px] font-semibold uppercase text-slate-500">Finished Goods Lots</span>
                                <p class="text-sm font-bold text-slate-900">{{ num(inventory.fg_total_produced) }} Total Pcs</p>
                                <Link :href="route('finished-goods.index')" class="inline-block text-[11px] font-semibold text-brand-600 hover:underline">Finished Goods &rarr;</Link>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- TAB 5: FINANCIALS & OPEX                                              -->
            <!-- ===================================================================== -->
            <div v-else-if="activeTab === 'financial'" class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Period Invoiced" :value="moneyUsd(financial.invoiced_total)" :hint="`${financial.invoices_count} invoices issued`" />
                    <StatCard label="Period Collected" :value="moneyUsd(financial.collected_total)" tone="success" :hint="`Collection rate: ${financial.collection_rate}%`" />
                    <StatCard label="Overdue Invoices" :value="moneyUsd(financial.overdue_amount)" :tone="financial.overdue_count > 0 ? 'danger' : 'success'" :hint="`${financial.overdue_count} overdue out of open AR`" />
                    <StatCard label="Supplier Payables (৳)" :value="moneyBdt(financial.supplier_payable_open_bdt)" :hint="`Period paid: ${moneyBdt(financial.supplier_paid_bdt)}`" />
                </div>

                <div class="grid gap-5 lg:grid-cols-2">
                    <!-- Factory Operating Expenses Breakdown -->
                    <section class="erp-card p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Factory Operating Expenses (৳)</h2>
                                <p class="text-xs text-slate-500">{{ financial.expenses_count }} vouchers · Total {{ moneyBdt(financial.expenses_total_bdt) }}</p>
                            </div>
                            <Link :href="route('expenses.index')" class="text-xs font-semibold text-brand-600 hover:underline">Expense Ledger &rarr;</Link>
                        </div>

                        <div class="space-y-3">
                            <div v-for="exp in financial.expenses_by_category" :key="exp.category" class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-800">{{ exp.category }} ({{ exp.count }})</span>
                                    <span class="font-mono font-bold text-slate-900">{{ moneyBdt(exp.amount) }} <span class="text-slate-400 font-normal">({{ exp.share_pct }}%)</span></span>
                                </div>
                                <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-rose-500" :style="{ width: `${Math.max(3, exp.share_pct)}%` }"></div>
                                </div>
                            </div>
                            <p v-if="!financial.expenses_by_category.length" class="py-6 text-center text-xs text-slate-400">No factory expenses recorded in this period.</p>
                        </div>
                    </section>

                    <!-- Payment Methods + Direct Financial Statements Links -->
                    <section class="erp-card p-5 space-y-5">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Buyer Collections by Payment Method</h2>
                            <div class="mt-3 divide-y divide-slate-100 rounded-xl border border-slate-200">
                                <div v-for="pm in financial.payments_by_method" :key="pm.method" class="flex items-center justify-between px-3.5 py-2.5 text-xs">
                                    <span class="font-semibold text-slate-800">{{ pm.method }} ({{ pm.count }})</span>
                                    <span class="font-mono font-bold text-emerald-700">{{ moneyUsd(pm.amount) }}</span>
                                </div>
                                <p v-if="!financial.payments_by_method.length" class="px-3.5 py-6 text-center text-xs text-slate-400">No customer payments collected in this period.</p>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Audited Accounting Statements</h3>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <Link :href="route('accounts.reports.profit-loss')" class="rounded-lg border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-700 hover:border-brand-400 hover:text-brand-700">Profit &amp; Loss &rarr;</Link>
                                <Link :href="route('accounts.reports.balance-sheet')" class="rounded-lg border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-700 hover:border-brand-400 hover:text-brand-700">Balance Sheet &rarr;</Link>
                                <Link :href="route('accounts.reports.trial-balance')" class="rounded-lg border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-700 hover:border-brand-400 hover:text-brand-700">Trial Balance &rarr;</Link>
                                <Link :href="route('accounts.reports.party-ledger')" class="rounded-lg border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-700 hover:border-brand-400 hover:text-brand-700">Party Ledger &rarr;</Link>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
