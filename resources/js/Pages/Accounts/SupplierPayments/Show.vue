<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import { ArrowLeft, BookOpen, Building2, Calendar, CreditCard, ArrowUpRight } from 'lucide-vue-next';

interface Allocation {
    id: number;
    amount_allocated: number;
    bill?: {
        id: number;
        bill_number: string;
        bill_date: string;
        total_amount: number;
        currency: string;
    };
}

const props = defineProps<{
    payment: {
        id: number;
        payment_number: string;
        payment_date: string;
        amount: number;
        currency: string;
        method: string;
        reference_number?: string;
        notes?: string;
        supplier?: { id: number; company_name: string; code: string; phone?: string; address?: string };
        bankAccount?: { id: number; name?: string; bank_name: string; account_name?: string; account_number: string };
        allocations?: Allocation[];
        createdBy?: { id: number; name: string };
    };
    journal?: any;
    baseCurrency: string;
}>();
</script>

<template>
    <Head :title="`Supplier Payment ${payment.payment_number}`" />

    <ErpLayout :title="`Payment ${payment.payment_number}`">
        <PageHeader
            :title="`Payment: ${payment.payment_number}`"
            :subtitle="`Disbursement to ${payment.supplier?.company_name}`"
        >
            <template #actions>
                <Link
                    :href="route('supplier-payments.index')"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    <ArrowLeft class="h-4 w-4" />
                    All Payments
                </Link>
            </template>
        </PageHeader>

        <!-- Summary Metric Card -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs">
                <span class="text-xs font-medium text-slate-500 block">Total Disbursed</span>
                <span class="text-2xl font-bold text-emerald-700 font-mono mt-1 block">
                    {{ Number(payment.amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ payment.currency }}
                </span>
                <span class="text-xs text-slate-400 mt-2 block capitalize">
                    Method: {{ payment.method.replace(/_/g, ' ') }}
                </span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs">
                <span class="text-xs font-medium text-slate-500 block">Bank Account / Fund</span>
                <span class="text-sm font-semibold text-slate-900 mt-1 block">
                    {{ payment.bankAccount ? `${payment.bankAccount.bank_name}` : 'Cash in Hand / Treasury' }}
                </span>
                <span v-if="payment.bankAccount" class="text-xs text-slate-400 font-mono block">
                    {{ payment.bankAccount.account_number }} ({{ payment.bankAccount.name || payment.bankAccount.account_name }})
                </span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs">
                <span class="text-xs font-medium text-slate-500 block">Reference / Transaction #</span>
                <span class="text-sm font-mono text-slate-800 font-semibold mt-1 block">
                    {{ payment.reference_number || '—' }}
                </span>
                <span class="text-xs text-slate-400 mt-2 block">
                    Payment Date: {{ payment.payment_date }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Supplier Details -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <Building2 class="h-4 w-4 text-emerald-600" />
                    Supplier Information
                </h3>
                <div class="space-y-2 text-xs">
                    <div>
                        <span class="font-bold text-sm text-slate-900 block">{{ payment.supplier?.company_name }}</span>
                        <span class="text-slate-400 font-mono">Code: {{ payment.supplier?.code }}</span>
                    </div>
                    <div v-if="payment.supplier?.phone">
                        <span class="text-slate-500">Phone: </span>
                        <span class="text-slate-800 font-medium">{{ payment.supplier?.phone }}</span>
                    </div>
                    <div v-if="payment.supplier?.address">
                        <span class="text-slate-500">Address: </span>
                        <span class="text-slate-800">{{ payment.supplier?.address }}</span>
                    </div>
                </div>
            </div>

            <!-- Notes & Audit -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <Calendar class="h-4 w-4 text-emerald-600" />
                    Payment Details & Notes
                </h3>
                <div class="space-y-2 text-xs">
                    <div>
                        <span class="text-slate-500">Recorded By:</span>
                        <span class="text-slate-800 font-medium ml-1">{{ payment.createdBy?.name || 'Accounts Staff' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500">Notes:</span>
                        <p class="text-slate-700 mt-1 italic">{{ payment.notes || 'No remarks provided.' }}</p>
                    </div>
                </div>
            </div>

            <!-- GL Journal Voucher -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <BookOpen class="h-4 w-4 text-emerald-600" />
                    General Ledger Voucher
                </h3>
                <div v-if="journal" class="space-y-3 text-xs">
                    <div class="p-3 bg-emerald-50/70 border border-emerald-100 rounded-lg">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-emerald-900 font-mono">{{ journal.voucher_number }}</span>
                            <span class="text-[10px] uppercase font-bold text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded">
                                {{ journal.status }}
                            </span>
                        </div>
                        <span class="text-[11px] text-emerald-800 mt-1 block">{{ journal.description }}</span>
                    </div>

                    <div class="text-[11px] text-slate-600 space-y-1">
                        <div v-for="l in journal.lines" :key="l.id" class="flex justify-between">
                            <span class="truncate max-w-[170px]">{{ l.account?.code }} · {{ l.account?.name }}</span>
                            <span class="font-mono" :class="Number(l.debit) > 0 ? 'text-slate-900' : 'text-slate-500'">
                                {{ Number(l.debit) > 0 ? `Dr ${Number(l.debit).toFixed(2)}` : `Cr ${Number(l.credit).toFixed(2)}` }}
                            </span>
                        </div>
                    </div>

                    <Link
                        :href="route('journal.show', journal.id)"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline pt-2 block border-t border-slate-100"
                    >
                        Open Journal Voucher
                        <ArrowUpRight class="h-3 w-3" />
                    </Link>
                </div>
                <div v-else class="text-xs text-slate-400 py-4 text-center">
                    No journal voucher linked.
                </div>
            </div>
        </div>

        <!-- Allocated Bills Table -->
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/75">
                <h3 class="text-xs font-semibold text-slate-700 uppercase tracking-wider">
                    Settled Supplier Bills
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/50 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="px-4 py-2.5">Bill Number</th>
                            <th class="px-4 py-2.5">Bill Date</th>
                            <th class="px-4 py-2.5 text-right">Bill Total</th>
                            <th class="px-4 py-2.5 text-right">Amount Settled by This Payment</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-normal text-slate-700">
                        <tr v-for="alloc in payment.allocations" :key="alloc.id" class="hover:bg-slate-50/50">
                            <td class="px-4 py-3 font-medium text-emerald-700">
                                <Link
                                    v-if="alloc.bill"
                                    :href="route('supplier-bills.show', alloc.bill.id)"
                                    class="hover:underline flex items-center gap-1"
                                >
                                    {{ alloc.bill.bill_number }}
                                </Link>
                                <span v-else>Bill #{{ alloc.id }}</span>
                            </td>

                            <td class="px-4 py-3 text-slate-600">{{ alloc.bill?.bill_date }}</td>

                            <td class="px-4 py-3 text-right font-mono text-slate-900">
                                {{ Number(alloc.bill?.total_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ alloc.bill?.currency }}
                            </td>

                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">
                                {{ Number(alloc.amount_allocated).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ payment.currency }}
                            </td>
                        </tr>

                        <tr v-if="!payment.allocations || payment.allocations.length === 0">
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400">
                                This payment was recorded as unallocated advance.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </ErpLayout>
</template>
