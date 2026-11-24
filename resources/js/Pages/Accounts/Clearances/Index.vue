<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

defineProps<{ clearances: any }>();

const target = ref<any | null>(null);
const form = useForm({ override_reason: '' });
const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);

const openOverride = (clearance: any) => {
    target.value = clearance;
    form.reset();
};

const submitOverride = () => {
    if (!target.value) return;
    form.post(route('clearances.override', target.value.id), {
        preserveScroll: true,
        onSuccess: () => { target.value = null; form.reset(); },
    });
};
</script>

<template>
    <Head title="Accounts Clearances" />
    <ErpLayout title="Accounts Clearances">
        <PageHeader title="Accounts Clearances" subtitle="Credit checks gating dispatch: dues, overdue aging and credit control." />

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Clearance</th>
                            <th class="px-4 py-3">Order</th>
                            <th class="px-4 py-3">Buyer</th>
                            <th class="px-4 py-3 text-right">Order Value</th>
                            <th class="px-4 py-3 text-right">Customer Due</th>
                            <th class="px-4 py-3 text-right">Oldest Unpaid</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="clearance in clearances.data" :key="clearance.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ clearance.clearance_number }}</p>
                                <p class="text-xs text-slate-500">{{ clearance.evaluated_by?.name ?? 'System' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <Link :href="route('sales-orders.show', clearance.sales_order_id)" class="text-slate-700 hover:text-slate-900">{{ clearance.sales_order?.order_number }}</Link>
                                <p class="text-xs text-slate-500">{{ clearance.sales_order?.payment_terms }}</p>
                            </td>
                            <td class="px-4 py-3">{{ clearance.customer?.company_name }}</td>
                            <td class="px-4 py-3 text-right">{{ money(clearance.order_amount) }}</td>
                            <td class="px-4 py-3 text-right">{{ money(clearance.customer_total_due) }}</td>
                            <td class="px-4 py-3 text-right">{{ clearance.oldest_unpaid_age_days }}d</td>
                            <td class="px-4 py-3">
                                <StatusBadge :status="clearance.status" />
                                <p v-if="clearance.block_reason" class="mt-1 max-w-xs text-[11px] text-rose-600">{{ clearance.block_reason }}</p>
                                <p v-if="clearance.override_reason" class="mt-1 max-w-xs text-[11px] text-amber-700">Override: {{ clearance.override_reason }} ({{ clearance.overridden_by?.name }})</p>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button v-if="clearance.status === 'blocked'" class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100" @click="openOverride(clearance)">Override</button>
                            </td>
                        </tr>
                        <tr v-if="!clearances.data.length"><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-400">No clearances yet.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="clearances.links" :from="clearances.from" :to="clearances.to" :total="clearances.total" />
        </div>

        <div v-if="target" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="target = null">
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <h2 class="text-sm font-semibold text-slate-800">Override Clearance {{ target.clearance_number }}</h2>
                <p class="mt-1 text-xs text-slate-500">{{ target.block_reason }}</p>
                <form class="mt-4" @submit.prevent="submitOverride">
                    <label class="text-xs font-medium text-slate-600">Signed override reason (min 10 chars) *</label>
                    <textarea v-model="form.override_reason" rows="3" class="mt-1 block w-full erp-input text-sm" />
                    <p v-if="form.errors.override_reason" class="mt-1 text-xs text-rose-600">{{ form.errors.override_reason }}</p>
                    <div class="mt-4 flex justify-end gap-2">
                        <button type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700" @click="target = null">Cancel</button>
                        <button type="submit" :disabled="form.processing" class="rounded-lg bg-amber-600 px-3 py-2 text-sm font-medium text-white hover:bg-amber-500 disabled:opacity-50">Record Override</button>
                    </div>
                </form>
            </div>
        </div>
    </ErpLayout>
</template>
