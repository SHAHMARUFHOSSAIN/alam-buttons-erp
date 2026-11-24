<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import {
    ArrowLeft,
    Printer,
    FileText,
    BookOpen,
    Building2,
    Calendar,
    Banknote,
    CheckCircle2,
    ArrowUpRight,
    Ban,
} from 'lucide-vue-next';

interface InvoiceItem {
    id: number;
    description: string;
    quantity_gg: number;
    unit_price_per_gg: number;
    line_total: number;
    salesOrderItem?: {
        button_style_code?: string;
        color_code?: string;
        ligne?: number;
    };
}

interface Allocation {
    id: number;
    amount_allocated: number;
    payment?: {
        id: number;
        payment_number: string;
        payment_date: string;
        method: string;
    };
}

const props = defineProps<{
    invoice: {
        id: number;
        invoice_number: string;
        invoice_date: string;
        due_date: string;
        currency: string;
        subtotal: number;
        discount_amount: number;
        tax_vat_amount: number;
        total_amount: number;
        paid_amount: number;
        outstanding_amount: number;
        status: string;
        notes?: string;
        customer?: {
            id: number;
            company_name: string;
            buyer_code?: string;
            billing_address?: string;
            email?: string;
            phone?: string;
        };
        sales_order?: {
            id: number;
            order_number: string;
        };
        challan?: {
            id: number;
            challan_number: string;
        };
        items?: InvoiceItem[];
        allocations?: Allocation[];
    };
    journal?: any;
    baseCurrency?: string;
}>();

const money = (value: number) => {
    const curr = props.invoice.currency || props.baseCurrency || 'BDT';
    return `${Number(value ?? 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${curr}`;
};

const number = (value: number) => new Intl.NumberFormat('en-US').format(value ?? 0);

const cancel = () => {
    if (confirm(`Are you sure you want to cancel invoice ${props.invoice.invoice_number}? This will also reverse the General Ledger journal entry.`)) {
        router.post(route('invoices.cancel', props.invoice.id));
    }
};
</script>

<template>
    <Head :title="`Invoice ${invoice.invoice_number}`" />
    <ErpLayout :title="`Invoice ${invoice.invoice_number}`">
        <PageHeader
            eyebrow="Commercial Sales Invoice"
            :title="invoice.invoice_number"
            :subtitle="`${invoice.customer?.company_name} · Order: ${invoice.sales_order?.order_number || '—'}`"
        >
            <template #actions>
                <div class="flex items-center gap-2">
                    <Link
                        :href="route('invoices.index')"
                        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-xs flex items-center gap-1.5"
                    >
                        <ArrowLeft class="h-4 w-4" />
                        Back to Invoices
                    </Link>
                    <a
                        :href="route('invoices.print', invoice.id)"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-xs"
                    >
                        <Printer class="h-4 w-4 text-slate-500" />
                        Print / PDF
                    </a>
                    <Link
                        v-if="Number(invoice.outstanding_amount) > 0 && invoice.status !== 'cancelled'"
                        :href="route('payments.create', { customer_id: invoice.customer?.id, invoice_id: invoice.id })"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition shadow-xs"
                    >
                        <Banknote class="h-4 w-4" />
                        Record Customer Receipt
                    </Link>
                    <button
                        v-if="!['paid', 'cancelled'].includes(invoice.status)"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition"
                        @click="cancel"
                    >
                        <Ban class="h-3.5 w-3.5" />
                        Cancel Invoice
                    </button>
                    <StatusBadge :status="invoice.status" />
                </div>
            </template>
        </PageHeader>

        <!-- KPI Metrics -->
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 mb-6">
            <StatCard label="Invoice Total" :value="money(invoice.total_amount)" tone="default" />
            <StatCard label="Collected / Paid" :value="money(invoice.paid_amount)" tone="success" />
            <StatCard
                label="Outstanding Receivable"
                :value="money(invoice.outstanding_amount)"
                :tone="Number(invoice.outstanding_amount) > 0 ? 'warning' : 'success'"
            />
            <StatCard label="Payment Due Date" :value="invoice.due_date" tone="default" />
        </div>

        <!-- 3-Column Info Layout -->
        <div class="grid gap-5 lg:grid-cols-3 mb-6">
            <!-- Invoice Details Card -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <Calendar class="h-4 w-4 text-emerald-600" />
                    Invoice Specifications
                </h3>
                <dl class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Invoice Date:</dt>
                        <dd class="font-medium text-slate-800">{{ invoice.invoice_date }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Due Date:</dt>
                        <dd class="font-medium text-slate-800">{{ invoice.due_date }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Billing Currency:</dt>
                        <dd class="font-semibold text-slate-900 font-mono">{{ invoice.currency }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Delivery Challan:</dt>
                        <dd class="font-medium text-slate-800 font-mono">{{ invoice.challan?.challan_number ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-slate-100">
                        <dt class="text-slate-500">Gross Subtotal:</dt>
                        <dd class="font-medium text-slate-800 font-mono">{{ money(invoice.subtotal) }}</dd>
                    </div>
                    <div v-if="Number(invoice.discount_amount) > 0" class="flex justify-between">
                        <dt class="text-slate-500">Special Discount:</dt>
                        <dd class="font-medium text-rose-600 font-mono">-{{ money(invoice.discount_amount) }}</dd>
                    </div>
                    <div v-if="Number(invoice.tax_vat_amount) > 0" class="flex justify-between">
                        <dt class="text-slate-500">Tax / VAT:</dt>
                        <dd class="font-medium text-slate-800 font-mono">+{{ money(invoice.tax_vat_amount) }}</dd>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-slate-100 font-semibold text-slate-900">
                        <dt>Net Total Amount:</dt>
                        <dd class="font-mono text-emerald-700 text-sm">{{ money(invoice.total_amount) }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Buyer Card -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                    <Building2 class="h-4 w-4 text-emerald-600" />
                    Buyer & Customer Profile
                </h3>
                <div class="space-y-2 text-xs">
                    <div>
                        <span class="font-bold text-sm text-slate-900 block">{{ invoice.customer?.company_name }}</span>
                        <span class="text-slate-400 font-mono">Buyer Code: {{ invoice.customer?.buyer_code || '—' }}</span>
                    </div>
                    <div v-if="invoice.customer?.billing_address" class="pt-2 border-t border-slate-100">
                        <span class="text-slate-500 block">Billing Address:</span>
                        <span class="text-slate-700">{{ invoice.customer?.billing_address }}</span>
                    </div>
                    <div v-if="invoice.customer?.phone" class="flex justify-between">
                        <span class="text-slate-500">Phone:</span>
                        <span class="font-medium text-slate-800">{{ invoice.customer?.phone }}</span>
                    </div>
                    <div v-if="invoice.customer?.email" class="flex justify-between">
                        <span class="text-slate-500">Email:</span>
                        <span class="font-medium text-slate-800">{{ invoice.customer?.email }}</span>
                    </div>
                </div>

                <!-- Customer Receipts Allocated -->
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <h4 class="text-xs font-semibold text-slate-600 mb-2 flex items-center justify-between">
                        <span>Receipts Allocated</span>
                        <span class="text-[11px] text-slate-400 font-normal">{{ invoice.allocations?.length || 0 }} payment(s)</span>
                    </h4>
                    <div v-if="invoice.allocations?.length" class="space-y-2">
                        <div
                            v-for="alloc in invoice.allocations"
                            :key="alloc.id"
                            class="flex items-center justify-between p-2 rounded-lg bg-emerald-50/60 border border-emerald-100 text-xs"
                        >
                            <div>
                                <span class="font-semibold text-slate-800 font-mono block">{{ alloc.payment?.payment_number }}</span>
                                <span class="text-[10px] text-slate-500">{{ alloc.payment?.payment_date }} · {{ alloc.payment?.method?.replace(/_/g, ' ') }}</span>
                            </div>
                            <span class="font-mono font-bold text-emerald-700">{{ money(alloc.amount_allocated) }}</span>
                        </div>
                    </div>
                    <p v-else class="text-xs text-slate-400 italic">No payments collected against this invoice yet.</p>
                </div>
            </div>

            <!-- Double-Entry General Ledger Voucher Card -->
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
                        <div v-for="l in journal.lines" :key="l.id" class="flex justify-between py-0.5 border-b border-slate-50">
                            <span class="truncate max-w-[170px]" :title="`${l.account?.code} · ${l.account?.name}`">
                                {{ l.account?.code }} · {{ l.account?.name }}
                            </span>
                            <span class="font-mono" :class="Number(l.debit) > 0 ? 'text-slate-900 font-medium' : 'text-slate-500'">
                                {{ Number(l.debit) > 0 ? `Dr ${Number(l.debit).toFixed(2)}` : `Cr ${Number(l.credit).toFixed(2)}` }}
                            </span>
                        </div>
                    </div>

                    <Link
                        :href="route('journal.show', journal.id)"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline pt-2 block border-t border-slate-100"
                    >
                        Open Journal Voucher <ArrowUpRight class="h-3.5 w-3.5" />
                    </Link>
                </div>
                <div v-else class="text-xs text-slate-400 py-6 text-center">
                    <p>No General Ledger voucher linked.</p>
                </div>
            </div>
        </div>

        <!-- Invoice Items / Lines Table -->
        <section class="erp-panel bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-3.5">
                <h3 class="text-sm font-semibold text-slate-800">Commercial Invoice Items</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Item Description</th>
                            <th class="px-4 py-3 text-right">Quantity GG</th>
                            <th class="px-4 py-3 text-right">Total Pieces</th>
                            <th class="px-4 py-3 text-right">Price / GG</th>
                            <th class="px-4 py-3 text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <tr v-for="item in invoice.items" :key="item.id" class="hover:bg-slate-50/60 transition">
                            <td class="px-4 py-3 font-medium text-slate-800">{{ item.description }}</td>
                            <td class="px-4 py-3 text-right font-mono text-slate-700">{{ Number(item.quantity_gg).toFixed(4) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-slate-500">{{ number(Math.round(item.quantity_gg * 1728)) }}</td>
                            <td class="px-4 py-3 text-right font-mono text-slate-700">{{ money(item.unit_price_per_gg) }}</td>
                            <td class="px-4 py-3 text-right font-medium text-slate-900 font-mono">{{ money(item.line_total) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-slate-50/70 text-xs font-medium">
                        <tr>
                            <td colspan="4" class="px-4 py-2 text-right text-slate-500">Subtotal:</td>
                            <td class="px-4 py-2 text-right font-mono text-slate-800">{{ money(invoice.subtotal) }}</td>
                        </tr>
                        <tr v-if="Number(invoice.discount_amount) > 0">
                            <td colspan="4" class="px-4 py-2 text-right text-slate-500">Discount:</td>
                            <td class="px-4 py-2 text-right font-mono text-rose-600">-{{ money(invoice.discount_amount) }}</td>
                        </tr>
                        <tr v-if="Number(invoice.tax_vat_amount) > 0">
                            <td colspan="4" class="px-4 py-2 text-right text-slate-500">Tax / VAT:</td>
                            <td class="px-4 py-2 text-right font-mono text-slate-800">+{{ money(invoice.tax_vat_amount) }}</td>
                        </tr>
                        <tr class="font-bold text-slate-900 border-t border-slate-200">
                            <td colspan="4" class="px-4 py-2.5 text-right text-slate-700">Total Billed:</td>
                            <td class="px-4 py-2.5 text-right font-mono text-sm text-emerald-800">{{ money(invoice.total_amount) }}</td>
                        </tr>
                        <tr>
                            <td colspan="4" class="px-4 py-2 text-right text-slate-500">Paid to Date:</td>
                            <td class="px-4 py-2 text-right font-mono text-emerald-600">{{ money(invoice.paid_amount) }}</td>
                        </tr>
                        <tr class="font-bold">
                            <td colspan="4" class="px-4 py-2.5 text-right text-slate-700">Outstanding Due:</td>
                            <td class="px-4 py-2.5 text-right font-mono text-sm" :class="Number(invoice.outstanding_amount) > 0 ? 'text-amber-600' : 'text-slate-400'">
                                {{ money(invoice.outstanding_amount) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </ErpLayout>
</template>
