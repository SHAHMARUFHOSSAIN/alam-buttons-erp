<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{ customer: any; summary: any }>();
const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const removeCustomer = () => {
    if (confirm(`Delete customer "${props.customer.company_name}"?`)) {
        router.delete(route('customers.destroy', props.customer.id));
    }
};
</script>

<template>
    <Head :title="customer.company_name" />
    <ErpLayout :title="customer.company_name">
        <PageHeader :title="customer.company_name" :subtitle="`Buyer code ${customer.buyer_code}`">
            <template #actions>
                <Link :href="route('customers.edit', customer.id)" class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700">Edit</Link>
                <button type="button" class="rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50" @click="removeCustomer">Delete</button>
                <Link :href="route('sales-orders.create')" class="btn-primary px-3.5 py-2 text-sm font-medium text-white">New Order</Link>
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard label="Total Due" :value="money(summary.total_due)" :tone="summary.total_due > 0 ? 'warning' : 'success'" />
            <StatCard label="Oldest Overdue" :value="summary.oldest_overdue_days + ' days'" :tone="summary.oldest_overdue_days > customer.grace_period_days ? 'danger' : 'default'" />
            <StatCard label="Open Orders" :value="summary.open_orders" />
            <StatCard label="Lifetime Invoiced" :value="money(summary.lifetime_value)" />
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Credit Profile</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Credit limit</dt><dd class="font-medium">{{ money(customer.credit_limit) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Credit days</dt><dd class="font-medium">{{ customer.credit_days }} days</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Grace period</dt><dd class="font-medium">{{ customer.grace_period_days }} days</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Currency</dt><dd class="font-medium">{{ customer.currency }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Marketing owner</dt><dd class="font-medium">{{ customer.marketing_user?.name ?? '—' }}</dd></div>
                </dl>
            </section>

            <section class="erp-card p-5 lg:col-span-2">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Addresses &amp; Contact</h2>
                <div class="grid gap-4 text-sm sm:grid-cols-2">
                    <div><p class="text-xs font-medium uppercase text-slate-400">Billing</p><p class="mt-1 text-slate-700">{{ customer.billing_address ?? '—' }}</p></div>
                    <div><p class="text-xs font-medium uppercase text-slate-400">Delivery</p><p class="mt-1 text-slate-700">{{ customer.delivery_address ?? '—' }}</p></div>
                    <div><p class="text-xs font-medium uppercase text-slate-400">Phone</p><p class="mt-1 text-slate-700">{{ customer.phone ?? '—' }}</p></div>
                    <div><p class="text-xs font-medium uppercase text-slate-400">Email</p><p class="mt-1 text-slate-700">{{ customer.email ?? '—' }}</p></div>
                </div>
            </section>
        </div>

        <section class="mt-4 erp-card">
            <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-800">Recent Sales Orders</h2></div>
            <div class="divide-y divide-slate-100">
                <Link v-for="order in customer.sales_orders" :key="order.id" :href="route('sales-orders.show', order.id)" class="flex items-center justify-between px-4 py-3 hover:bg-slate-50">
                    <div>
                        <p class="text-sm font-medium text-slate-800">{{ order.order_number }}</p>
                        <p class="text-xs text-slate-500">PO {{ order.customer_po_number ?? '—' }} · {{ order.delivery_due_date }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-medium">{{ money(order.total_amount) }}</span>
                        <StatusBadge :status="order.status" />
                    </div>
                </Link>
                <p v-if="!customer.sales_orders.length" class="px-4 py-8 text-center text-sm text-slate-400">No orders yet.</p>
            </div>
        </section>
    </ErpLayout>
</template>
