<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

defineProps<{ inspection: any }>();

const number = (value: number) => new Intl.NumberFormat('en-US').format(value ?? 0);
</script>

<template>
    <Head :title="inspection.inspection_number" />
    <ErpLayout :title="inspection.inspection_number">
        <PageHeader :title="inspection.inspection_number" :subtitle="`${inspection.production_job?.job_card_number} · ${inspection.production_order?.production_order_number ?? ''}`">
            <template #actions>
                <Link :href="route('qc-inspections.index')" class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700">Back</Link>
                <StatusBadge :status="inspection.status" />
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard label="Sample Size" :value="number(inspection.sample_size_pieces)" />
            <StatCard label="Passed" :value="number(inspection.passed_pieces)" tone="success" />
            <StatCard label="Rejected" :value="number(inspection.rejected_pieces)" tone="danger" />
            <StatCard label="Rework" :value="number(inspection.rework_pieces)" tone="warning" />
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Inspection Details</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Stage</dt><dd class="font-medium capitalize">{{ inspection.inspection_stage?.replace(/_/g, ' ') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Inspector</dt><dd class="font-medium">{{ inspection.inspector?.name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Style</dt><dd class="font-medium">{{ inspection.production_order?.sales_order_item?.button_style_code ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Colour</dt><dd class="font-medium">{{ inspection.production_order?.sales_order_item?.color_code ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Started</dt><dd class="font-medium">{{ inspection.started_at ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Completed</dt><dd class="font-medium">{{ inspection.completed_at ?? '—' }}</dd></div>
                </dl>
            </section>

            <section class="erp-card p-5 lg:col-span-2">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Observation</h2>
                <p class="text-sm text-slate-600">{{ inspection.remarks ?? 'No remarks recorded.' }}</p>
            </section>
        </div>

        <section class="mt-4 erp-panel">
            <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-800">Defect Breakdown</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Defect</th>
                            <th class="px-4 py-3">Severity</th>
                            <th class="px-4 py-3 text-right">Quantity</th>
                            <th class="px-4 py-3">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="result in inspection.results" :key="result.id">
                            <td class="px-4 py-3 font-medium text-slate-800">{{ result.defect_code?.code }}</td>
                            <td class="px-4 py-3">{{ result.defect_code?.name }}</td>
                            <td class="px-4 py-3 capitalize">{{ result.defect_code?.severity }}</td>
                            <td class="px-4 py-3 text-right text-rose-600">{{ number(result.quantity_pieces) }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ result.notes ?? '—' }}</td>
                        </tr>
                        <tr v-if="!inspection.results.length"><td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">No defects recorded.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </ErpLayout>
</template>
