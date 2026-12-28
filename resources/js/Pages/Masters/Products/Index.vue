<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

const props = defineProps<{ products: any; filters: { search: string } }>();
const search = ref(props.filters.search ?? '');
const submit = () => router.get(route('products.index'), { search: search.value }, { preserveState: true, replace: true });
const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const deactivateProduct = (product: any) => {
    if (confirm(`Deactivate product "${product.style_code}"?`)) {
        router.delete(route('products.destroy', product.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Products" />
    <ErpLayout title="Products">
        <PageHeader title="Button Catalogue" subtitle="Style codes, ligne sizes and standard price per gross.">
            <template #actions>
                <Link :href="route('products.create')" class="btn-primary px-3.5 py-2 text-sm font-medium text-white">New Product</Link>
            </template>
        </PageHeader>

        <div class="erp-toolbar">
            <div class="relative w-full max-w-sm">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input v-model="search" type="text" placeholder="Search style code or name…" class="w-full erp-input pl-9 text-sm" @keyup.enter="submit" />
            </div>
            <button class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700" @click="submit">Search</button>
        </div>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Style</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Ligne</th>
                            <th class="px-4 py-3">Holes / Finish</th>
                            <th class="px-4 py-3">Colour</th>
                            <th class="px-4 py-3 text-right">Price / GG</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="product in products.data" :key="product.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ product.style_code }}</p>
                                <p class="text-xs text-slate-500">{{ product.name }}</p>
                            </td>
                            <td class="px-4 py-3 capitalize">{{ product.button_type.replace(/_/g, ' ') }}</td>
                            <td class="px-4 py-3">{{ product.ligne }}L</td>
                            <td class="px-4 py-3 capitalize">{{ product.holes.replace(/_/g, ' ') }} / {{ product.finish }}</td>
                            <td class="px-4 py-3">{{ product.color ? `${product.color.code} · ${product.color.name}` : '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ money(product.default_price_per_gg) }}</td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-medium" :class="product.is_active ? 'text-emerald-600' : 'text-slate-400'">{{ product.is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link :href="route('products.edit', product.id)" class="text-xs font-medium text-slate-600 hover:text-slate-900">Edit</Link>
                                <button v-if="product.is_active" type="button" class="ml-3 text-xs font-medium text-rose-600 hover:text-rose-800" @click="deactivateProduct(product)">Deactivate</button>
                            </td>
                        </tr>
                        <tr v-if="!products.data.length"><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-400">No products found.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="products.links" :from="products.from" :to="products.to" :total="products.total" />
        </div>
    </ErpLayout>
</template>
