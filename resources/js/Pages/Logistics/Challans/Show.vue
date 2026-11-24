<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Head, Link, router } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{ challan: any }>();

const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const number = (value: number) => new Intl.NumberFormat('en-US').format(value ?? 0);

const deliverForm = useForm({ received_by_signature_name: '' });
const dispatch = () => router.post(route('challans.dispatch', props.challan.id));
const deliver = () => deliverForm.post(route('challans.deliver', props.challan.id));
const createInvoice = () => router.post(route('challans.invoice', props.challan.id));
</script>

<template>
    <Head :title="challan.challan_number" />
    <ErpLayout :title="challan.challan_number">
        <PageHeader :title="challan.challan_number" :subtitle="`${challan.sales_order?.order_number} · ${challan.customer?.company_name}`">
            <template #actions>
                <Link :href="route('challans.index')" class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700">Back</Link>
                <a :href="route('challans.print', challan.id)" target="_blank" class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Print Challan</a>
                <button v-if="challan.status === 'prepared'" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-indigo-500" @click="dispatch">Dispatch</button>
                <button v-if="!challan.invoices?.length && ['dispatched', 'delivered'].includes(challan.status)" class="btn-primary px-3.5 py-2 text-sm font-medium text-white" @click="createInvoice">Generate Invoice</button>
                <StatusBadge :status="challan.status" />
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard label="Total GG" :value="Number(challan.total_quantity_gg).toFixed(4)" />
            <StatCard label="Total Pieces" :value="number(Math.round(challan.total_quantity_gg * 1728))" />
            <StatCard label="Cartons" :value="number(challan.total_cartons)" />
            <StatCard label="Challan Value" :value="money(challan.items.reduce((sum: number, item: any) => sum + Number(item.line_total), 0))" />
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Dispatch Details</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Challan date</dt><dd class="font-medium">{{ challan.challan_date }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Vehicle</dt><dd class="font-medium">{{ challan.vehicle_number ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Driver</dt><dd class="font-medium">{{ challan.driver_name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Driver phone</dt><dd class="font-medium">{{ challan.driver_phone ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Dispatched at</dt><dd class="font-medium">{{ challan.dispatched_at ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Delivered at</dt><dd class="font-medium">{{ challan.delivered_at ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Received by</dt><dd class="font-medium">{{ challan.received_by_signature_name ?? '—' }}</dd></div>
                </dl>
            </section>

            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Accounts Clearance</h2>
                <div class="flex items-center gap-2"><StatusBadge :status="challan.clearance?.status" /></div>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Clearance</dt><dd class="font-medium">{{ challan.clearance?.clearance_number }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Evaluated by</dt><dd class="font-medium">{{ challan.clearance?.evaluated_by?.name ?? 'System' }}</dd></div>
                    <div v-if="challan.clearance?.overridden_by" class="flex justify-between"><dt class="text-slate-500">Overridden by</dt><dd class="font-medium">{{ challan.clearance.overridden_by.name }}</dd></div>
                </dl>
                <p v-if="challan.clearance?.override_reason" class="mt-2 text-xs text-amber-700">{{ challan.clearance.override_reason }}</p>
            </section>

            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Delivery Confirmation</h2>
                <form v-if="challan.status === 'dispatched'" @submit.prevent="deliver">
                    <label class="text-xs font-medium text-slate-600">Received by (signature name) *</label>
                    <input v-model="deliverForm.received_by_signature_name" class="mt-1 block w-full erp-input text-sm" />
                    <p v-if="deliverForm.errors.received_by_signature_name" class="mt-1 text-xs text-rose-600">{{ deliverForm.errors.received_by_signature_name }}</p>
                    <button type="submit" class="mt-3 w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-500">Mark Delivered</button>
                </form>
                <div v-else-if="challan.status === 'delivered'" class="text-sm text-emerald-700">Delivered and signed off.</div>
                <div v-else class="text-sm text-slate-500">Dispatch the challan to enable delivery confirmation.</div>

                <div class="mt-4 border-t border-slate-100 pt-3">
                    <p class="text-xs font-medium uppercase text-slate-400">Invoices</p>
                    <Link v-for="invoice in challan.invoices" :key="invoice.id" :href="route('invoices.show', invoice.id)" class="mt-1 flex items-center justify-between rounded-md border border-slate-100 px-2 py-1.5 text-sm hover:bg-slate-50">
                        <span>{{ invoice.invoice_number }}</span>
                        <span class="text-xs font-medium">{{ money(invoice.total_amount) }}</span>
                    </Link>
                    <p v-if="!challan.invoices?.length" class="mt-1 text-xs text-slate-400">Not invoiced yet.</p>
                </div>
            </section>
        </div>

        <section class="mt-4 erp-panel">
            <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-800">Challan Lines</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Style</th>
                            <th class="px-4 py-3">Colour / Ligne</th>
                            <th class="px-4 py-3">Lot</th>
                            <th class="px-4 py-3 text-right">Quantity GG</th>
                            <th class="px-4 py-3 text-right">Pieces</th>
                            <th class="px-4 py-3 text-right">Price / GG</th>
                            <th class="px-4 py-3 text-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in challan.items" :key="item.id">
                            <td class="px-4 py-3 font-medium text-slate-800">{{ item.sales_order_item?.button_style_code }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ item.sales_order_item?.color_code }} · {{ item.sales_order_item?.ligne }}L</td>
                            <td class="px-4 py-3">{{ item.lot?.lot_number ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ Number(item.quantity_gg).toFixed(4) }}</td>
                            <td class="px-4 py-3 text-right">{{ number(item.quantity_pieces) }}</td>
                            <td class="px-4 py-3 text-right">{{ money(item.unit_price_per_gg) }}</td>
                            <td class="px-4 py-3 text-right font-medium">{{ money(item.line_total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </ErpLayout>
</template>
