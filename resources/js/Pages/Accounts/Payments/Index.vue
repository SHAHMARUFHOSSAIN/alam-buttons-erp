<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

defineProps<{ payments: any }>();
const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const methodLabel = (method: string) => (method ?? '').replace(/_/g, ' ');
</script>

<template>
    <Head title="Customer Payments" />
    <ErpLayout title="Customer Payments">
        <PageHeader title="Customer Payments" subtitle="Receipts and FIFO / manual allocation to open invoices.">
            <template #actions>
                <Link :href="route('payments.create')" class="btn-primary px-3.5 py-2 text-sm font-medium text-white">Record Payment</Link>
            </template>
        </PageHeader>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Payment</th>
                            <th class="px-4 py-3">Buyer</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Method</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3">Allocations</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="payment in payments.data" :key="payment.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ payment.payment_number }}</p>
                                <p class="text-xs text-slate-500">{{ payment.reference_number ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3">{{ payment.customer?.company_name }}</td>
                            <td class="px-4 py-3">{{ payment.payment_date }}</td>
                            <td class="px-4 py-3 capitalize">{{ methodLabel(payment.method) }}</td>
                            <td class="px-4 py-3 text-right font-medium text-emerald-600">{{ money(payment.amount) }} {{ payment.currency }}</td>
                            <td class="px-4 py-3">
                                <div v-for="allocation in payment.allocations" :key="allocation.id" class="flex items-center justify-between gap-2 text-xs">
                                    <span class="text-slate-600">{{ allocation.invoice?.invoice_number }}</span>
                                    <span class="text-slate-500">{{ money(allocation.amount_allocated) }}</span>
                                </div>
                                <p v-if="!payment.allocations.length" class="text-xs text-amber-600">Unallocated</p>
                            </td>
                        </tr>
                        <tr v-if="!payments.data.length"><td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">No payments recorded.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="payments.links" :from="payments.from" :to="payments.to" :total="payments.total" />
        </div>
    </ErpLayout>
</template>
