<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

defineProps<{ samples: any }>();

const page = usePage<{ auth: { user: any } }>();
const roles = computed<string[]>(() => (page.props.auth?.user?.roles ?? []).map((r: any) => r.name));
const canManageSamples = computed(() => roles.value.some((r) => ['Admin', 'Managing Director', 'Marketing', 'Merchandiser'].includes(r)));

const removeSample = (sample: any) => {
    if (confirm(`Delete sample request "${sample.sample_number}"?`)) {
        router.delete(route('samples.destroy', sample.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Buyer Samples" />
    <ErpLayout title="Buyer Samples">
        <PageHeader title="Buyer Samples" subtitle="Lab development, recipe submission and approval.">
            <template #actions>
                <Link :href="route('samples.create')" class="btn-primary px-3.5 py-2 text-sm font-medium text-white">New Sample Request</Link>
            </template>
        </PageHeader>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Sample</th>
                            <th class="px-4 py-3">Buyer</th>
                            <th class="px-4 py-3">Style / Spec</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                            <th class="px-4 py-3 text-right">Recipes</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="sample in samples.data" :key="sample.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img v-if="sample.image_url" :src="sample.image_url" :alt="sample.sample_number" class="h-10 w-10 rounded-md border border-slate-200 object-cover" />
                                    <div v-else class="flex h-10 w-10 items-center justify-center rounded-md border border-dashed border-slate-200 text-[9px] text-slate-400">No img</div>
                                    <div>
                                        <p class="font-medium text-slate-800">{{ sample.sample_number }}</p>
                                        <p class="text-xs text-slate-500">Due {{ sample.due_date ?? '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">{{ sample.customer?.company_name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ sample.style_code }} · {{ sample.ligne }}L · {{ sample.holes }} · {{ sample.finish }}</td>
                            <td class="px-4 py-3 text-right">{{ sample.requested_quantity_pieces }} pcs</td>
                            <td class="px-4 py-3 text-right">{{ sample.recipes_count }}</td>
                            <td class="px-4 py-3">
                                <StatusBadge :status="sample.status" />
                                <div v-if="sample.process_notes" class="mt-1 max-w-xs text-[11px] text-slate-500 italic truncate" :title="sample.process_notes">
                                    "{{ sample.process_notes }}"
                                </div>
                                <div v-if="sample.stage_updated_by" class="text-[10px] text-slate-400">
                                    By: {{ sample.stage_updated_by.name }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <Link :href="route('samples.show', sample.id)" class="text-xs font-medium text-slate-600 hover:text-slate-900">Open</Link>
                                <Link v-if="canManageSamples" :href="route('samples.edit', sample.id)" class="ml-3 text-xs font-medium text-slate-600 hover:text-slate-900">Edit</Link>
                                <button v-if="canManageSamples" type="button" class="ml-3 text-xs font-medium text-rose-600 hover:text-rose-800" @click="removeSample(sample)">Delete</button>
                            </td>
                        </tr>
                        <tr v-if="!samples.data.length"><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">No sample requests.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="samples.links" :from="samples.from" :to="samples.to" :total="samples.total" />
        </div>
    </ErpLayout>
</template>
