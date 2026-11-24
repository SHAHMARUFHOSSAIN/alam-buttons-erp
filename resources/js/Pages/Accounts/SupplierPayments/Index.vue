<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import Pagination from '@/Components/Ui/Pagination.vue';
import { Plus, Search, Banknote, ArrowUpRight, CreditCard } from 'lucide-vue-next';

const props = defineProps<{
    payments: any;
    totalPaid: number;
    suppliers: Array<{ id: number; company_name: string; code: string }>;
    baseCurrency: string;
    filters: {
        search?: string;
        supplier_id?: number | string;
        method?: string;
        from_date?: string;
        to_date?: string;
    };
}>();

const search = ref(props.filters.search ?? '');
const supplierId = ref(props.filters.supplier_id ?? '');
const method = ref(props.filters.method ?? '');

const filter = () => {
    router.get(
        route('supplier-payments.index'),
        {
            search: search.value || undefined,
            supplier_id: supplierId.value || undefined,
            method: method.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const reset = () => {
    search.value = '';
    supplierId.value = '';
    method.value = '';
    router.get(route('supplier-payments.index'));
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
</script>

<template>
    <Head title="Supplier Payments" />

    <ErpLayout title="Supplier Payments">
        <PageHeader
            title="Supplier Payments (Disbursements)"
            subtitle="Track outgoing payments to suppliers, bank accounts, and invoice allocations."
        >
            <template #actions>
                <div class="flex items-center gap-2">
                    <Link
                        :href="route('supplier-bills.index')"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Supplier Bills (AP)
                    </Link>
                    <Link
                        :href="route('supplier-payments.create')"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                    >
                        <Plus class="h-4 w-4" />
                        Record Supplier Payment
                    </Link>
                </div>
            </template>
        </PageHeader>

        <!-- KPI Metrics -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
            <StatCard label="Total Disbursed to Suppliers" :value="money(totalPaid)" tone="success" />
            <StatCard label="Total Payments Recorded" :value="payments.total ?? 0" tone="default" />
        </div>

        <!-- Filters Bar -->
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs mb-5">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div class="relative">
                    <Search class="absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Search payment # or ref..."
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
                    v-model="method"
                    class="rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                    @change="filter"
                >
                    <option value="">All Payment Methods</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="cheque">Cheque</option>
                    <option value="cash">Cash</option>
                    <option value="mobile_banking">Mobile Banking (bKash/Nagad)</option>
                    <option value="other">Other</option>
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
                            <th class="px-4 py-3">Payment #</th>
                            <th class="px-4 py-3">Supplier</th>
                            <th class="px-4 py-3">Payment Date</th>
                            <th class="px-4 py-3">Method & Account</th>
                            <th class="px-4 py-3">Reference #</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3">Allocated Bills</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-normal text-slate-700">
                        <tr
                            v-for="p in payments.data"
                            :key="p.id"
                            class="hover:bg-slate-50/70 transition"
                        >
                            <td class="px-4 py-3 font-semibold text-emerald-700 whitespace-nowrap">
                                <Link
                                    :href="route('supplier-payments.show', p.id)"
                                    class="hover:underline flex items-center gap-1"
                                >
                                    {{ p.payment_number }}
                                </Link>
                            </td>

                            <td class="px-4 py-3 font-medium text-slate-800">
                                {{ p.supplier?.company_name }}
                                <span class="text-[10px] text-slate-400 font-mono block">{{ p.supplier?.code }}</span>
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap text-slate-700">
                                {{ p.payment_date }}
                            </td>

                            <td class="px-4 py-3 whitespace-nowrap capitalize">
                                <span class="font-medium text-slate-800">{{ p.method.replace(/_/g, ' ') }}</span>
                                <span v-if="p.bank_account" class="block text-[11px] text-slate-400">
                                    {{ p.bank_account.bank_name }} ({{ p.bank_account.account_number }})
                                </span>
                            </td>

                            <td class="px-4 py-3 text-slate-600 font-mono text-[11px]">
                                {{ p.reference_number || '—' }}
                            </td>

                            <td class="px-4 py-3 text-right font-bold text-slate-900 font-mono whitespace-nowrap">
                                {{ Number(p.amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ p.currency }}
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="alloc in p.allocations"
                                        :key="alloc.id"
                                        class="inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-mono text-slate-700"
                                    >
                                        {{ alloc.bill?.bill_number }}
                                    </span>
                                    <span v-if="!p.allocations || p.allocations.length === 0" class="text-slate-400 text-[11px]">
                                        Unallocated
                                    </span>
                                </div>
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link
                                    :href="route('supplier-payments.show', p.id)"
                                    class="inline-flex items-center gap-1 rounded bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200 transition"
                                >
                                    View
                                    <ArrowUpRight class="h-3 w-3" />
                                </Link>
                            </td>
                        </tr>

                        <tr v-if="!payments.data || payments.data.length === 0">
                            <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                                <CreditCard class="mx-auto h-8 w-8 text-slate-300 mb-2" />
                                No supplier payments found. Click "Record Supplier Payment" to log one.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="payments.links" class="p-4 border-t border-slate-100">
                <Pagination :links="payments.links" />
            </div>
        </div>
    </ErpLayout>
</template>
