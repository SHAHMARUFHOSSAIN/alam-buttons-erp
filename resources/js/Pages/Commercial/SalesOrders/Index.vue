<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

const props = defineProps<{ orders: any; filters: { search: string; status: string }; statuses: string[] }>();
const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const page = usePage<{ auth: { user: any } }>();
const roles = computed<string[]>(() => (page.props.auth?.user?.roles ?? []).map((r: any) => r.name));
const canManageOrders = computed(() => roles.value.some((r) => ['Admin', 'Managing Director', 'Marketing', 'Merchandiser'].includes(r)));

const canModifyOrder = (order: any) => {
    return (
        canManageOrders.value &&
        order.status !== 'completed' &&
        Number(order.production_orders_count ?? 0) === 0 &&
        Number(order.challans_count ?? 0) === 0 &&
        Number(order.invoices_count ?? 0) === 0
    );
};

const removeOrder = (order: any) => {
    if (confirm(`Delete sales order "${order.order_number}"?`)) {
        router.delete(route('sales-orders.destroy', order.id), { preserveScroll: true });
    }
};

const submit = () => router.get(route('sales-orders.index'), { search: search.value, status: status.value }, { preserveState: true, replace: true });
const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
</script>

<template>
    <Head title="Sales Orders" />
    <ErpLayout title="Sales Orders">
        <PageHeader title="Sales Orders" subtitle="Buyer purchase orders from confirmation through delivery.">
            <template #actions>
                <Link :href="route('sales-orders.create')" class="btn-primary px-3.5 py-2 text-sm font-medium text-white">New Sales Order</Link>
            </template>
        </PageHeader>

        <div class="erp-toolbar">
            <div class="relative w-full max-w-sm">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input v-model="search" type="text" placeholder="Search order, PO or buyer…" class="w-full erp-input pl-9 text-sm" @keyup.enter="submit" />
            </div>
            <select v-model="status" class="erp-input text-sm" @change="submit">
                <option value="">All statuses</option>
                <option v-for="item in statuses" :key="item" :value="item">{{ item.replace(/_/g, ' ') }}</option>
            </select>
            <button class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700" @click="submit">Filter</button>
        </div>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Order</th>
                            <th class="px-4 py-3">Buyer</th>
                            <th class="px-4 py-3">PO / Due</th>
                            <th class="px-4 py-3 text-right">Items</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="order in orders.data" :key="order.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-800">{{ order.order_number }}</td>
                            <td class="px-4 py-3">
                                <p>{{ order.customer?.company_name }}</p>
                                <p class="text-xs text-slate-500">{{ order.customer?.buyer_code }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p>{{ order.customer_po_number ?? '—' }}</p>
                                <p class="text-xs text-slate-500">{{ order.delivery_due_date }}</p>
                            </td>
                            <td class="px-4 py-3 text-right">{{ order.items_count }}</td>
                            <td class="px-4 py-3 text-right font-medium">{{ money(order.total_amount) }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="order.status" /></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link :href="route('sales-orders.show', order.id)" class="text-xs font-medium text-slate-600 hover:text-slate-900">Open</Link>
                                <Link v-if="canModifyOrder(order)" :href="route('sales-orders.edit', order.id)" class="ml-3 text-xs font-medium text-slate-600 hover:text-slate-900">Edit</Link>
                                <button v-if="canModifyOrder(order)" type="button" class="ml-3 text-xs font-medium text-rose-600 hover:text-rose-800" @click="removeOrder(order)">Delete</button>
                            </td>
                        </tr>
                        <tr v-if="!orders.data.length"><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">No sales orders found.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="orders.links" :from="orders.from" :to="orders.to" :total="orders.total" />
        </div>
    </ErpLayout>
</template>
