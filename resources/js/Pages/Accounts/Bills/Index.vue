<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';
import { Plus, Search, ShoppingCart, Filter, ArrowUpRight } from 'lucide-vue-next';

const props = defineProps<{
    bills: any;
    metrics: {
        total_billed: number;
        total_paid: number;
        total_outstanding: number;
        overdue_count: number;
    };
    categories: Record<string, string>;
    suppliers: Array<{ id: number; company_name: string; code: string }>;
    filters: {
        search?: string;
        status?: string;
        category?: string;
        supplier_id?: number | string;
        from_date?: string;
        to_date?: string;
    };
    baseCurrency: string;
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const category = ref(props.filters.category ?? '');
const supplierId = ref(props.filters.supplier_id ?? '');

const filter = () => {
    router.get(
        route('supplier-bills.index'),
        {
            search: search.value || undefined,
            status: status.value || undefined,
            category: category.value || undefined,
            supplier_id: supplierId.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const reset = () => {
    search.value = '';
    status.value = '';
    category.value = '';
    supplierId.value = '';
    router.get(route('supplier-bills.index'));
};

const money = (val: number) => {
    return (
        new Intl.NumberFormat('en-BD', {
            maximumFractionDigits: 2,
            minimumFractionDigits: 2,
        }).format(val || 0) +
        ' ' +
        props.baseCurrency
    );
};

const statusTone = (st: string) => {
    switch (st) {
        case 'paid':
            return 'success';
        case 'partially_paid':
            return 'warning';
        case 'posted':
            return 'info';
        case 'void':
            return 'danger';
        default:
            return 'neutral';
    }
};
</script>

<template>
    <Head title="Supplier Bills (AP)" />

    <ErpLayout title="Supplier Bills">
        <PageHeader
            title="Supplier Bills & Procurement (AP)"
            subtitle="Track raw materials, chemicals, spare parts invoices, payments, and general ledger postings."
        >
            <template #actions>
                <div class="flex items-center gap-2">
                    <Link
                        :href="route('supplier-payments.index')"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Supplier Payments
                    </Link>
                    <Link
                        :href="route('supplier-bills.create')"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                    >
                        <Plus class="h-4 w-4" />
                        New Supplier Bill
                    </Link>
                </div>
            </template>
        </PageHeader>

        <!-- KPI Metrics -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <StatCard label="Total Billed" :value="money(metrics.total_billed)" tone="default" />
            <StatCard label="Total Paid" :value="money(metrics.total_paid)" tone="success" />
            <StatCard label="Outstanding Payables" :value="money(metrics.total_outstanding)" tone="warning" />
            <StatCard label="Overdue Invoices" :value="metrics.overdue_count" tone="danger" />
        </div>

        <!-- Filters Bar -->
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs mb-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="relative">
                    <Search class="absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search bill # or memo..."
                        class="w-full rounded-lg border border-slate-200 pl-9 pr-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                        @keyup.enter="filter"
                    />
                </div>

                <select
                    v-model="supplierId"
                    class="rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                    @change="filter"
                >
                    <option value="">All Suppliers</option>
                    <option v-for="sup in suppliers" :key="sup.id" :value="sup.id">
                        {{ sup.company_name }} ({{ sup.code }})
                    </option>
                </select>

                <select
                    v-model="category"
                    class="rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                    @change="filter"
                >
                    <option value="">All Categories</option>
                    <option v-for="(label, key) in categories" :key="key" :value="key">
                        {{ label }}
                    </option>
                </select>

                <select
                    v-model="status"
                    class="rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                    @change="filter"
                >
                    <option value="">All Statuses</option>
                    <option value="posted">Posted (Unpaid)</option>
                    <option value="partially_paid">Partially Paid</option>
                    <option value="paid">Fully Paid</option>
                    <option value="void">Void</option>
                </select>

                <div class="flex items-center gap-2">
                    <button
                        @click="filter"
                        class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition"
                    >
                        Filter
                    </button>
                    <button
                        @click="reset"
                        class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 transition"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <!-- Table Panel -->
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/75 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="px-4 py-3">Bill Number</th>
                            <th class="px-4 py-3">Supplier</th>
                            <th class="px-4 py-3">Dates</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Paid</th>
                            <th class="px-4 py-3 text-right">Outstanding</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-normal text-slate-700">
                        <tr
                            v-for="b in bills.data"
                            :key="b.id"
                            class="hover:bg-slate-50/70 transition"
                        >
                            <td class="px-4 py-3 font-medium text-slate-900 whitespace-nowrap">
                                <Link
                                    :href="route('supplier-bills.show', b.id)"
                                    class="text-emerald-700 font-semibold hover:underline flex items-center gap-1"
                                >
                                    {{ b.bill_number }}
                                </Link>
                                <span v-if="b.supplier_invoice_no" class="text-[11px] text-slate-400 block">
                                    Ref: {{ b.supplier_invoice_no }}
                                </span>
                            </td>

                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-800 block">{{ b.supplier?.company_name }}</span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ b.supplier?.code }}</span>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="block text-slate-700">{{ b.bill_date }}</span>
                                <span class="text-[11px] text-slate-400">Due: {{ b.due_date }}</span>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-block rounded px-2 py-0.5 text-[10px] font-medium bg-slate-100 text-slate-700">
                                    {{ categories[b.category] || b.category }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right font-medium whitespace-nowrap">
                                {{ Number(b.total_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ b.currency }}
                            </td>

                            <td class="px-4 py-3 text-right text-emerald-600 font-medium whitespace-nowrap">
                                {{ Number(b.paid_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}
                            </td>

                            <td class="px-4 py-3 text-right font-bold whitespace-nowrap" :class="Number(b.outstanding_amount) > 0 ? 'text-amber-600' : 'text-slate-400'">
                                {{ Number(b.outstanding_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}
                            </td>

                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <StatusBadge :status="b.status" :tone="statusTone(b.status)" />
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('supplier-bills.show', b.id)"
                                    class="inline-flex items-center gap-1 rounded bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200 transition"
                                >
                                    View
                                    <ArrowUpRight class="h-3 w-3" />
                                </Link>
                            </td>
                        </tr>

                        <tr v-if="!bills.data || bills.data.length === 0">
                            <td colspan="9" class="px-4 py-12 text-center text-slate-400">
                                <ShoppingCart class="mx-auto h-8 w-8 text-slate-300 mb-2" />
                                No supplier bills recorded yet. Click "New Supplier Bill" to create one.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="bills.links" class="p-4 border-t border-slate-100">
                <Pagination :links="bills.links" />
            </div>
        </div>
    </ErpLayout>
</template>
