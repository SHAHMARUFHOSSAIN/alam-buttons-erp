<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{ jobs: any[]; defectCodes: any[]; selectedJobId: number | null }>();

const form = useForm({
    production_job_id: props.selectedJobId ?? null,
    inspection_stage: 'final_finish',
    sample_size_pieces: 100,
    rework_pieces: 0,
    remarks: '',
    defects: [] as { qc_defect_code_id: number | null; quantity_pieces: number; notes: string }[],
});

const addDefect = () => form.defects.push({ qc_defect_code_id: null, quantity_pieces: 0, notes: '' });
const removeDefect = (index: number) => form.defects.splice(index, 1);
const submit = () => form.post(route('qc-inspections.store'));
const inputClass = 'mt-1 block w-full erp-input text-sm';

const selectedJob = computed(() => props.jobs.find((job) => job.id === form.production_job_id));
</script>

<template>
    <Head title="New Inspection" />
    <ErpLayout title="New Inspection">
        <PageHeader title="New Quality Inspection" subtitle="Record sampling outcomes and defect breakdown for a job card." />
        <form class="space-y-6" @submit.prevent="submit">
            <section class="erp-card p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="lg:col-span-2">
                        <label class="text-xs font-medium text-slate-600">Production Job *</label>
                        <select v-model="form.production_job_id" :class="inputClass">
                            <option :value="null">— Select job card —</option>
                            <option v-for="job in jobs" :key="job.id" :value="job.id">
                                {{ job.job_card_number }} · {{ job.production_order?.sales_order_item?.button_style_code }} · {{ job.production_order?.sales_order_item?.color_code }}
                            </option>
                        </select>
                        <p v-if="form.errors.production_job_id" class="mt-1 text-xs text-rose-600">{{ form.errors.production_job_id }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Inspection Stage *</label>
                        <select v-model="form.inspection_stage" :class="inputClass">
                            <option value="chemical_casting">Chemical casting</option>
                            <option value="blank_turning">Blank turning</option>
                            <option value="drilling">Drilling</option>
                            <option value="polishing">Polishing</option>
                            <option value="final_finish">Final finish</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Sample Size (pcs) *</label>
                        <input v-model="form.sample_size_pieces" type="number" min="1" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Rework Pieces</label>
                        <input v-model="form.rework_pieces" type="number" min="0" :class="inputClass" />
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="text-xs font-medium text-slate-600">Remarks</label>
                        <input v-model="form.remarks" :class="inputClass" />
                    </div>
                </div>
                <p v-if="selectedJob" class="mt-3 text-xs text-slate-400">
                    Job stage {{ selectedJob.stage?.replace('STAGE_', '') }} · operation {{ selectedJob.operation_code }} · good output {{ selectedJob.good_output_pieces }} pcs
                </p>
            </section>

            <section class="erp-card">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-800">Defects</h2>
                    <button type="button" class="inline-flex items-center gap-1 btn-secondary px-3 py-1.5 text-xs font-medium text-slate-700" @click="addDefect">
                        <Plus class="h-3.5 w-3.5" /> Add defect
                    </button>
                </div>
                <div class="space-y-3 p-4">
                    <div v-for="(defect, index) in form.defects" :key="index" class="grid items-end gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3 sm:grid-cols-4">
                        <div class="sm:col-span-2">
                            <label class="text-[11px] font-medium text-slate-500">Defect code</label>
                            <select v-model="defect.qc_defect_code_id" :class="inputClass">
                                <option :value="null">— Select code —</option>
                                <option v-for="code in defectCodes" :key="code.id" :value="code.id">{{ code.code }} · {{ code.name }} ({{ code.severity }})</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[11px] font-medium text-slate-500">Quantity (pcs)</label>
                            <input v-model="defect.quantity_pieces" type="number" min="0" :class="inputClass" />
                        </div>
                        <div class="flex gap-2">
                            <input v-model="defect.notes" placeholder="Notes" :class="inputClass" />
                            <button type="button" class="mt-1 text-rose-500 hover:text-rose-700" @click="removeDefect(index)"><Trash2 class="h-4 w-4" /></button>
                        </div>
                    </div>
                    <p v-if="!form.defects.length" class="text-sm text-slate-400">No defects recorded — inspection will be evaluated as a clean pass.</p>
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button type="submit" :disabled="form.processing" class="btn-primary px-4 py-2 text-sm font-medium text-white disabled:opacity-50">Record Inspection</button>
                <Link :href="route('qc-inspections.index')" class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700">Cancel</Link>
            </div>
        </form>
    </ErpLayout>
</template>
