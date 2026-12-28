<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

const props = defineProps<{ customers: any; filters: { search: string } }>();
const search = ref(props.filters.search ?? '');

const submit = () => router.get(route('customers.index'), { search: search.value }, { preserveState: true, replace: true });
const remove = (customer: any) => {
    if (confirm(`Delete customer "${customer.company_name}"?`)) {
        router.delete(route('customers.destroy', customer.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Customers" />
    <ErpLayout title="Customers">
        <PageHeader title="Customer Directory" subtitle="Buyer master data, credit limits and aging configuration.">
            <template #actions>
                <Link :href="route('customers.create')" class="btn-primary px-3.5 py-2 text-sm font-medium text-white">New Customer</Link>
            </template>
        </PageHeader>

        <div class="erp-toolbar">
            <div class="relative w-full max-w-sm">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input v-model="search" type="text" placeholder="Search company, buyer code or email…" class="w-full erp-input pl-9 text-sm" @keyup.enter="submit" />
            </div>
            <button class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700" @click="submit">Search</button>
        </div>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Buyer</th>
                            <th class="px-4 py-3">Contact</th>
                            <th class="px-4 py-3 text-right">Credit Limit</th>
                            <th class="px-4 py-3 text-right">Terms</th>
                            <th class="px-4 py-3 text-right">Orders</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="customer in customers.data" :key="customer.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ customer.company_name }}</p>
                                <p class="text-xs text-slate-500">{{ customer.buyer_code }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-slate-700">{{ customer.contact_person ?? '—' }}</p>
                                <p class="text-xs text-slate-500">{{ customer.email ?? customer.phone ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3 text-right">{{ Number(customer.credit_limit).toLocaleString() }} {{ customer.currency }}</td>
                            <td class="px-4 py-3 text-right">{{ customer.credit_days }}d <span class="text-xs text-slate-400">(+{{ customer.grace_period_days }} grace)</span></td>
                            <td class="px-4 py-3 text-right">{{ customer.sales_orders_count }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link :href="route('customers.show', customer.id)" class="text-xs font-medium text-slate-600 hover:text-slate-900">View</Link>
                                <Link :href="route('customers.edit', customer.id)" class="ml-3 text-xs font-medium text-slate-600 hover:text-slate-900">Edit</Link>
                                <button type="button" class="ml-3 text-xs font-medium text-rose-600 hover:text-rose-800" @click="remove(customer)">Delete</button>
                            </td>
                        </tr>
                        <tr v-if="!customers.data.length">
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">No customers found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="customers.links" :from="customers.from" :to="customers.to" :total="customers.total" />
        </div>
    </ErpLayout>
</template>
