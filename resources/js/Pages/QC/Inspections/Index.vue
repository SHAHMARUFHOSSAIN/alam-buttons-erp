<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

defineProps<{ inspections: any }>();
</script>

<template>
    <Head title="QC Inspections" />
    <ErpLayout title="QC Inspections">
        <PageHeader title="Quality Inspections" subtitle="Sampling, pass/fail and defect capture per production job.">
            <template #actions>
                <Link :href="route('qc-inspections.create')" class="btn-primary px-3.5 py-2 text-sm font-medium text-white">New Inspection</Link>
            </template>
        </PageHeader>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Inspection</th>
                            <th class="px-4 py-3">Job Card</th>
                            <th class="px-4 py-3">Production Order</th>
                            <th class="px-4 py-3">Stage</th>
                            <th class="px-4 py-3 text-right">Sample</th>
                            <th class="px-4 py-3 text-right">Passed / Rejected</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="inspection in inspections.data" :key="inspection.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-800">{{ inspection.inspection_number }}</td>
                            <td class="px-4 py-3">{{ inspection.production_job?.job_card_number ?? '—' }}</td>
                            <td class="px-4 py-3">{{ inspection.production_order?.production_order_number ?? '—' }}</td>
                            <td class="px-4 py-3 capitalize">{{ inspection.inspection_stage?.replace(/_/g, ' ') }}</td>
                            <td class="px-4 py-3 text-right">{{ inspection.sample_size_pieces }}</td>
                            <td class="px-4 py-3 text-right"><span class="text-emerald-600">{{ inspection.passed_pieces }}</span> / <span class="text-rose-600">{{ inspection.rejected_pieces }}</span></td>
                            <td class="px-4 py-3"><StatusBadge :status="inspection.status" /></td>
                            <td class="px-4 py-3 text-right"><Link :href="route('qc-inspections.show', inspection.id)" class="text-xs font-medium text-slate-600 hover:text-slate-900">Open</Link></td>
                        </tr>
                        <tr v-if="!inspections.data.length"><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-400">No inspections recorded.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="inspections.links" :from="inspections.from" :to="inspections.to" :total="inspections.total" />
        </div>
    </ErpLayout>
</template>
