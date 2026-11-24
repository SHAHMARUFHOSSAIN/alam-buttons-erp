<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ invoice: any }>();
const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const number = (value: number) => new Intl.NumberFormat('en-US').format(value ?? 0);
const printPage = () => window.print();
</script>

<template>
    <Head :title="`Invoice ${invoice.invoice_number}`" />
    <div class="min-h-screen bg-slate-100 py-8 print:bg-white print:py-0">
        <div class="mx-auto max-w-3xl bg-white p-8 shadow print:max-w-none print:shadow-none">
            <div class="mb-4 flex justify-end gap-2 print:hidden">
                <button class="btn-primary px-4 py-2 text-sm font-medium text-white" @click="printPage">Print</button>
            </div>

            <header class="flex items-start justify-between border-b border-slate-200 pb-6">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Alam Buttons Ltd.</h1>
                    <p class="mt-1 text-sm text-slate-500">Polyester &amp; Alloy Button Manufacturing</p>
                    <p class="text-sm text-slate-500">Chattogram, Bangladesh · sales@alambuttons.com</p>
                </div>
                <div class="text-right">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Commercial Invoice</p>
                    <p class="mt-1 text-lg font-semibold text-slate-900">{{ invoice.invoice_number }}</p>
                    <p class="text-xs text-slate-500">Issued {{ invoice.invoice_date }}</p>
                    <p class="text-xs text-slate-500">Due {{ invoice.due_date }}</p>
                </div>
            </header>

            <div class="mt-6 grid grid-cols-2 gap-6 text-sm">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Bill To</p>
                    <p class="mt-1 font-medium text-slate-800">{{ invoice.customer?.company_name }}</p>
                    <p class="text-slate-600">{{ invoice.customer?.buyer_code }}</p>
                    <p class="mt-1 whitespace-pre-line text-slate-600">{{ invoice.customer?.billing_address ?? '' }}</p>
                    <p class="mt-1 text-slate-600">{{ invoice.customer?.email ?? '' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">References</p>
                    <p class="mt-1 text-slate-600">Sales Order: {{ invoice.sales_order?.order_number }}</p>
                    <p class="text-slate-600">Challan: {{ invoice.challan?.challan_number ?? '—' }}</p>
                    <p class="text-slate-600">Currency: {{ invoice.currency }}</p>
                    <p class="text-slate-600">PO: {{ invoice.sales_order?.customer_po_number ?? '—' }}</p>
                </div>
            </div>

            <table class="mt-6 w-full text-sm">
                <thead>
                    <tr class="border-y border-slate-300 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="py-2">Description</th>
                        <th class="py-2 text-right">Qty GG</th>
                        <th class="py-2 text-right">Pieces</th>
                        <th class="py-2 text-right">Rate / GG</th>
                        <th class="py-2 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in invoice.items" :key="item.id" class="border-b border-slate-100">
                        <td class="py-2 text-slate-800">{{ item.description }}</td>
                        <td class="py-2 text-right">{{ Number(item.quantity_gg).toFixed(4) }}</td>
                        <td class="py-2 text-right">{{ number(Math.round(item.quantity_gg * 1728)) }}</td>
                        <td class="py-2 text-right">{{ money(item.unit_price_per_gg) }}</td>
                        <td class="py-2 text-right">{{ money(item.line_total) }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="mt-4 ml-auto w-64 text-sm">
                <div class="flex justify-between py-1"><span class="text-slate-500">Subtotal</span><span>{{ money(invoice.subtotal) }}</span></div>
                <div class="flex justify-between py-1"><span class="text-slate-500">Discount</span><span>-{{ money(invoice.discount_amount) }}</span></div>
                <div class="flex justify-between py-1"><span class="text-slate-500">Tax / VAT</span><span>+{{ money(invoice.tax_vat_amount) }}</span></div>
                <div class="flex justify-between border-t border-slate-300 py-1 font-semibold text-slate-900"><span>Total</span><span>{{ money(invoice.total_amount) }}</span></div>
                <div class="flex justify-between py-1 text-emerald-700"><span>Paid</span><span>{{ money(invoice.paid_amount) }}</span></div>
                <div class="flex justify-between py-1 font-semibold text-rose-700"><span>Outstanding</span><span>{{ money(invoice.outstanding_amount) }}</span></div>
            </div>

            <div class="mt-8 border-t border-slate-200 pt-4 text-xs text-slate-500">
                <p v-if="invoice.notes">{{ invoice.notes }}</p>
                <p class="mt-2">Payment terms as per sales order. Please quote the invoice number with your remittance.</p>
                <div class="mt-8 flex justify-between">
                    <div><p class="border-t border-slate-400 pt-1">Prepared by</p></div>
                    <div><p class="border-t border-slate-400 pt-1">Authorised signature</p></div>
                </div>
            </div>
        </div>
    </div>
</template>
