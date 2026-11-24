<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Boxes,
    CheckCircle2,
    Eye,
    Factory,
    Layers,
    Package,
    Printer,
    Receipt,
    Search,
    ShieldAlert,
    Sparkles,
    Truck,
    Warehouse,
    X,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

const props = defineProps<{
    lots: any;
    filters: { search: string; excess: boolean };
    totals: {
        produced: number;
        produced_gg?: number;
        allocated: number;
        allocated_gg?: number;
        delivered: number;
        delivered_gg?: number;
        free_excess: number;
        free_excess_gg?: number;
        total_defects: number;
        total_defects_gg?: number;
    };
    orderStockSummary: Array<{
        order_id: number;
        order_number: string;
        customer: string;
        item_id: number;
        lot_id?: number;
        lot_number?: string;
        style_code: string;
        color_code: string;
        ligne: number;
        ordered_pieces: number;
        ordered_gg?: number;
        produced_pieces: number;
        produced_gg?: number;
        delivered_pieces: number;
        delivered_gg?: number;
        extra_stock_pieces: number;
        extra_stock_gg?: number;
        defect_pieces: number;
        defect_gg?: number;
        defect_rate_percent: number;
        status: string;
    }>;
    scrapRecords: Array<{
        id: number;
        scrap_number: string;
        production_order?: { production_order_number: string };
        production_job?: { job_card_number: string; operation_code: string };
        stage: string;
        scrap_type: string;
        quantity_pieces: number;
        wastage_percentage: number;
        reason: string;
        recorded_by?: { name: string };
        created_at: string;
    }>;
    customers?: Array<{ id: number; company_name: string; buyer_code: string }>;
    recentDocs?: {
        challan_id?: number | null;
        challan_number?: string | null;
        invoice_id?: number | null;
        invoice_number?: string | null;
    };
}>();

const activeTab = ref<'orders' | 'lots' | 'scraps'>('orders');
const orderSearch = ref('');
const onlyExtraStock = ref(false);
const search = ref(props.filters.search ?? '');
const excess = ref(props.filters.excess ?? false);
const number = (value: number) => new Intl.NumberFormat('en-US').format(value ?? 0);

const extraStockCount = computed(() => props.orderStockSummary.filter((item) => item.extra_stock_pieces > 0).length);

// Modal state for Selling / Issuing extra stock
const isIssueModalOpen = ref(false);
const activeLot = ref<any>(null);

const issueForm = useForm({
    finished_good_lot_id: null as number | null,
    quantity_pieces: 0,
    issue_type: 'outside_sale' as 'outside_sale' | 'buyer_reorder' | 'sample_issue' | 'adjustment',
    customer_id: null as number | null,
    party_name: '',
    unit_price_per_gg: 0,
    currency: 'BDT',
    generate_documents: true,
    vehicle_number: '',
    driver_name: '',
    driver_phone: '',
    total_cartons: 1,
    notes: '',
});

const openIssueModalForOrder = (item: any) => {
    let lot = props.lots?.data?.find((l: any) => l.id === item.lot_id) ||
              props.lots?.data?.find((l: any) => l.sales_order_item?.id === item.item_id);

    if (!lot) {
        lot = {
            id: item.lot_id,
            lot_number: item.lot_number ?? `ORDER-${item.order_number}`,
            sales_order_item: {
                button_style_code: item.style_code,
                color_code: item.color_code,
                ligne: item.ligne,
            },
            excess_free_stock_pieces: item.extra_stock_pieces,
        };
    }

    openIssueModal(lot, item.extra_stock_pieces, item);
};

const openIssueModal = (lot: any, maxPieces?: number, sourceItem?: any) => {
    const availablePcs = maxPieces ?? lot.excess_free_stock_pieces ?? lot.available_pieces ?? 0;
    activeLot.value = {
        ...lot,
        available_pieces: availablePcs,
        style_code: lot.sales_order_item?.button_style_code ?? sourceItem?.style_code ?? 'Button',
        color_code: lot.sales_order_item?.color_code ?? sourceItem?.color_code ?? '',
        ligne: lot.sales_order_item?.ligne ?? sourceItem?.ligne ?? '',
    };

    issueForm.finished_good_lot_id = lot.id;
    issueForm.quantity_pieces = availablePcs;
    issueForm.issue_type = 'outside_sale';
    issueForm.customer_id = null;
    issueForm.party_name = '';
    issueForm.unit_price_per_gg = 0;
    issueForm.currency = 'BDT';
    issueForm.generate_documents = true;
    issueForm.vehicle_number = '';
    issueForm.driver_name = '';
    issueForm.driver_phone = '';
    issueForm.total_cartons = 1;
    issueForm.notes = '';
    isIssueModalOpen.value = true;
};

const closeIssueModal = () => {
    isIssueModalOpen.value = false;
    activeLot.value = null;
    issueForm.reset();
};

const submitIssue = () => {
    issueForm.post(route('finished-goods.issue'), {
        preserveScroll: true,
        onSuccess: () => {
            closeIssueModal();
        },
    });
};

const submitLotSearch = () =>
    router.get(
        route('finished-goods.index'),
        { search: search.value, excess: excess.value ? 1 : undefined },
        { preserveState: true, replace: true }
    );

const filteredOrderSummary = computed(() => {
    let list = props.orderStockSummary;
    if (onlyExtraStock.value) {
        list = list.filter((item) => item.extra_stock_pieces > 0);
    }
    const q = orderSearch.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter(
        (row) =>
            row.order_number.toLowerCase().includes(q) ||
            (row.customer ?? '').toLowerCase().includes(q) ||
            row.style_code.toLowerCase().includes(q)
    );
});
</script>

<template>
    <Head title="Finished Goods & Extra Stock" />
    <ErpLayout title="Finished Goods & Extra Stock">
        <PageHeader
            title="Finished Goods, Extra Stock & Defects Ledger"
            subtitle="Live tracking of produced finished goods, buyer deliveries, remaining extra warehouse stock, and manufacturing defect pieces."
        >
            <template #actions>
                <div class="flex items-center gap-2">
                    <Link :href="route('challans.create')" class="btn-primary px-3.5 py-2 text-xs font-semibold text-white">
                        + Make Delivery Challan
                    </Link>
                </div>
            </template>
        </PageHeader>

        <!-- RECENT GENERATED CHALLAN & INVOICE BANNER -->
        <div v-if="recentDocs?.challan_id && recentDocs?.invoice_id" class="mb-5 rounded-2xl border-2 border-emerald-500 bg-emerald-50/90 p-4 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="rounded-xl bg-emerald-600 p-2 text-white shadow-sm">
                        <CheckCircle2 class="h-6 w-6" />
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-emerald-950">
                            🎉 অতিরিক্ত স্টক ডেলিভারি চালান ও সেলস ইনভয়েস সফলভাবে তৈরি হয়েছে!
                        </h3>
                        <p class="text-xs text-emerald-800">
                            ডেলিভারি চালান নং <strong class="font-mono font-bold">{{ recentDocs.challan_number }}</strong> (গেইট পাস) এবং কমার্শিয়াল ইনভয়েস নং <strong class="font-mono font-bold">{{ recentDocs.invoice_number }}</strong> প্রস্তুত। একাউন্টস লেজারে স্বয়ংক্রিয় এন্ট্রি হয়ে গেছে।
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a
                        :href="route('challans.print', recentDocs.challan_id)"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-600 bg-white px-3.5 py-2 text-xs font-bold text-emerald-800 shadow-sm hover:bg-emerald-100"
                    >
                        <Printer class="h-4 w-4 text-emerald-700" />
                        Print Delivery Challan
                    </a>
                    <a
                        :href="route('invoices.print', recentDocs.invoice_id)"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-800"
                    >
                        <Receipt class="h-4 w-4" />
                        Print Sales Invoice
                    </a>
                </div>
            </div>
        </div>

        <!-- TOP METRICS SUMMARY -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <StatCard
                label="Total Produced (FG)"
                :value="`${number(totals.produced)} pcs`"
                :hint="`≈ ${(totals.produced_gg ?? (totals.produced / 1728)).toFixed(2)} GG (Great Gross)`"
                :icon="Factory"
            />
            <StatCard
                label="Delivered to Buyers"
                :value="`${number(totals.delivered)} pcs`"
                :hint="`≈ ${(totals.delivered_gg ?? (totals.delivered / 1728)).toFixed(2)} GG dispatched`"
                tone="warning"
                :icon="Truck"
            />
            <StatCard
                label="Leftover Extra Stock"
                :value="`+${number(totals.free_excess)} pcs`"
                :hint="`≈ +${(totals.free_excess_gg ?? (totals.free_excess / 1728)).toFixed(2)} GG free in store`"
                tone="success"
                :icon="Boxes"
            />
            <StatCard
                label="Manufacturing Defects"
                :value="`${number(totals.total_defects)} pcs`"
                :hint="`≈ ${(totals.total_defects_gg ?? (totals.total_defects / 1728)).toFixed(2)} GG scrap`"
                tone="danger"
                :icon="ShieldAlert"
            />
        </div>

        <!-- NAVIGATION TABS -->
        <div class="mt-6 flex flex-wrap items-center gap-2 border-b border-slate-200 pb-2">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition"
                :class="activeTab === 'orders' ? 'bg-brand-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                @click="activeTab = 'orders'"
            >
                <Boxes class="h-4 w-4" />
                Order-wise Extra Stock &amp; Defects
                <span class="ml-1 rounded-full px-2 py-0.5 text-[10px]" :class="activeTab === 'orders' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">
                    {{ orderStockSummary.length }}
                </span>
            </button>

            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition"
                :class="activeTab === 'lots' ? 'bg-brand-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                @click="activeTab = 'lots'"
            >
                <Layers class="h-4 w-4" />
                Warehouse Lots Ledger
                <span class="ml-1 rounded-full px-2 py-0.5 text-[10px]" :class="activeTab === 'lots' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">
                    {{ lots.total ?? lots.data.length }}
                </span>
            </button>

            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition"
                :class="activeTab === 'scraps' ? 'bg-brand-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                @click="activeTab = 'scraps'"
            >
                <ShieldAlert class="h-4 w-4" />
                Defects &amp; Scrap Records
                <span class="ml-1 rounded-full px-2 py-0.5 text-[10px]" :class="activeTab === 'scraps' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700'">
                    {{ scrapRecords.length }}
                </span>
            </button>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 1: ORDER-WISE EXTRA STOCK & DEFECTS SUMMARY -->
        <!-- ========================================================================= -->
        <div v-if="activeTab === 'orders'" class="mt-4 space-y-4">
            <div class="erp-toolbar">
                <div class="relative w-full max-w-sm">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="orderSearch"
                        type="text"
                        placeholder="Filter by order number, buyer or style…"
                        class="w-full erp-input pl-9 text-sm"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition shadow-sm"
                        :class="onlyExtraStock ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                        @click="onlyExtraStock = !onlyExtraStock"
                    >
                        <Sparkles class="h-3.5 w-3.5 text-emerald-600" />
                        Only Items with Extra Ready Stock
                        <span class="rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">
                            {{ extraStockCount }}
                        </span>
                    </button>
                </div>
                <div class="text-xs text-slate-500 ml-auto">
                    Showing <strong class="text-slate-800">{{ filteredOrderSummary.length }}</strong> order item(s)
                </div>
            </div>

            <div class="erp-panel overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Order &amp; Buyer</th>
                                <th class="px-4 py-3">Button Style &amp; Spec</th>
                                <th class="px-4 py-3 text-right">Ordered</th>
                                <th class="px-4 py-3 text-right">Produced (FG)</th>
                                <th class="px-4 py-3 text-right">Delivered (Challan)</th>
                                <th class="px-4 py-3 text-right bg-emerald-50/60 text-emerald-800">Extra Stock Left</th>
                                <th class="px-4 py-3 text-right bg-rose-50/60 text-rose-800">Total Defects</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in filteredOrderSummary" :key="`${item.order_id}-${item.item_id}`" class="hover:bg-slate-50">
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-900">{{ item.order_number }}</p>
                                    <p class="text-xs text-slate-500">{{ item.customer }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-slate-800">{{ item.style_code }}</p>
                                    <p class="text-xs text-slate-400">{{ item.color_code }} · {{ item.ligne }}L</p>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono">
                                    <p class="font-medium text-slate-700">{{ number(item.ordered_pieces) }} pcs</p>
                                    <p class="text-[11px] text-slate-400">≈ {{ item.ordered_gg ?? (item.ordered_pieces / 1728).toFixed(2) }} GG</p>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono">
                                    <p class="font-semibold text-slate-900">{{ number(item.produced_pieces) }} pcs</p>
                                    <p class="text-[11px] text-slate-400">≈ {{ item.produced_gg ?? (item.produced_pieces / 1728).toFixed(2) }} GG</p>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono">
                                    <p class="font-semibold text-indigo-600">{{ number(item.delivered_pieces) }} pcs</p>
                                    <p class="text-[11px] text-indigo-400">≈ {{ item.delivered_gg ?? (item.delivered_pieces / 1728).toFixed(2) }} GG</p>
                                </td>
                                <!-- EXTRA STOCK REMAINING -->
                                <td class="px-4 py-3.5 text-right bg-emerald-50/40 font-mono">
                                    <span
                                        v-if="item.extra_stock_pieces > 0"
                                        class="inline-flex flex-col items-end rounded-lg bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-900 shadow-sm"
                                    >
                                        <span>+{{ number(item.extra_stock_pieces) }} pcs</span>
                                        <span class="text-[10px] font-semibold text-emerald-700">≈ +{{ item.extra_stock_gg ?? (item.extra_stock_pieces / 1728).toFixed(2) }} GG</span>
                                    </span>
                                    <span v-else class="text-slate-400 text-xs font-normal">0 pcs</span>
                                </td>
                                <!-- TOTAL DEFECT PIECES -->
                                <td class="px-4 py-3.5 text-right bg-rose-50/40 font-mono">
                                    <span
                                        v-if="item.defect_pieces > 0"
                                        class="inline-flex flex-col items-end rounded-lg bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-900 shadow-sm"
                                    >
                                        <span>{{ number(item.defect_pieces) }} pcs</span>
                                        <span class="text-[10px] font-semibold text-rose-700">
                                            ≈ {{ item.defect_gg ?? (item.defect_pieces / 1728).toFixed(2) }} GG ({{ item.defect_rate_percent }}%)
                                        </span>
                                    </span>
                                    <span v-else class="text-slate-400 text-xs font-normal">0 pcs</span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <StatusBadge :status="item.status" />
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <button
                                            v-if="item.extra_stock_pieces > 0 && item.lot_id"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-bold text-emerald-800 hover:bg-emerald-100 shadow-sm"
                                            @click="openIssueModalForOrder(item)"
                                        >
                                            <Sparkles class="h-2.5 w-2.5 text-emerald-600" /> Sell / Issue Extra
                                        </button>
                                        <Link
                                            :href="route('sales-orders.show', item.order_id)"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-800"
                                        >
                                            <Eye class="h-3 w-3" /> Order
                                        </Link>
                                        <Link
                                            v-if="item.produced_pieces > item.delivered_pieces"
                                            :href="route('challans.create', { sales_order_id: item.order_id })"
                                            class="inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-700"
                                        >
                                            <Truck class="h-2.5 w-2.5" /> Make Challan
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!filteredOrderSummary.length">
                                <td colspan="9" class="px-4 py-12 text-center text-sm text-slate-400">
                                    No orders found matching the filter criteria.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 2: WAREHOUSE FINISHED GOODS LOTS LEDGER -->
        <!-- ========================================================================= -->
        <div v-else-if="activeTab === 'lots'" class="mt-4 space-y-4">
            <div class="erp-toolbar">
                <div class="relative w-full max-w-sm">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search lot number or style…"
                        class="w-full erp-input pl-9 text-sm"
                        @keyup.enter="submitLotSearch"
                    />
                </div>
                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                    <input
                        v-model="excess"
                        type="checkbox"
                        class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                        @change="submitLotSearch"
                    />
                    Only lots with excess stock
                </label>
                <button class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700" @click="submitLotSearch">
                    Search
                </button>
            </div>

            <div class="erp-panel">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Lot Number</th>
                                <th class="px-4 py-3">Style Spec</th>
                                <th class="px-4 py-3">Production Order</th>
                                <th class="px-4 py-3">Warehouse</th>
                                <th class="px-4 py-3 text-right">Produced</th>
                                <th class="px-4 py-3 text-right">Order Allocated</th>
                                <th class="px-4 py-3 text-right">Available</th>
                                <th class="px-4 py-3 text-right text-emerald-600 font-bold">Excess Stock</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="lot in lots.data" :key="lot.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-bold text-slate-800">{{ lot.lot_number }}</td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ lot.sales_order_item?.button_style_code }} · {{ lot.sales_order_item?.color_code }} · {{ lot.sales_order_item?.ligne }}L
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">{{ lot.production_order?.production_order_number ?? '—' }}</td>
                                <td class="px-4 py-3">{{ lot.warehouse?.code ?? '—' }}</td>
                                <td class="px-4 py-3 text-right font-mono">
                                    <p class="font-medium text-slate-900">{{ number(lot.total_pieces_produced) }}</p>
                                    <p class="text-[11px] text-slate-400">≈ {{ (Number(lot.total_pieces_produced) / 1728).toFixed(2) }} GG</p>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-500">
                                    <p>{{ number(lot.order_allocated_pieces) }}</p>
                                    <p class="text-[11px] text-slate-400">≈ {{ (Number(lot.order_allocated_pieces) / 1728).toFixed(2) }} GG</p>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-medium text-emerald-600">
                                    <p>{{ number(lot.available_pieces) }}</p>
                                    <p class="text-[11px] text-emerald-600">≈ {{ (Number(lot.available_pieces) / 1728).toFixed(2) }} GG</p>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">
                                    <p>+{{ number(lot.excess_free_stock_pieces) }}</p>
                                    <p class="text-[11px] text-emerald-600">≈ +{{ (Number(lot.excess_free_stock_pieces) / 1728).toFixed(2) }} GG</p>
                                </td>
                                <td class="px-4 py-3"><StatusBadge :status="lot.status" /></td>
                                <td class="px-4 py-3 text-right">
                                    <button
                                        v-if="lot.excess_free_stock_pieces > 0 || lot.available_pieces > 0"
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-xs font-bold text-emerald-800 hover:bg-emerald-100 shadow-sm"
                                        @click="openIssueModal(lot)"
                                    >
                                        <Sparkles class="h-3 w-3 text-emerald-600" /> Sell / Issue Extra
                                    </button>
                                    <span v-else class="text-xs text-slate-400">—</span>
                                </td>
                            </tr>
                            <tr v-if="!lots.data.length">
                                <td colspan="10" class="px-4 py-10 text-center text-sm text-slate-400">No finished-good lots found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <Pagination :links="lots.links" :from="lots.from" :to="lots.to" :total="lots.total" />
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 3: MANUFACTURING DEFECT & SCRAP LOGS -->
        <!-- ========================================================================= -->
        <div v-else-if="activeTab === 'scraps'" class="mt-4 space-y-4">
            <div class="erp-panel overflow-hidden">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-800">Manufacturing Defect &amp; Scrap Records</h2>
                    <p class="text-[11px] text-slate-400">Automated waste and defect reconciliation generated during factory job execution.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Scrap ID</th>
                                <th class="px-4 py-3">Order / Job Card</th>
                                <th class="px-4 py-3">Stage</th>
                                <th class="px-4 py-3 text-right">Defect Pieces</th>
                                <th class="px-4 py-3 text-right">Wastage %</th>
                                <th class="px-4 py-3">Reason / Details</th>
                                <th class="px-4 py-3">Recorded By</th>
                                <th class="px-4 py-3">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="scrap in scrapRecords" :key="scrap.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono font-bold text-slate-800">{{ scrap.scrap_number }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800">{{ scrap.production_order?.production_order_number ?? '—' }}</p>
                                    <p class="text-xs text-slate-400">{{ scrap.production_job?.job_card_number ?? '' }} ({{ (scrap.production_job?.operation_code ?? '').replace(/_/g, ' ') }})</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
                                        {{ (scrap.stage ?? '').replace('STAGE_', '').replace(/_/g, ' ') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold text-rose-600">
                                    {{ number(scrap.quantity_pieces) }} pcs
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-slate-600">
                                    {{ Number(scrap.wastage_percentage).toFixed(1) }}%
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    {{ scrap.reason ?? 'Auto-recorded during job output posting' }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">
                                    {{ scrap.recorded_by?.name ?? 'System' }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-400">
                                    {{ scrap.created_at }}
                                </td>
                            </tr>
                            <tr v-if="!scrapRecords.length">
                                <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-400">
                                    No defect or scrap records logged yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- SELL / ISSUE EXTRA READY STOCK MODAL -->
        <!-- ========================================================================= -->
        <Teleport to="body">
            <div
                v-if="isIssueModalOpen && activeLot"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/60 p-2 sm:p-4 backdrop-blur-sm overflow-y-auto"
                @click.self="closeIssueModal"
            >
                <div
                    class="relative w-full max-w-2xl my-auto flex flex-col max-h-[85vh] sm:max-h-[88vh] min-h-0 rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150"
                >
                    <!-- MODAL HEADER -->
                    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-5 py-3 sm:px-6 sm:py-3.5 shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="rounded-xl bg-emerald-100 p-2 text-emerald-700 shadow-sm">
                                <Sparkles class="h-5 w-5" />
                            </div>
                            <div>
                                <h3 class="text-sm sm:text-base font-bold text-slate-900">Sell / Issue Ready Extra Stock</h3>
                                <p class="text-[11px] sm:text-xs text-slate-500">অতিরিক্ত বোতাম বিক্রয়, চালান ও ইনভয়েস তৈরি এবং স্টক মাইনাস করুন</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="text-slate-400 hover:text-slate-600 rounded-lg p-1.5 hover:bg-slate-200/70 transition"
                            @click="closeIssueModal"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- MODAL FORM -->
                    <form
                        class="flex flex-col flex-1 min-h-0 overflow-hidden"
                        @submit.prevent="submitIssue"
                    >
                        <!-- SCROLLABLE BODY (Constrained with explicit max-height and flex-1 min-h-0) -->
                        <div
                            class="p-4 sm:p-5 space-y-4 overflow-y-auto flex-1 min-h-0 overscroll-contain"
                            style="max-height: calc(85vh - 130px);"
                        >
                            <!-- LOT & PRODUCT INFO BANNER -->
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-xs text-slate-700">
                                <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
                                    <span class="font-bold text-slate-900 text-sm">
                                        {{ activeLot.style_code }} ({{ activeLot.color_code }} · {{ activeLot.ligne }}L)
                                    </span>
                                    <span class="font-mono bg-white border border-emerald-200 rounded px-2.5 py-0.5 text-emerald-800 font-bold shadow-xs">
                                        {{ activeLot.lot_number }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center text-slate-600 pt-1.5 border-t border-emerald-200/60">
                                    <span>Available Ready Extra Stock in Warehouse:</span>
                                    <strong class="text-emerald-800 font-mono text-sm">
                                        +{{ number(activeLot.available_pieces) }} pcs ({{ (activeLot.available_pieces / 1728).toFixed(4) }} GG)
                                    </strong>
                                </div>
                            </div>

                            <!-- 2-COLUMN MAIN INPUTS -->
                            <div class="grid gap-3.5 sm:grid-cols-2">
                                <!-- ISSUE PURPOSE -->
                                <div>
                                    <label class="text-xs font-semibold text-slate-700 block mb-1">Issue Purpose / উদ্দেশ্য *</label>
                                    <select v-model="issueForm.issue_type" class="w-full erp-input text-xs font-semibold">
                                        <option value="outside_sale">🛍️ Direct Outside / Cash Sale (লোকাল মার্কেটে নগদ বিক্রি)</option>
                                        <option value="buyer_reorder">📦 Buyer Re-order Dispatch (বায়ারের বাড়তি/নতুন অর্ডারে ডেলিভারি)</option>
                                        <option value="sample_issue">🎨 Sample / Marketing Issue (মার্কেটিং বা স্যাম্পল কাজে ইস্যু)</option>
                                        <option value="adjustment">⚖️ Warehouse Stock Adjustment (স্টক সমন্বয় / রাইট-অফ)</option>
                                    </select>
                                </div>

                                <!-- BUYER / PARTY NAME -->
                                <div>
                                    <label class="text-xs font-semibold text-slate-700 block mb-1">
                                        Party / Buyer Name (ক্রেতা বা প্রতিষ্ঠানের নাম)
                                    </label>
                                    <input
                                        v-model="issueForm.party_name"
                                        type="text"
                                        placeholder="e.g. Rahim Enterprise, Chawkbazar..."
                                        class="w-full erp-input text-xs"
                                    />
                                    <div v-if="customers?.length" class="flex flex-wrap gap-1 mt-1.5 text-[11px]">
                                        <span class="text-slate-400">Quick select:</span>
                                        <button
                                            v-for="c in customers.slice(0, 3)"
                                            :key="c.id"
                                            type="button"
                                            class="rounded bg-slate-100 hover:bg-slate-200 px-1.5 py-0.5 text-slate-700 transition"
                                            @click="issueForm.party_name = c.company_name"
                                        >
                                            {{ c.company_name }}
                                        </button>
                                    </div>
                                </div>

                                <!-- QUANTITY INPUT -->
                                <div>
                                    <div class="flex justify-between items-center mb-1">
                                        <label class="text-xs font-semibold text-slate-700">Pieces to Issue *</label>
                                        <button
                                            type="button"
                                            class="text-[11px] text-brand-600 hover:underline font-bold"
                                            @click="issueForm.quantity_pieces = activeLot.available_pieces"
                                        >
                                            All ({{ number(activeLot.available_pieces) }})
                                        </button>
                                    </div>
                                    <input
                                        v-model.number="issueForm.quantity_pieces"
                                        type="number"
                                        min="1"
                                        :max="activeLot.available_pieces"
                                        class="w-full erp-input text-xs font-mono font-bold"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-500">
                                        ≈ {{ (Number(issueForm.quantity_pieces || 0) / 1728).toFixed(4) }} GG (Great Gross)
                                    </p>
                                </div>

                                <!-- PRICE PER GG -->
                                <div>
                                    <label class="text-xs font-semibold text-slate-700 block mb-1">
                                        Sale Price / GG (BDT)
                                    </label>
                                    <input
                                        v-model.number="issueForm.unit_price_per_gg"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        placeholder="e.g. 150"
                                        class="w-full erp-input text-xs font-mono"
                                    />
                                    <p v-if="issueForm.unit_price_per_gg > 0" class="mt-1 text-[11px] text-emerald-700 font-bold">
                                        Total Value: {{ (Number(issueForm.unit_price_per_gg) * (Number(issueForm.quantity_pieces || 0) / 1728)).toFixed(2) }} BDT
                                    </p>
                                    <p v-else class="mt-1 text-[11px] text-slate-400">
                                        Leave 0 if internal issue or sample
                                    </p>
                                </div>
                            </div>

                            <!-- AUTO GENERATE CHALLAN & INVOICE CARD -->
                            <div v-if="issueForm.issue_type === 'outside_sale' || issueForm.issue_type === 'buyer_reorder'" class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-4 space-y-3">
                                <label class="flex cursor-pointer items-center gap-2.5 text-xs font-bold text-indigo-950">
                                    <input
                                        v-model="issueForm.generate_documents"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    অফিশিয়াল ডেলিভারি চালান (Gate Pass) ও সেলস ইনভয়েস তৈরি করুন
                                </label>
                                <p class="text-[11px] text-indigo-800 leading-relaxed">
                                    এটি চালু রাখলে সিকিউরিটি গেইট পাসের জন্য প্রিন্টেবল ডেলিভারি চালান তৈরি হবে এবং একাউন্টস লেজারে স্বয়ংক্রিয় সেলস ইনভয়েস ও জার্নাল এন্ট্রি পোস্ট হবে।
                                </p>

                                <!-- TRANSPORT & DISPATCH DETAILS (2 CLEAN COLUMNS) -->
                                <div v-if="issueForm.generate_documents" class="grid gap-3 grid-cols-1 sm:grid-cols-2 pt-3 border-t border-indigo-200/80">
                                <div>
                                    <label class="text-[11px] font-semibold text-slate-700 block mb-1">Vehicle No (গাড়ির নম্বর)</label>
                                    <input v-model="issueForm.vehicle_number" placeholder="e.g. DHAKA-METRO-11-2233" class="w-full erp-input text-xs" />
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-slate-700 block mb-1">Driver Name (ড্রাইভারের নাম)</label>
                                    <input v-model="issueForm.driver_name" placeholder="e.g. Md. Karim" class="w-full erp-input text-xs" />
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-slate-700 block mb-1">Driver Phone (মোবাইল নম্বর)</label>
                                    <input v-model="issueForm.driver_phone" placeholder="e.g. 01819-000000" class="w-full erp-input text-xs" />
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-slate-700 block mb-1">Total Cartons (মোট কার্টন সংখ্যা)</label>
                                    <input v-model.number="issueForm.total_cartons" type="number" min="1" class="w-full erp-input text-xs font-bold font-mono" />
                                </div>
                                </div>
                            </div>

                            <!-- REMARKS -->
                            <div>
                                <label class="text-xs font-semibold text-slate-700 block mb-1">Notes / Remarks</label>
                                <input
                                    v-model="issueForm.notes"
                                    placeholder="e.g. Cash received at store, gate pass #102..."
                                    class="w-full erp-input text-xs"
                                />
                            </div>
                        </div>

                        <!-- MODAL FOOTER (FIXED, PINNED & ALWAYS VISIBLE) -->
                        <div
                            class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-100/95 px-4 py-3 sm:px-6 sm:py-3.5 shrink-0 z-10 shadow-[0_-4px_12px_rgba(0,0,0,0.06)]"
                        >
                            <div class="text-xs text-slate-700">
                                Total to Deduct: <strong class="text-slate-900 font-mono text-sm">{{ number(issueForm.quantity_pieces) }} pcs</strong>
                                <span class="text-slate-500 font-mono"> ({{ (Number(issueForm.quantity_pieces || 0) / 1728).toFixed(2) }} GG)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 active:scale-95 shadow-sm transition"
                                    @click="closeIssueModal"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    :disabled="issueForm.processing || issueForm.quantity_pieces <= 0 || issueForm.quantity_pieces > activeLot.available_pieces"
                                    class="rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white inline-flex items-center gap-1.5 px-4 py-2 sm:px-5 sm:py-2 text-xs font-bold shadow-md hover:shadow-lg disabled:opacity-50 disabled:pointer-events-none transition cursor-pointer"
                                >
                                    <CheckCircle2 class="h-4 w-4" />
                                    <span v-if="issueForm.processing">Deducting...</span>
                                    <span v-else>Confirm Issue &amp; Deduct Stock</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </ErpLayout>
</template>
