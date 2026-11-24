<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{ challan: any }>();

const number = (value: number) => new Intl.NumberFormat('en-US').format(value ?? 0);
const printPage = () => window.print();
</script>

<template>
    <Head :title="`Challan ${challan.challan_number}`" />
    <div class="min-h-screen bg-slate-100 py-6 print:bg-white print:py-0">
        <div class="mx-auto max-w-4xl bg-white p-8 shadow sm:rounded-lg print:max-w-none print:p-0 print:shadow-none">
            <!-- Action Toolbar (Hidden during print) -->
            <div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4 print:hidden">
                <Link
                    :href="route('challans.show', challan.id)"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50"
                >
                    &larr; Back to Challan
                </Link>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500">Ready to print for driver and gate pass</span>
                    <button
                        type="button"
                        class="btn-primary inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold text-white shadow-sm"
                        @click="printPage"
                    >
                        Print Challan / Gate Pass
                    </button>
                </div>
            </div>

            <!-- Letterhead / Company Header -->
            <header class="flex items-start justify-between border-b-2 border-slate-800 pb-4">
                <div>
                    <h1 class="text-2xl font-black uppercase tracking-wide text-slate-900">Alam Buttons Ltd.</h1>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Manufacturer of Polyester, Sheet, Rod &amp; Alloy Buttons
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        BSCIC Industrial Area, Sagarika Road, Pahartali, Chattogram, Bangladesh
                    </p>
                    <p class="text-xs text-slate-500">
                        Phone: +880-31-751234 · Mobile: +880-1819-000000 · Email: dispatch@alambuttons.com
                    </p>
                </div>
                <div class="text-right">
                    <div class="inline-block rounded border-2 border-slate-900 bg-slate-900 px-3 py-1 text-white print:bg-black">
                        <span class="text-xs font-bold uppercase tracking-widest">Delivery Challan &amp; Gate Pass</span>
                    </div>
                    <p class="mt-2 text-base font-bold text-slate-900">{{ challan.challan_number }}</p>
                    <p class="text-xs text-slate-600">Date: <span class="font-medium text-slate-900">{{ challan.challan_date }}</span></p>
                    <p class="text-[11px] uppercase tracking-wider text-slate-500">Status: <span class="font-semibold text-slate-800">{{ challan.status }}</span></p>
                </div>
            </header>

            <!-- Delivery & Transport Information -->
            <div class="mt-4 grid grid-cols-2 gap-4 text-xs">
                <!-- Consignee Information -->
                <div class="rounded-lg border border-slate-300 p-3">
                    <p class="border-b border-slate-200 pb-1 font-bold uppercase tracking-wider text-slate-700">Consignee / Deliver To</p>
                    <p class="mt-1.5 text-sm font-bold text-slate-900">{{ challan.customer?.company_name }}</p>
                    <p class="text-slate-600">Buyer Code: <span class="font-medium text-slate-900">{{ challan.customer?.buyer_code ?? '—' }}</span></p>
                    <p class="mt-1 whitespace-pre-line text-slate-700">
                        <span class="font-semibold">Delivery Address:</span><br />
                        {{ challan.customer?.delivery_address || challan.customer?.billing_address || 'As per Purchase Order' }}
                    </p>
                    <div class="mt-2 text-slate-600">
                        <span v-if="challan.customer?.contact_person">Attn: {{ challan.customer.contact_person }}</span>
                        <span v-if="challan.customer?.phone" class="ml-2">| Phone: {{ challan.customer.phone }}</span>
                    </div>
                </div>

                <!-- Order & Driver Transport Details -->
                <div class="rounded-lg border border-slate-300 p-3">
                    <p class="border-b border-slate-200 pb-1 font-bold uppercase tracking-wider text-slate-700">Transport &amp; Order Details</p>
                    <div class="mt-1.5 grid grid-cols-2 gap-x-3 gap-y-1 text-slate-600">
                        <div>Sales Order: <span class="font-bold text-slate-900">{{ challan.sales_order?.order_number }}</span></div>
                        <div>Buyer PO No: <span class="font-bold text-slate-900">{{ challan.sales_order?.customer_po_number || '—' }}</span></div>
                        <div>Vehicle / Truck No: <span class="font-bold text-slate-900">{{ challan.vehicle_number || '—' }}</span></div>
                        <div>Total Cartons: <span class="font-bold text-slate-900">{{ challan.total_cartons ? `${challan.total_cartons} CTN` : '—' }}</span></div>
                        <div>Driver Name: <span class="font-bold text-slate-900">{{ challan.driver_name || '—' }}</span></div>
                        <div>Driver Mobile: <span class="font-bold text-slate-900">{{ challan.driver_phone || '—' }}</span></div>
                        <div class="col-span-2 pt-1 text-[11px] text-slate-500">
                            Clearance Ref: <span class="font-medium text-slate-800">{{ challan.clearance?.clearance_number ?? 'Approved' }}</span>
                            <span v-if="challan.dispatched_at" class="ml-2">| Dispatched: {{ challan.dispatched_at }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <table class="mt-4 w-full border-collapse border border-slate-300 text-xs">
                <thead>
                    <tr class="border-b-2 border-slate-300 bg-slate-100 text-left font-bold uppercase tracking-wider text-slate-700 print:bg-slate-50">
                        <th class="border border-slate-300 px-2 py-2 text-center" style="width: 35px">#</th>
                        <th class="border border-slate-300 px-2.5 py-2">Style Code</th>
                        <th class="border border-slate-300 px-2.5 py-2">Description / Specifications</th>
                        <th class="border border-slate-300 px-2.5 py-2">Lot No</th>
                        <th class="border border-slate-300 px-2.5 py-2 text-right">Quantity (GG)</th>
                        <th class="border border-slate-300 px-2.5 py-2 text-right">Quantity (Pcs)</th>
                        <th class="border border-slate-300 px-2.5 py-2">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item, index) in challan.items" :key="item.id" class="border-b border-slate-200">
                        <td class="border border-slate-300 px-2 py-2 text-center text-slate-500">{{ index + 1 }}</td>
                        <td class="border border-slate-300 px-2.5 py-2 font-bold text-slate-900">
                            {{ item.sales_order_item?.button_style_code }}
                        </td>
                        <td class="border border-slate-300 px-2.5 py-2 text-slate-700">
                            <span class="font-semibold">{{ item.sales_order_item?.ligne }}L</span>
                            <span v-if="item.sales_order_item?.holes"> · {{ item.sales_order_item?.holes }} Holes</span>
                            <span v-if="item.sales_order_item?.button_type"> · {{ item.sales_order_item?.button_type?.replace(/_/g, ' ') }}</span>
                            <div class="text-[11px] text-slate-500">
                                Colour: {{ item.sales_order_item?.color_name ? `${item.sales_order_item?.color_name} (${item.sales_order_item?.color_code})` : item.sales_order_item?.color_code }}
                                <span v-if="item.sales_order_item?.finish"> · Finish: {{ item.sales_order_item?.finish }}</span>
                            </div>
                        </td>
                        <td class="border border-slate-300 px-2.5 py-2 font-mono text-[11px] text-slate-600">
                            {{ item.lot?.lot_number ?? '—' }}
                        </td>
                        <td class="border border-slate-300 px-2.5 py-2 text-right font-medium text-slate-900">
                            {{ Number(item.quantity_gg).toFixed(4) }}
                        </td>
                        <td class="border border-slate-300 px-2.5 py-2 text-right font-medium text-slate-900">
                            {{ number(item.quantity_pieces || Math.round(item.quantity_gg * 1728)) }}
                        </td>
                        <td class="border border-slate-300 px-2.5 py-2 text-slate-500">
                            {{ item.remarks ?? '—' }}
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-slate-400 bg-slate-50 font-bold text-slate-900 print:bg-white">
                        <td colspan="4" class="border border-slate-300 px-3 py-2 text-right uppercase tracking-wider">
                            Total:
                            <span v-if="challan.total_cartons" class="ml-2 font-normal text-slate-600">({{ challan.total_cartons }} Cartons)</span>
                        </td>
                        <td class="border border-slate-300 px-2.5 py-2 text-right font-mono">
                            {{ Number(challan.total_quantity_gg).toFixed(4) }} GG
                        </td>
                        <td class="border border-slate-300 px-2.5 py-2 text-right font-mono">
                            {{ number(Math.round(challan.total_quantity_gg * 1728)) }} Pcs
                        </td>
                        <td class="border border-slate-300 px-2 py-2"></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Conversion standard and Remarks -->
            <div class="mt-3 flex items-start justify-between text-[11px] text-slate-600">
                <div>
                    <p class="font-medium">Standard Unit: 1 GG (Great Gross) = 1,728 Pieces</p>
                    <p v-if="challan.remarks" class="mt-1"><span class="font-semibold text-slate-700">Remarks:</span> {{ challan.remarks }}</p>
                </div>
                <div class="max-w-xs text-right italic text-slate-500">
                    "Received the goods detailed above in good order, sound condition and full count."
                </div>
            </div>

            <!-- 4 Signature Blocks (Store, Driver, Security Gate, Customer Receiver) -->
            <div class="mt-14 grid grid-cols-4 gap-4 text-center text-xs text-slate-700 print:mt-12">
                <div>
                    <div class="border-t-2 border-slate-400 pt-1.5 font-bold text-slate-900">Prepared By</div>
                    <p class="text-[10px] text-slate-500">Store In-Charge</p>
                </div>
                <div>
                    <div class="border-t-2 border-slate-400 pt-1.5 font-bold text-slate-900">Carried By (Driver)</div>
                    <p class="text-[10px] text-slate-500">{{ challan.driver_name || 'Signature & Date' }}</p>
                </div>
                <div>
                    <div class="border-t-2 border-slate-400 pt-1.5 font-bold text-slate-900">Gate Checked By</div>
                    <p class="text-[10px] text-slate-500">Security Gate Pass Out</p>
                </div>
                <div>
                    <div class="border-t-2 border-slate-400 pt-1.5 font-bold text-slate-900">Received By</div>
                    <p class="text-[10px] text-slate-500">Customer Seal, Sign &amp; Date</p>
                </div>
            </div>

            <!-- Footer print timestamp -->
            <div class="mt-8 border-t border-slate-200 pt-2 text-center text-[10px] text-slate-400 print:mt-6">
                Alam Buttons Ltd. Manufacturing ERP · Generated Delivery Challan &amp; Gate Pass Copy
            </div>
        </div>
    </div>
</template>

<style scoped>
@media print {
    @page {
        size: A4 portrait;
        margin: 12mm;
    }
    body {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
