<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

defineProps<{ challans: any }>();
</script>

<template>
    <Head title="Delivery Challans" />
    <ErpLayout title="Delivery Challans">
        <PageHeader title="Delivery Challans" subtitle="Dispatch documentation controlled by accounts clearance.">
            <template #actions>
                <Link :href="route('challans.create')" class="btn-primary px-3.5 py-2 text-sm font-medium text-white">New Challan</Link>
            </template>
        </PageHeader>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Challan</th>
                            <th class="px-4 py-3">Order</th>
                            <th class="px-4 py-3">Buyer</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3 text-right">Lines</th>
                            <th class="px-4 py-3 text-right">Quantity GG</th>
                            <th class="px-4 py-3 text-right">Cartons</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="challan in challans.data" :key="challan.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-800">{{ challan.challan_number }}</td>
                            <td class="px-4 py-3">{{ challan.sales_order?.order_number }}</td>
                            <td class="px-4 py-3">{{ challan.customer?.company_name }}</td>
                            <td class="px-4 py-3">{{ challan.challan_date }}</td>
                            <td class="px-4 py-3 text-right">{{ challan.items?.length ?? 0 }}</td>
                            <td class="px-4 py-3 text-right">{{ Number(challan.total_quantity_gg).toFixed(4) }}</td>
                            <td class="px-4 py-3 text-right">{{ challan.total_cartons }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="challan.status" /></td>
                            <td class="px-4 py-3 text-right space-x-2.5">
                                <a :href="route('challans.print', challan.id)" target="_blank" class="text-xs font-medium text-brand-600 hover:text-brand-700">Print</a>
                                <Link :href="route('challans.show', challan.id)" class="text-xs font-medium text-slate-600 hover:text-slate-900">Open</Link>
                            </td>
                        </tr>
                        <tr v-if="!challans.data.length"><td colspan="9" class="px-4 py-10 text-center text-sm text-slate-400">No delivery challans.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="challans.links" :from="challans.from" :to="challans.to" :total="challans.total" />
        </div>
    </ErpLayout>
</template>
