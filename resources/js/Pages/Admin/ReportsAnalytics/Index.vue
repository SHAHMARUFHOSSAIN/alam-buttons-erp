<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BarChart3,
    Calendar,
    DollarSign,
    Factory,
    FileSpreadsheet,
    Printer,
    ShieldCheck,
    ShoppingCart,
    Warehouse,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import StatCard from '@/Components/Ui/StatCard.vue';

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

const initialTab = ['overview', 'sales_finance', 'operations'].includes(props.filters.tab) ? props.filters.tab : 'overview';
const activeTab = ref(initialTab);
const fromDate = ref(props.filters.from || '');
const toDate = ref(props.filters.to || '');

const presets = [
    { key: 'this_month', label: 'This Month' },
    { key: 'last_month', label: 'Last Month' },
    { key: 'last_90', label: '90 Days' },
    { key: 'this_year', label: 'This Year' },
    { key: 'all_time', label: 'All Time' },
];

const tabs = [
    { key: 'overview', label: 'Executive Summary', icon: BarChart3 },
    { key: 'sales_finance', label: 'Sales, Buyers & Finance', icon: DollarSign },
    { key: 'operations', label: 'Floor, QC & Store', icon: Factory },
];

const applyPreset = (preset: string) => {
    router.get(route('reports-analytics.index'), { preset, tab: activeTab.value }, { preserveState: true, replace: true });
};

const applyCustomRange = () => {
    if (!fromDate.value || !toDate.value) return;
    router.get(
        route('reports-analytics.index'),
        { preset: 'custom', from: fromDate.value, to: toDate.value, tab: activeTab.value },
        { preserveState: true, replace: true }
    );
};

const moneyUsd = (val: number) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(val || 0);
const moneyUsdExact = (val: number) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(val || 0);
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

const barPct = (val: number, maxVal: number) => {
    if (val <= 0 || maxVal <= 0) return 0;
    return Math.max(6, Math.min(100, Math.round((val / maxVal) * 100)));
};

const donutRadius = 42;
const donutCircumference = 2 * Math.PI * donutRadius;

const qcTotalChecked = computed(
    () => props.production.qc.passed_pieces + props.production.qc.rework_pieces + props.production.qc.rejected_pieces
);
const qcPassedStroke = computed(() => (props.production.qc.pass_rate / 100) * donutCircumference);
const qcReworkPct = computed(() =>
    qcTotalChecked.value > 0 ? Math.round((props.production.qc.rework_pieces / qcTotalChecked.value) * 1000) / 10 : 0
);
const qcRejectedPct = computed(() =>
    qcTotalChecked.value > 0 ? Math.round((props.production.qc.rejected_pieces / qcTotalChecked.value) * 1000) / 10 : 0
);

const activeOrderStatuses = computed(() => {
    const total = props.commercial.order_statuses.reduce((s, r) => s + r.count, 0);
    return props.commercial.order_statuses.map((r) => ({
        ...r,
        pct: total > 0 ? Math.round((r.count / total) * 100) : 0,
    }));
});

const statusBarColors: Record<string, string> = {
    draft: 'bg-slate-400',
    confirmed: 'bg-sky-500',
    in_production: 'bg-indigo-600',
    partially_delivered: 'bg-amber-500',
    completed: 'bg-emerald-500',
    cancelled: 'bg-rose-400',
};

const totalInvStoreAlerts = computed(
    () => props.inventory.materials_low + props.inventory.materials_out + props.inventory.parts_low + props.inventory.parts_out
);

const printReport = () => window.print();
</script>

<template>
    <Head title="Reports & Analytics — Executive Suite" />

    <ErpLayout title="Reports &amp; Analytics">
        <div class="space-y-6">
            <!-- Hero Executive Command Banner -->
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 p-6 text-white shadow-lg">
                <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-indigo-500/20 blur-3xl" />
                <div class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-500/10 blur-3xl" />

                <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                    <div class="space-y-1.5">
                        <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold tracking-wide text-indigo-200 backdrop-blur-sm">
                            <ShieldCheck class="h-3.5 w-3.5 text-emerald-400" />
                            <span>Admin &amp; Managing Director Only</span>
                            <span class="text-white/40">•</span>
                            <span class="text-white">{{ filters.range_label }}</span>
                        </div>
                        <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">
                            Executive Reports &amp; Business Analytics
                        </h1>
                        <p class="max-w-2xl text-xs text-slate-300 sm:text-sm">
                            Real-time company overview — buyer orders, cash collections, floor production, quality pass rate, inventory value, and factory expenses in one place.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 print:hidden">
                        <Link
                            :href="route('accounts.reports.index')"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                        >
                            <FileSpreadsheet class="h-4 w-4 text-emerald-300" />
                            <span>Financial Statements</span>
                        </Link>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-900 shadow-sm transition hover:bg-slate-100"
                            @click="printReport"
                        >
                            <Printer class="h-4 w-4" />
                            <span>Print Report</span>
                        </button>
                    </div>
                </div>

                <!-- Integrated Period Filter + View Switcher Bar -->
                <div class="relative mt-6 flex flex-col gap-3 border-t border-white/10 pt-4 lg:flex-row lg:items-center lg:justify-between print:hidden">
                    <div class="inline-flex flex-wrap rounded-xl bg-black/25 p-1 backdrop-blur-sm">
                        <button
                            v-for="t in tabs"
                            :key="t.key"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs font-semibold transition"
                            :class="activeTab === t.key ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-300 hover:text-white'"
                            @click="activeTab = t.key"
                        >
                            <component :is="t.icon" class="h-3.5 w-3.5" />
                            <span>{{ t.label }}</span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex flex-wrap items-center gap-1">
                            <button
                                v-for="p in presets"
                                :key="p.key"
                                type="button"
                                class="rounded-lg px-2.5 py-1.5 text-[11px] font-semibold transition"
                                :class="
                                    filters.preset === p.key
                                        ? 'bg-indigo-500 text-white shadow-xs'
                                        : 'bg-white/10 text-slate-200 hover:bg-white/20'
                                "
                                @click="applyPreset(p.key)"
                            >
                                {{ p.label }}
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5 rounded-lg bg-white/10 px-2 py-1">
                            <Calendar class="h-3.5 w-3.5 text-slate-300" />
                            <input
                                v-model="fromDate"
                                type="date"
                                class="border-0 bg-transparent p-0 text-[11px] font-medium text-white focus:ring-0 [color-scheme:dark]"
                            />
                            <span class="text-[11px] text-slate-400">–</span>
                            <input
                                v-model="toDate"
                                type="date"
                                class="border-0 bg-transparent p-0 text-[11px] font-medium text-white focus:ring-0 [color-scheme:dark]"
                            />
                            <button
                                type="button"
                                class="rounded bg-white/20 px-2 py-0.5 text-[11px] font-semibold text-white hover:bg-white/30"
                                @click="applyCustomRange"
                            >
                                Go
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4 Hero Executive KPI Cards -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Sales Orders Booked"
                    :value="moneyUsdExact(kpis.order_value)"
                    :icon="ShoppingCart"
                    :trend="`${num(kpis.orders_count)} orders`"
                    :hint="`${kpis.ordered_gg} GG (${num(kpis.ordered_pieces)} pcs)`"
                />
                <StatCard
                    label="Invoiced &amp; Collected"
                    :value="moneyUsdExact(kpis.collected_total)"
                    tone="success"
                    :icon="DollarSign"
                    :trend="`${financial.collection_rate}% rate`"
                    :hint="`Invoiced: ${moneyUsdExact(kpis.invoiced_total)} · Open AR: ${moneyUsdExact(kpis.total_receivable)}`"
                />
                <StatCard
                    label="Factory Output &amp; QC"
                    :value="`${num(kpis.produced_pieces)} pcs`"
                    :tone="kpis.qc_pass_rate >= 95 ? 'success' : 'warning'"
                    :icon="Factory"
                    :trend="`${kpis.qc_pass_rate}% pass`"
                    :hint="`Dispatched: ${num(kpis.dispatched_pieces)} pcs · Extra FG: ${num(kpis.extra_free_stock_pieces)} pcs`"
                />
                <StatCard
                    label="Store Value &amp; OpEx (৳)"
                    :value="moneyBdt(kpis.total_store_inventory_bdt)"
                    :tone="kpis.expenses_total_bdt > 0 ? 'warning' : 'default'"
                    :icon="Warehouse"
                    :trend="`${inventory.machines_operational}/${inventory.machines_total} Mch`"
                    :hint="`Factory OpEx: ${moneyBdt(kpis.expenses_total_bdt)} · Open AP: ${moneyBdt(kpis.supplier_payable_open_bdt)}`"
                />
            </div>

            <!-- ===================================================================== -->
            <!-- VIEW 1: EXECUTIVE SUMMARY (AT-A-GLANCE VISUAL DASHBOARD)              -->
            <!-- ===================================================================== -->
            <div v-if="activeTab === 'overview'" class="space-y-6">
                <div class="grid gap-6 lg:grid-cols-3">
                    <section class="erp-card p-6 lg:col-span-2">
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">6-Month Commercial Performance (USD)</h2>
                                <p class="text-xs text-slate-500">Monthly trend of sales booked, invoices raised, and buyer cash received</p>
                            </div>
                            <div class="flex items-center gap-4 text-xs font-semibold">
                                <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-full bg-indigo-500"></span> Orders</span>
                                <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Invoiced</span>
                                <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Collected</span>
                            </div>
                        </div>

                        <div class="relative rounded-2xl border border-slate-100 bg-slate-50/50 p-4">
                            <div class="pointer-events-none absolute inset-x-4 top-6 bottom-12 flex flex-col justify-between">
                                <div class="border-b border-dashed border-slate-200/80"></div>
                                <div class="border-b border-dashed border-slate-200/80"></div>
                                <div class="border-b border-slate-200"></div>
                            </div>

                            <div class="relative grid grid-cols-6 gap-3">
                                <div v-for="pt in monthlyTrends" :key="pt.month_key" class="flex flex-col items-center">
                                    <div class="flex h-48 w-full items-end justify-center gap-1.5 px-1 pb-2 pt-3">
                                        <div
                                            class="w-3.5 rounded-t-md bg-gradient-to-t from-indigo-600 to-indigo-400 shadow-xs transition-all duration-500"
                                            :style="{ height: `${barPct(pt.orders_amount, maxCommercialTrend)}%` }"
                                            :title="`Orders: ${moneyUsdExact(pt.orders_amount)}`"
                                        />
                                        <div
                                            class="w-3.5 rounded-t-md bg-gradient-to-t from-emerald-600 to-emerald-400 shadow-xs transition-all duration-500"
                                            :style="{ height: `${barPct(pt.invoiced_amount, maxCommercialTrend)}%` }"
                                            :title="`Invoiced: ${moneyUsdExact(pt.invoiced_amount)}`"
                                        />
                                        <div
                                            class="w-3.5 rounded-t-md bg-gradient-to-t from-amber-500 to-amber-300 shadow-xs transition-all duration-500"
                                            :style="{ height: `${barPct(pt.collected_amount, maxCommercialTrend)}%` }"
                                            :title="`Collected: ${moneyUsdExact(pt.collected_amount)}`"
                                        />
                                    </div>
                                    <span class="mt-1 text-xs font-bold text-slate-700">{{ pt.label }}</span>
                                    <span class="text-[11px] font-mono font-semibold text-indigo-700">{{ moneyUsd(pt.orders_amount) }}</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="erp-card flex flex-col justify-between p-6">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Quality &amp; Sample Score</h2>
                            <p class="text-xs text-slate-500">QC inspection pass rate &amp; buyer sample conversion</p>
                        </div>

                        <div class="my-4 flex items-center justify-center gap-6">
                            <div class="relative flex h-28 w-28 items-center justify-center">
                                <svg class="h-28 w-28 -rotate-90" viewBox="0 0 100 100">
                                    <circle cx="50" cy="50" :r="donutRadius" fill="transparent" stroke="#e2e8f0" stroke-width="10" />
                                    <circle
                                        cx="50"
                                        cy="50"
                                        :r="donutRadius"
                                        fill="transparent"
                                        stroke="#10b981"
                                        stroke-width="10"
                                        stroke-linecap="round"
                                        :stroke-dasharray="`${qcPassedStroke} ${donutCircumference}`"
                                    />
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center">
                                    <span class="text-xl font-black text-slate-900">{{ production.qc.pass_rate }}%</span>
                                    <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">QC Pass</span>
                                </div>
                            </div>

                            <div class="space-y-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                    <span class="text-slate-600">Passed: <strong class="font-mono text-slate-900">{{ num(production.qc.passed_pieces) }}</strong></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                                    <span class="text-slate-600">Rework: <strong class="font-mono text-slate-900">{{ qcReworkPct }}%</strong></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                                    <span class="text-slate-600">Rejected: <strong class="font-mono text-slate-900">{{ qcRejectedPct }}%</strong></span>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-4 text-xs">
                            <div class="rounded-xl bg-indigo-50/70 p-3">
                                <p class="text-[11px] font-semibold text-indigo-800">Sample Approval</p>
                                <p class="mt-0.5 text-lg font-mono font-black text-indigo-950">{{ commercial.samples.approval_rate }}%</p>
                                <p class="text-[10px] text-indigo-700">{{ commercial.samples.approved }} / {{ commercial.samples.total }} samples</p>
                            </div>
                            <div class="rounded-xl bg-rose-50/70 p-3">
                                <p class="text-[11px] font-semibold text-rose-800">Scrap &amp; Wastage</p>
                                <p class="mt-0.5 text-lg font-mono font-black text-rose-950">{{ num(production.total_scrap_pieces) }}</p>
                                <p class="text-[10px] text-rose-700">pcs ({{ production.total_scrap_kg }} kg)</p>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="grid gap-6 lg:grid-cols-3">
                    <section class="erp-card p-6 space-y-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-slate-900">Order Pipeline &amp; Buyers</h2>
                            <button type="button" class="text-xs font-semibold text-brand-600 hover:underline" @click="activeTab = 'sales_finance'">Details &rarr;</button>
                        </div>

                        <div>
                            <div class="flex h-3 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    v-for="st in activeOrderStatuses"
                                    :key="st.status"
                                    :class="statusBarColors[st.status] ?? 'bg-slate-400'"
                                    :style="{ width: `${st.pct}%` }"
                                    :title="`${st.label}: ${st.count} orders (${st.pct}%)`"
                                />
                            </div>
                            <div class="mt-2.5 flex flex-wrap gap-x-3 gap-y-1 text-[11px]">
                                <span v-for="st in activeOrderStatuses.filter((x) => x.count > 0)" :key="st.status" class="inline-flex items-center gap-1.5 text-slate-600">
                                    <span class="h-2 w-2 rounded-full" :class="statusBarColors[st.status] ?? 'bg-slate-400'"></span>
                                    {{ st.label }}: <strong class="text-slate-900">{{ st.count }}</strong>
                                </span>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100 border-t border-slate-100 pt-2">
                            <div v-for="b in commercial.top_buyers.slice(0, 4)" :key="b.customer_id" class="flex items-center justify-between py-2.5 text-xs">
                                <div>
                                    <Link :href="route('customers.show', b.customer_id)" class="font-semibold text-slate-800 hover:text-brand-600">{{ b.company_name }}</Link>
                                    <p class="text-[11px] text-slate-400">{{ b.orders_count }} orders · {{ b.total_gg }} GG</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-mono font-bold text-slate-900">{{ moneyUsdExact(b.total_amount) }}</p>
                                    <p v-if="b.open_due > 0" class="text-[10px] font-mono text-amber-700">Due {{ moneyUsdExact(b.open_due) }}</p>
                                </div>
                            </div>
                            <p v-if="!commercial.top_buyers.length" class="py-5 text-center text-xs text-slate-400">No buyer orders in this period.</p>
                        </div>
                    </section>

                    <section class="erp-card p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-slate-900">Factory Floor Stages</h2>
                            <button type="button" class="text-xs font-semibold text-brand-600 hover:underline" @click="activeTab = 'operations'">Details &rarr;</button>
                        </div>

                        <div class="space-y-3">
                            <div v-for="(st, idx) in production.floor_stages" :key="st.stage" class="rounded-2xl border border-slate-100 bg-slate-50/70 p-3.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-slate-900">{{ idx + 1 }}. {{ st.label }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="st.defect_rate > 5 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'">
                                        {{ st.defect_rate }}% defect
                                    </span>
                                </div>
                                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200/70">
                                    <div
                                        class="h-full rounded-full bg-indigo-500 transition-all"
                                        :style="{ width: `${st.total_jobs > 0 ? Math.round((st.completed / st.total_jobs) * 100) : 0}%` }"
                                    />
                                </div>
                                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
                                    <span>{{ st.completed }}/{{ st.total_jobs }} jobs done · {{ st.in_progress }} running</span>
                                    <span class="font-mono font-semibold text-slate-800">{{ num(st.good_pieces) }} pcs</span>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs flex items-center justify-between">
                            <span class="text-slate-600 font-medium">6-Mo Peak Output</span>
                            <span class="font-mono font-bold text-teal-700">{{ num(maxProductionTrend) }} pcs / mo</span>
                        </div>
                    </section>

                    <section class="erp-card p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-slate-900">Store &amp; Factory Expenses</h2>
                            <Link :href="route('expenses.index')" class="text-xs font-semibold text-brand-600 hover:underline">OpEx Ledger &rarr;</Link>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 text-xs">
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">Chemicals Store</p>
                                <p class="mt-0.5 text-sm font-mono font-bold text-slate-900">{{ moneyBdt(inventory.materials_value_bdt) }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">Spare Parts Store</p>
                                <p class="mt-0.5 text-sm font-mono font-bold text-slate-900">{{ moneyBdt(inventory.parts_value_bdt) }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">Low / Out Alerts</p>
                                <p class="mt-0.5 text-sm font-mono font-bold" :class="totalInvStoreAlerts > 0 ? 'text-amber-700' : 'text-emerald-700'">
                                    {{ totalInvStoreAlerts }} items
                                </p>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                                <p class="text-[11px] text-slate-500">IT &amp; Machinery</p>
                                <p class="mt-0.5 text-sm font-mono font-bold text-slate-900">{{ inventory.machines_operational }}/{{ inventory.machines_total }} · {{ inventory.assets_total }} IT</p>
                            </div>
                        </div>

                        <div class="space-y-2 border-t border-slate-100 pt-3">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Top Expense Categories (৳)</p>
                            <div v-for="exp in financial.expenses_by_category.slice(0, 4)" :key="exp.category" class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium text-slate-700">{{ exp.category }}</span>
                                    <span class="font-mono font-bold text-slate-900">{{ moneyBdt(exp.amount) }}</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-rose-500" :style="{ width: `${Math.max(4, exp.share_pct)}%` }" />
                                </div>
                            </div>
                            <p v-if="!financial.expenses_by_category.length" class="py-3 text-center text-xs text-slate-400">No expenses logged in this period.</p>
                        </div>
                    </section>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- VIEW 2: SALES, BUYERS & FINANCE DETAIL                                -->
            <!-- ===================================================================== -->
            <div v-else-if="activeTab === 'sales_finance'" class="space-y-6">
                <div class="grid gap-6 lg:grid-cols-3">
                    <section class="erp-panel lg:col-span-2">
                        <div class="border-b border-slate-100 px-5 py-4 flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Buyer Performance &amp; Receivables</h2>
                                <p class="text-xs text-slate-500">Top 10 buyers ranked by order volume in selected period</p>
                            </div>
                            <Link :href="route('customers.index')" class="text-xs font-semibold text-brand-600 hover:underline">All Customers &rarr;</Link>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Buyer</th>
                                        <th class="px-4 py-3 text-right">Orders</th>
                                        <th class="px-4 py-3 text-right">Qty (GG)</th>
                                        <th class="px-4 py-3 text-right">Order Value</th>
                                        <th class="px-4 py-3 text-right">Open Due</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="b in commercial.top_buyers" :key="b.customer_id" class="hover:bg-slate-50">
                                        <td class="px-4 py-3">
                                            <Link :href="route('customers.show', b.customer_id)" class="font-semibold text-slate-800 hover:text-brand-600">{{ b.company_name }}</Link>
                                            <span class="block text-[10px] text-slate-400">{{ b.buyer_code }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono">{{ b.orders_count }}</td>
                                        <td class="px-4 py-3 text-right font-mono">{{ b.total_gg }}</td>
                                        <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">{{ moneyUsdExact(b.total_amount) }}</td>
                                        <td class="px-4 py-3 text-right font-mono font-semibold" :class="b.open_due > 0 ? 'text-amber-700' : 'text-emerald-700'">
                                            {{ moneyUsdExact(b.open_due) }}
                                        </td>
                                    </tr>
                                    <tr v-if="!commercial.top_buyers.length">
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">No buyer order activity in this period.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="erp-card p-5 space-y-5">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Collections &amp; Payables</h2>
                            <div class="mt-3 space-y-2 text-xs">
                                <div class="flex justify-between rounded-xl bg-emerald-50/70 px-3.5 py-2.5">
                                    <span class="font-medium text-emerald-900">Collected ({{ financial.payments_count }})</span>
                                    <span class="font-mono font-bold text-emerald-800">{{ moneyUsdExact(financial.collected_total) }}</span>
                                </div>
                                <div class="flex justify-between rounded-xl bg-amber-50/70 px-3.5 py-2.5">
                                    <span class="font-medium text-amber-900">Overdue AR ({{ financial.overdue_count }})</span>
                                    <span class="font-mono font-bold text-amber-800">{{ moneyUsdExact(financial.overdue_amount) }}</span>
                                </div>
                                <div class="flex justify-between rounded-xl bg-slate-50 px-3.5 py-2.5">
                                    <span class="font-medium text-slate-700">Open Supplier AP</span>
                                    <span class="font-mono font-bold text-slate-900">{{ moneyBdt(financial.supplier_payable_open_bdt) }}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Payments by Method</h3>
                            <div class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200 text-xs">
                                <div v-for="pm in financial.payments_by_method" :key="pm.method" class="flex justify-between px-3 py-2">
                                    <span class="text-slate-700">{{ pm.method }} ({{ pm.count }})</span>
                                    <span class="font-mono font-bold text-emerald-700">{{ moneyUsdExact(pm.amount) }}</span>
                                </div>
                                <p v-if="!financial.payments_by_method.length" class="px-3 py-4 text-center text-slate-400">No payments recorded.</p>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 space-y-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Accounting Statements</p>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <Link :href="route('accounts.reports.profit-loss')" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 font-semibold text-slate-700 hover:border-brand-400 hover:text-brand-700">Profit &amp; Loss &rarr;</Link>
                                <Link :href="route('accounts.reports.balance-sheet')" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 font-semibold text-slate-700 hover:border-brand-400 hover:text-brand-700">Balance Sheet &rarr;</Link>
                                <Link :href="route('accounts.reports.trial-balance')" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 font-semibold text-slate-700 hover:border-brand-400 hover:text-brand-700">Trial Balance &rarr;</Link>
                                <Link :href="route('accounts.reports.party-ledger')" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 font-semibold text-slate-700 hover:border-brand-400 hover:text-brand-700">Party Ledger &rarr;</Link>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    <section class="erp-panel">
                        <div class="border-b border-slate-100 px-5 py-3.5">
                            <h2 class="text-sm font-bold text-slate-900">Button Types &amp; Top Styles Ordered</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Style / Category</th>
                                        <th class="px-4 py-2.5 text-right">GG</th>
                                        <th class="px-4 py-2.5 text-right">Pieces</th>
                                        <th class="px-4 py-2.5 text-right">Revenue</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="st in commercial.top_styles" :key="st.style_code" class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5">
                                            <span class="font-mono font-bold text-slate-800">{{ st.style_code }}</span>
                                            <span class="ml-1.5 text-[11px] text-slate-500">{{ st.button_type }}</span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-mono">{{ st.total_gg }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono text-slate-600">{{ num(st.total_pieces) }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900">{{ moneyUsdExact(st.revenue) }}</td>
                                    </tr>
                                    <tr v-if="!commercial.top_styles.length">
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-400">No styles ordered in this period.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="erp-card p-5 space-y-3">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Factory Operating Expenses Breakdown (৳)</h2>
                            <span class="font-mono text-sm font-black text-rose-700">{{ moneyBdt(financial.expenses_total_bdt) }}</span>
                        </div>
                        <div class="space-y-3 pt-1">
                            <div v-for="exp in financial.expenses_by_category" :key="exp.category" class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-800">{{ exp.category }} ({{ exp.count }})</span>
                                    <span class="font-mono font-bold text-slate-900">{{ moneyBdt(exp.amount) }} <span class="text-slate-400 font-normal">({{ exp.share_pct }}%)</span></span>
                                </div>
                                <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-rose-500" :style="{ width: `${Math.max(3, exp.share_pct)}%` }" />
                                </div>
                            </div>
                            <p v-if="!financial.expenses_by_category.length" class="py-8 text-center text-xs text-slate-400">No factory expenses recorded in this period.</p>
                        </div>
                    </section>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- VIEW 3: FLOOR, QC & STORE OPERATIONS                                  -->
            <!-- ===================================================================== -->
            <div v-else-if="activeTab === 'operations'" class="space-y-6">
                <div class="grid gap-6 lg:grid-cols-2">
                    <section class="erp-card p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Production Stages &amp; Order Statuses</h2>
                            <Link :href="route('production-orders.index')" class="text-xs font-semibold text-brand-600 hover:underline">View Orders &rarr;</Link>
                        </div>
                        <div class="space-y-3">
                            <div v-for="st in production.floor_stages" :key="st.stage" class="rounded-xl border border-slate-200 p-3.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900">{{ st.label }}</span>
                                    <span class="font-mono font-bold" :class="st.defect_rate > 5 ? 'text-rose-600' : 'text-emerald-700'">{{ st.defect_rate }}% defect</span>
                                </div>
                                <div class="mt-2 grid grid-cols-4 gap-2 text-center">
                                    <div class="rounded-lg bg-slate-50 p-2"><p class="font-mono font-bold">{{ st.pending }}</p><p class="text-[10px] text-slate-500">Pending</p></div>
                                    <div class="rounded-lg bg-indigo-50 p-2"><p class="font-mono font-bold text-indigo-700">{{ st.in_progress }}</p><p class="text-[10px] text-indigo-600">Running</p></div>
                                    <div class="rounded-lg bg-emerald-50 p-2"><p class="font-mono font-bold text-emerald-700">{{ st.completed }}</p><p class="text-[10px] text-emerald-600">Done</p></div>
                                    <div class="rounded-lg bg-teal-50 p-2"><p class="font-mono font-bold text-teal-800">{{ num(st.good_pieces) }}</p><p class="text-[10px] text-teal-700">Good Pcs</p></div>
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-xs pt-1">
                            <div v-for="po in production.order_statuses" :key="po.status" class="flex justify-between rounded-lg bg-slate-50 px-2.5 py-2">
                                <span class="text-slate-600">{{ po.label }}</span>
                                <span class="font-mono font-bold">{{ po.count }}</span>
                            </div>
                        </div>
                    </section>

                    <section class="erp-card p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">QC Defects &amp; Scrap Ledger</h2>
                            <Link :href="route('qc-inspections.index')" class="text-xs font-semibold text-brand-600 hover:underline">QC Logs &rarr;</Link>
                        </div>

                        <div>
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">Top QC Defect Codes</p>
                            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 text-xs">
                                <div v-for="d in production.top_defects" :key="d.code" class="flex items-center justify-between px-3 py-2">
                                    <div>
                                        <span class="font-semibold text-slate-800">{{ d.name }}</span>
                                        <span class="ml-2 rounded px-1.5 py-0.5 text-[10px] font-bold uppercase" :class="d.severity === 'critical' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'">{{ d.severity }}</span>
                                    </div>
                                    <span class="font-mono font-bold text-rose-700">{{ num(d.pieces) }} pcs</span>
                                </div>
                                <p v-if="!production.top_defects.length" class="px-3 py-5 text-center text-slate-400">No QC defects logged in this period.</p>
                            </div>
                        </div>

                        <div>
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">Scrap by Type</p>
                            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 text-xs">
                                <div v-for="sc in production.scrap_by_type" :key="sc.type" class="flex items-center justify-between px-3 py-2">
                                    <span class="font-semibold text-slate-800">{{ sc.type }} ({{ sc.entries }})</span>
                                    <span class="font-mono font-bold text-slate-700">{{ num(sc.pieces) }} pcs · {{ sc.kg }} kg</span>
                                </div>
                                <p v-if="!production.scrap_by_type.length" class="px-3 py-5 text-center text-slate-400">No scrap records in this period.</p>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    <section class="erp-panel">
                        <div class="border-b border-slate-100 px-5 py-3.5 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Raw Materials Low / Out-of-Stock Alerts</h2>
                            <Link :href="route('materials.index')" class="text-xs font-semibold text-brand-600 hover:underline">Open Store &rarr;</Link>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Material</th>
                                        <th class="px-4 py-2.5 text-right">Stock</th>
                                        <th class="px-4 py-2.5 text-right">Reorder</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="m in inventory.low_materials_list" :key="m.code" class="hover:bg-slate-50">
                                        <td class="px-4 py-2.5 font-semibold text-slate-800">{{ m.name }} <span class="font-mono text-[10px] text-slate-400">{{ m.code }}</span></td>
                                        <td class="px-4 py-2.5 text-right font-mono font-bold" :class="m.current_stock <= 0 ? 'text-rose-600' : 'text-amber-700'">{{ m.current_stock }} {{ m.uom }}</td>
                                        <td class="px-4 py-2.5 text-right font-mono text-slate-500">{{ m.reorder_level }} {{ m.uom }}</td>
                                    </tr>
                                    <tr v-if="!inventory.low_materials_list.length">
                                        <td colspan="3" class="px-4 py-8 text-center text-emerald-700 font-medium">All raw materials are healthy.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="erp-card p-5 space-y-3">
                        <h2 class="text-sm font-bold text-slate-900">Store, Machines &amp; IT Assets Snapshot</h2>
                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div class="rounded-xl border border-slate-200 p-3.5">
                                <p class="text-[11px] font-semibold uppercase text-slate-500">Spare Parts ({{ inventory.parts_count }})</p>
                                <p class="mt-1 text-base font-mono font-bold text-slate-900">{{ moneyBdt(inventory.parts_value_bdt) }}</p>
                                <p class="text-[11px] text-slate-500">{{ inventory.parts_low }} low · {{ inventory.parts_out }} zero · Issued {{ moneyBdt(inventory.parts_issued_cost_bdt) }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-3.5">
                                <p class="text-[11px] font-semibold uppercase text-slate-500">Machines ({{ inventory.machines_total }})</p>
                                <p class="mt-1 text-base font-mono font-bold text-emerald-700">{{ inventory.machines_operational }} Operational</p>
                                <p class="text-[11px] text-slate-500">{{ inventory.machines_attention }} maint/down · Cost {{ moneyBdt(inventory.machine_maint_cost_bdt) }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-3.5">
                                <p class="text-[11px] font-semibold uppercase text-slate-500">IT Assets ({{ inventory.assets_total }})</p>
                                <p class="mt-1 text-base font-mono font-bold text-slate-900">{{ moneyBdt(inventory.assets_value_bdt) }}</p>
                                <p class="text-[11px] text-slate-500">{{ inventory.assets_in_use }} in use · {{ inventory.assets_in_store }} store · {{ inventory.assets_repair }} repair</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-3.5">
                                <p class="text-[11px] font-semibold uppercase text-slate-500">Finished Goods</p>
                                <p class="mt-1 text-base font-mono font-bold text-indigo-700">{{ num(inventory.fg_total_produced) }} pcs</p>
                                <p class="text-[11px] text-slate-500">Allocated {{ num(inventory.fg_order_allocated) }} · Extra {{ num(inventory.fg_extra_free_stock) }} pcs</p>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
