<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import {
    ArrowLeft,
    Banknote,
    BookOpen,
    Building2,
    Calendar,
    FileText,
    Receipt,
    Trash2,
    CheckCircle2,
    ArrowUpRight,
} from 'lucide-vue-next';

interface BillItem {
    id: number;
    description: string;
    quantity: number;
    unit: string;
    unit_price: number;
    line_total: number;
    material?: { id: number; code: string; name: string };
    account?: { id: number; code: string; name: string };
}

interface Allocation {
    id: number;
    amount_allocated: number;
    payment?: {
        id: number;
        payment_number: string;
        payment_date: string;
        amount: number;
        method: string;
    };
}

const props = defineProps<{
    bill: {
        id: number;
        bill_number: string;
        supplier_invoice_no?: string;
        supplier_id: number;
        bill_date: string;
        due_date: string;
        category: string;
        currency: string;
        subtotal: number;
        tax_amount: number;
        discount_amount: number;
        total_amount: number;
        paid_amount: number;
        outstanding_amount: number;
        status: string;
        notes?: string;
        supplier?: { id: number; company_name: string; code: string; phone?: string; email?: string; address?: string };
        items?: BillItem[];
        allocations?: Allocation[];
        createdBy?: { id: number; name: string };
        postedBy?: { id: number; name: string };
    };
    journal?: any;
    baseCurrency: string;
}>();

const deleteBill = () => {
    if (confirm(`Are you sure you want to delete and reverse bill ${props.bill.bill_number}?`)) {
        router.delete(route('supplier-bills.destroy', props.bill.id));
    }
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
    <Head :title="`Supplier Bill ${bill.bill_number}`" />

    <ErpLayout :title="`Bill ${bill.bill_number}`">
        <PageHeader :title="`Supplier Bill: ${bill.bill_number}`" :subtitle="`Vendor bill from ${bill.supplier?.company_name}`">
            <template #actions>
                <div class="flex items-center gap-2">
                    <Link
                        :href="route('supplier-bills.index')"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        <ArrowLeft class="h-4 w-4" />
                        All Bills
                    </Link>

                    <Link
                        v-if="Number(bill.outstanding_amount) > 0"
                        :href="route('supplier-payments.create', { supplier_id: bill.supplier_id })"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                    >
                        <Banknote class="h-4 w-4" />
                        Pay Supplier
                    </Link>

                    <button
                        v-if="Number(bill.paid_amount) <= 0 && bill.status !== 'void'"
                        @click="deleteBill"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition"
                    >
                        <Trash2 class="h-4 w-4" />
                        Delete / Void
                    </button>
                </div>
            </template>
        </PageHeader>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs">
                <span class="text-xs font-medium text-slate-500 block">Total Bill Amount</span>
                <span class="text-xl font-bold text-slate-900 font-mono mt-1 block">
                    {{ Number(bill.total_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ bill.currency }}
                </span>
                <div class="flex items-center gap-2 mt-2">
                    <StatusBadge :status="bill.status" :tone="statusTone(bill.status)" />
                    <span v-if="bill.supplier_invoice_no" class="text-xs text-slate-500">
                        Ref: {{ bill.supplier_invoice_no }}
                    </span>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs">
                <span class="text-xs font-medium text-slate-500 block">Paid Amount</span>
                <span class="text-xl font-bold text-emerald-600 font-mono mt-1 block">
                    {{ Number(bill.paid_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ bill.currency }}
                </span>
                <span class="text-xs text-slate-400 mt-2 block">
                    Allocated from {{ bill.allocations?.length || 0 }} payment(s)
                </span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-xs">
                <span class="text-xs font-medium text-slate-500 block">Outstanding Payables</span>
                <span
                    class="text-xl font-bold font-mono mt-1 block"
                    :class="Number(bill.outstanding_amount) > 0 ? 'text-amber-600' : 'text-slate-400'"
                >
                    {{ Number(bill.outstanding_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ bill.currency }}
                </span>
                <span class="text-xs text-slate-400 mt-2 block">
                    Payment Due: {{ bill.due_date }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Supplier Info Card -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <Building2 class="h-4 w-4 text-emerald-600" />
                    Supplier Profile
                </h3>
                <div class="space-y-2 text-xs">
                    <div>
                        <span class="font-bold text-sm text-slate-900 block">{{ bill.supplier?.company_name }}</span>
                        <span class="text-slate-400 font-mono">Code: {{ bill.supplier?.code }}</span>
                    </div>
                    <div v-if="bill.supplier?.phone">
                        <span class="text-slate-500">Phone: </span>
                        <span class="text-slate-800 font-medium">{{ bill.supplier?.phone }}</span>
                    </div>
                    <div v-if="bill.supplier?.email">
                        <span class="text-slate-500">Email: </span>
                        <span class="text-slate-800 font-medium">{{ bill.supplier?.email }}</span>
                    </div>
                    <div v-if="bill.supplier?.address">
                        <span class="text-slate-500">Address: </span>
                        <span class="text-slate-800">{{ bill.supplier?.address }}</span>
                    </div>
                </div>
            </div>

            <!-- Bill Dates & Audit Card -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <Calendar class="h-4 w-4 text-emerald-600" />
                    Bill Dates & Terms
                </h3>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Bill Date:</span>
                        <span class="font-medium text-slate-800">{{ bill.bill_date }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Payment Due Date:</span>
                        <span class="font-medium text-slate-800">{{ bill.due_date }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Category:</span>
                        <span class="font-medium text-slate-800 capitalize">{{ bill.category.replace(/_/g, ' ') }}</span>
                    </div>
                    <div v-if="bill.createdBy" class="flex justify-between pt-2 border-t border-slate-100">
                        <span class="text-slate-500">Created By:</span>
                        <span class="text-slate-800">{{ bill.createdBy.name }}</span>
                    </div>
                </div>
            </div>

            <!-- General Ledger Voucher Card -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <BookOpen class="h-4 w-4 text-emerald-600" />
                    Double-Entry General Ledger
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

        <!-- Purchased Line Items Table -->
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden mb-6">
            <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/75">
                <h3 class="text-xs font-semibold text-slate-700 uppercase tracking-wider">
                    Purchased Items & Costs
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/50 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="px-4 py-2.5">Item / Material</th>
                            <th class="px-4 py-2.5">GL Account</th>
                            <th class="px-4 py-2.5 text-right">Quantity</th>
                            <th class="px-4 py-2.5">Unit</th>
                            <th class="px-4 py-2.5 text-right">Unit Price</th>
                            <th class="px-4 py-2.5 text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-normal text-slate-700">
                        <tr v-for="item in bill.items" :key="item.id" class="hover:bg-slate-50/50">
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ item.description }}
                                <span v-if="item.material" class="block text-[11px] text-slate-400 font-mono">
                                    Code: {{ item.material.code }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-slate-600">
                                <span v-if="item.account">{{ item.account.code }} · {{ item.account.name }}</span>
                                <span v-else class="text-slate-400 italic">1200 Inventory Raw</span>
                            </td>

                            <td class="px-4 py-3 text-right font-medium">{{ Number(item.quantity).toLocaleString() }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ item.unit }}</td>
                            <td class="px-4 py-3 text-right font-mono">{{ Number(item.unit_price).toFixed(4) }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900">
                                {{ Number(item.line_total).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-slate-50/80 font-medium text-slate-800 border-t border-slate-200">
                        <tr>
                            <td colspan="5" class="px-4 py-2 text-right">Subtotal:</td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{ Number(bill.subtotal).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}
                            </td>
                        </tr>
                        <tr v-if="Number(bill.tax_amount) > 0">
                            <td colspan="5" class="px-4 py-2 text-right text-slate-600">Tax / VAT (+):</td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{ Number(bill.tax_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}
                            </td>
                        </tr>
                        <tr v-if="Number(bill.discount_amount) > 0">
                            <td colspan="5" class="px-4 py-2 text-right text-slate-600">Discount (-):</td>
                            <td class="px-4 py-2 text-right font-mono text-emerald-700">
                                -{{ Number(bill.discount_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}
                            </td>
                        </tr>
                        <tr class="font-bold text-slate-900 text-sm">
                            <td colspan="5" class="px-4 py-2 text-right">Grand Total:</td>
                            <td class="px-4 py-2 text-right font-mono text-emerald-800">
                                {{ Number(bill.total_amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ bill.currency }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Payments / Allocation History Card -->
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between">
                <h3 class="text-xs font-semibold text-slate-700 uppercase tracking-wider">
                    Payment Allocations
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50/50 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="px-4 py-2.5">Payment Voucher</th>
                            <th class="px-4 py-2.5">Payment Date</th>
                            <th class="px-4 py-2.5">Method</th>
                            <th class="px-4 py-2.5 text-right">Allocated Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-normal text-slate-700">
                        <tr v-for="alloc in bill.allocations" :key="alloc.id" class="hover:bg-slate-50/50">
                            <td class="px-4 py-3 font-medium text-emerald-700">
                                <Link
                                    v-if="alloc.payment"
                                    :href="route('supplier-payments.show', alloc.payment.id)"
                                    class="hover:underline flex items-center gap-1"
                                >
                                    {{ alloc.payment.payment_number }}
                                </Link>
                                <span v-else>Payment #{{ alloc.id }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ alloc.payment?.payment_date }}</td>
                            <td class="px-4 py-3 capitalize">{{ alloc.payment?.method?.replace(/_/g, ' ') }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">
                                {{ Number(alloc.amount_allocated).toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ bill.currency }}
                            </td>
                        </tr>
                        <tr v-if="!bill.allocations || bill.allocations.length === 0">
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400">
                                No payments allocated to this bill yet.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </ErpLayout>
</template>
