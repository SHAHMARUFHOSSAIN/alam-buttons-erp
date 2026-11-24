<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

defineProps<{ packingOrders: any; pendingOrders: any[] }>();

const number = (value: number) => new Intl.NumberFormat('en-US').format(value ?? 0);
</script>

<template>
    <Head title="Packing" />
    <ErpLayout title="Packing">
        <PageHeader title="Packing &amp; Cartonisation" subtitle="Convert good output into polybags, cartons and finished-good lots.">
            <template #actions>
                <Link :href="route('packing.create')" class="btn-primary px-3.5 py-2 text-sm font-medium text-white">New Packing Run</Link>
            </template>
        </PageHeader>

        <div v-if="pendingOrders.length" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
            <p class="text-sm font-medium text-amber-800">Production orders ready for packing</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <Link v-for="order in pendingOrders" :key="order.id" :href="route('packing.create', { production_order_id: order.id })" class="rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100">
                    {{ order.production_order_number }} · {{ order.sales_order_item?.button_style_code }} · {{ number(order.target_quantity_pieces) }} pcs
                </Link>
            </div>
        </div>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Packing Order</th>
                            <th class="px-4 py-3">Style</th>
                            <th class="px-4 py-3 text-right">Pieces</th>
                            <th class="px-4 py-3 text-right">Polybags</th>
                            <th class="px-4 py-3 text-right">Cartons</th>
                            <th class="px-4 py-3">Packed By</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="pack in packingOrders.data" :key="pack.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ pack.packing_order_number }}</p>
                                <p class="text-xs text-slate-500">{{ pack.packed_at ?? '' }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <p class="font-semibold text-slate-800">{{ pack.production_order?.sales_order_item?.button_style_code }}</p>
                                <p class="text-xs text-slate-400">{{ pack.production_order?.sales_order_item?.color_code }}</p>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <p class="font-mono font-bold text-slate-900">{{ number(pack.total_pieces) }}</p>
                                <p class="text-[11px] font-mono text-slate-400">≈ {{ (Number(pack.total_pieces) / 1728).toFixed(2) }} GG</p>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-medium text-slate-700">
                                {{ number(pack.total_polybags) }} bags
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span v-if="pack.total_cartons > 0" class="font-mono font-bold text-slate-900">
                                    {{ number(pack.total_cartons) }} ctns
                                </span>
                                <span v-else class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800">
                                    🛍️ Polybag only
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ pack.packed_by?.name ?? '—' }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="pack.status" /></td>
                        </tr>
                        <tr v-if="!packingOrders.data.length"><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">No packing orders yet.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="packingOrders.links" :from="packingOrders.from" :to="packingOrders.to" :total="packingOrders.total" />
        </div>
    </ErpLayout>
</template>
