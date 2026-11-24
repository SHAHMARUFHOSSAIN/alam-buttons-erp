<script setup lang="ts">
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';
import { Search, RotateCcw, FileText, Printer, ArrowUpRight } from 'lucide-vue-next';

const props = defineProps<{
    invoices: any;
    filters: {
        status?: string;
        search?: string;
        from_date?: string;
        to_date?: string;
    };
    statuses: string[];
    totals: {
        outstanding: number;
        overdue: number;
        paid: number;
    };
    baseCurrency?: string;
}>();

const formFilters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    from_date: props.filters.from_date ?? '',
    to_date: props.filters.to_date ?? '',
});

const applyFilters = () => {
    router.get(
        route('invoices.index'),
        {
            search: formFilters.search || undefined,
            status: formFilters.status || undefined,
            from_date: formFilters.from_date || undefined,
            to_date: formFilters.to_date || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const resetFilters = () => {
    formFilters.search = '';
    formFilters.status = '';
    formFilters.from_date = '';
    formFilters.to_date = '';
    applyFilters();
};

const formatMoney = (val: number, currency?: string) => {
    const code = currency || props.baseCurrency || 'BDT';
    return `${Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${code}`;
};
</script>

<template>
    <Head title="Sales Invoices" />
    <ErpLayout title="Sales Invoices">
        <PageHeader
            eyebrow="Accounts & Finance · Receivables"
            title="Commercial Sales Invoices"
            subtitle="Receivables ledger with aging, customer allocation status and general ledger posting."
        >
            <template #actions>
                <div class="flex items-center gap-2">
                    <Link
                        :href="route('payments.create')"
                        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-xs"
                    >
                        Customer Receipt
                    </Link>
                    <Link
                        :href="route('payments.index')"
                        class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition shadow-xs"
                    >
                        Receipts History
                    </Link>
                </div>
            </template>
        </PageHeader>

        <!-- KPI Metrics -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <StatCard label="Total Outstanding" :value="formatMoney(totals.outstanding)" tone="warning" />
            <StatCard label="Overdue Invoices" :value="formatMoney(totals.overdue)" tone="danger" />
            <StatCard label="Collected / Paid" :value="formatMoney(totals.paid)" tone="success" />
        </div>

        <!-- Filter Toolbar -->
        <form class="erp-toolbar mb-6 flex flex-wrap items-center gap-3 bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-xs" @submit.prevent="applyFilters">
            <div class="relative flex-1 min-w-[220px]">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input
                    v-model="formFilters.search"
                    type="search"
                    placeholder="Search invoice #, customer name, or order #…"
                    class="w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                />
            </div>

            <select
                v-model="formFilters.status"
                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-700 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
            >
                <option value="">All statuses</option>
                <option v-for="item in statuses" :key="item" :value="item">{{ item.replace(/_/g, ' ') }}</option>
            </select>

            <div class="flex items-center gap-1.5">
                <input
                    v-model="formFilters.from_date"
                    type="date"
                    class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs text-slate-700 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                    title="From Date"
                />
                <span class="text-xs text-slate-400">to</span>
                <input
                    v-model="formFilters.to_date"
                    type="date"
                    class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs text-slate-700 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                    title="To Date"
                />
            </div>

            <button type="submit" class="btn-primary px-3.5 py-1.5 text-xs font-semibold">
                Filter
            </button>
            <button
                type="button"
                class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 flex items-center gap-1"
                @click="resetFilters"
            >
                <RotateCcw class="h-3.5 w-3.5" />
                Reset
            </button>
        </form>

        <!-- Invoices Table -->
        <div class="erp-panel bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Invoice</th>
                            <th class="px-4 py-3">Buyer / Customer</th>
                            <th class="px-4 py-3">Order / Challan</th>
                            <th class="px-4 py-3">Dates</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Paid</th>
                            <th class="px-4 py-3 text-right">Outstanding</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <tr v-for="invoice in invoices.data" :key="invoice.id" class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3">
                                <Link :href="route('invoices.show', invoice.id)" class="font-semibold text-slate-900 hover:text-emerald-600 font-mono">
                                    {{ invoice.invoice_number }}
                                </Link>
                                <span class="block text-[11px] text-slate-400 font-sans">{{ invoice.currency }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ invoice.customer?.company_name }}</p>
                                <p class="text-[11px] text-slate-400 font-mono">{{ invoice.customer?.buyer_code }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <p class="font-medium text-slate-700">{{ invoice.sales_order?.order_number || '—' }}</p>
                            </td>
                            <td class="px-4 py-3 text-[11px] text-slate-500">
                                <div><span class="text-slate-400">Issued:</span> {{ invoice.invoice_date }}</div>
                                <div><span class="text-slate-400">Due:</span> {{ invoice.due_date }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-medium text-slate-800 font-mono">
                                {{ formatMoney(invoice.total_amount, invoice.currency) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-emerald-600 font-medium">
                                {{ formatMoney(invoice.paid_amount, invoice.currency) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold" :class="Number(invoice.outstanding_amount) > 0 ? 'text-amber-600' : 'text-slate-400'">
                                {{ formatMoney(invoice.outstanding_amount, invoice.currency) }}
                            </td>
                            <td class="px-4 py-3">
                                <StatusBadge :status="invoice.status" />
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <Link
                                    :href="route('invoices.show', invoice.id)"
                                    class="inline-flex items-center gap-0.5 text-xs font-semibold text-emerald-600 hover:text-emerald-700"
                                >
                                    Open
                                </Link>
                                <a
                                    :href="route('invoices.print', invoice.id)"
                                    target="_blank"
                                    class="inline-flex items-center text-xs text-slate-400 hover:text-slate-700"
                                    title="Print Invoice"
                                >
                                    <Printer class="h-3.5 w-3.5" />
                                </a>
                            </td>
                        </tr>
                        <tr v-if="!invoices.data.length">
                            <td colspan="9" class="px-4 py-12 text-center text-sm text-slate-400">
                                <FileText class="mx-auto h-8 w-8 text-slate-300 mb-2" />
                                No sales invoices found matching your filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-t border-slate-100">
                <Pagination :links="invoices.links" :from="invoices.from" :to="invoices.to" :total="invoices.total" />
            </div>
        </div>
    </ErpLayout>
</template>
