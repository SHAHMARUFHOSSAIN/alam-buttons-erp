<script setup lang="ts">
import { computed, ref, onMounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import {
    Lock,
    FlaskConical,
    Plus,
    Trash2,
    Printer,
    CheckCircle2,
    AlertCircle,
    FileText,
    Info,
} from 'lucide-vue-next';

interface StoreMaterial {
    id: number;
    code: string;
    name: string;
    current_stock: number | string;
    uom: string;
    standard_cost: number | string;
    category?: { id: number; name: string; code: string };
}

const props = withDefaults(
    defineProps<{
        job: any;
        machines: any[];
        operators: any[];
        locked: boolean;
        previousJob: any | null;
        canOperate?: boolean;
        requiredRoleLabel?: string;
        storeMaterials?: StoreMaterial[];
    }>(),
    {
        canOperate: true,
        requiredRoleLabel: 'Authorized Operator',
        storeMaterials: () => [],
    }
);

const canEdit = computed(() => !props.locked && props.canOperate);

const number = (value: number | string | null | undefined) => new Intl.NumberFormat('en-US').format(Number(value ?? 0));
const num = (value: number | string | null | undefined, decimals = 3) =>
    Number(Number(value || 0).toFixed(decimals)).toLocaleString('en-US');
const stageLabel = (stage: string) => (stage ?? '').replace('STAGE_', '').replace(/_/g, ' ');
const inputClass = 'mt-1 block w-full erp-input text-sm';

const assignForm = useForm({
    machine_id: props.job.machine_id ?? null,
    assigned_operator_id: props.job.assigned_operator_id ?? null,
});
const saveAssignment = () => assignForm.post(route('production-jobs.assign', props.job.id), { preserveScroll: true });

const statusForm = useForm({ status: props.job.status });
const saveStatus = () => statusForm.post(route('production-jobs.status', props.job.id), { preserveScroll: true });

// Production Order Recipe context
const orderRecipe = computed(() => props.job.production_order?.recipe);
const allOrderBatches = computed(() =>
    (props.job.production_order?.jobs || []).flatMap((j: any) => j.chemical_batches || [])
);
const totalMixedResinKg = computed(() =>
    allOrderBatches.value.reduce((s: number, b: any) => s + Number(b.resin_kg || 0), 0)
);
const targetOrderResinKg = computed(() =>
    Number(orderRecipe.value?.total_resin_kg || (Number(props.job.production_order?.sales_order_item?.quantity_gg || 1) * 1.1))
);
const remainingResinKg = computed(() => Math.max(0, targetOrderResinKg.value - totalMixedResinKg.value));
const mixingProgressPct = computed(() =>
    targetOrderResinKg.value > 0
        ? Math.min(100, Math.round((totalMixedResinKg.value / targetOrderResinKg.value) * 100))
        : 0
);

const defaultResinMaterial = computed(() =>
    props.storeMaterials.find((m) => m.id === orderRecipe.value?.resin_material_id) ||
    props.storeMaterials.find((m) => m.code === 'UPR') ||
    props.storeMaterials[0]
);

const batchForm = useForm({
    resin_material_id: null as number | null,
    resin_kg: 20.0,
    gel_time_minutes: 8,
    items: [] as { material_id: number; ratio_pct: number }[],
    // Legacy fallbacks
    styrene_pct: 7.0,
    cobalt_pct: 0.3,
    mekp_pct: 1.5,
    pearl_pct: 1.0,
    pigment_pct: 1.0,
});

onMounted(() => {
    batchForm.resin_material_id = defaultResinMaterial.value?.id || null;

    if (orderRecipe.value && orderRecipe.value.items?.length) {
        batchForm.resin_kg = Number(orderRecipe.value.batch_resin_kg || 20);
        batchForm.gel_time_minutes = orderRecipe.value.gel_time_minutes ?? 8;
        batchForm.items = orderRecipe.value.items.map((it: any) => ({
            material_id: it.material_id,
            ratio_pct: Number(it.ratio_pct),
        }));
    } else {
        // Standard initial chemicals from store
        const sty = props.storeMaterials.find((m) => m.code === 'STY');
        const cob = props.storeMaterials.find((m) => m.code === 'COB');
        const mekp = props.storeMaterials.find((m) => m.code === 'MEKP');
        const prl = props.storeMaterials.find((m) => m.code === 'PRL');
        const pig = props.storeMaterials.find((m) => m.code === 'PIG') || props.storeMaterials.find((m) => m.category?.code === 'PIGMENT');

        const defs: { material_id: number; ratio_pct: number }[] = [];
        if (sty) defs.push({ material_id: sty.id, ratio_pct: 7.0 });
        if (cob) defs.push({ material_id: cob.id, ratio_pct: 0.3 });
        if (mekp) defs.push({ material_id: mekp.id, ratio_pct: 1.5 });
        if (prl) defs.push({ material_id: prl.id, ratio_pct: 1.0 });
        if (pig) defs.push({ material_id: pig.id, ratio_pct: 1.0 });
        batchForm.items = defs;
    }
});

const addBatchChemicalItem = () => {
    const firstMat = props.storeMaterials.find((m) => m.id !== batchForm.resin_material_id) || props.storeMaterials[0];
    if (firstMat) {
        batchForm.items.push({
            material_id: firstMat.id,
            ratio_pct: 1.0,
        });
    }
};

const removeBatchChemicalItem = (idx: number) => {
    batchForm.items.splice(idx, 1);
};

const getStoreMaterial = (id: number) => props.storeMaterials.find((m) => m.id === id);

const totalBatchKg = computed(() => {
    const resin = Number(batchForm.resin_kg || 0);
    const ingr = batchForm.items.reduce((s, it) => s + (resin * Number(it.ratio_pct || 0)) / 100, 0);
    return resin + ingr;
});

const issueBatch = () => {
    batchForm.post(route('production-jobs.batch', props.job.id), {
        preserveScroll: true,
        onSuccess: () => {
            // Keep recipe values intact for the next batch
        },
    });
};

const showOptionalPieceCount = ref(false);

const outputForm = useForm({
    input_quantity_pieces: props.job.input_quantity_pieces ?? 0,
    good_output_pieces: props.job.good_output_pieces ?? 0,
    defect_pieces: props.job.defect_pieces ?? 0,
    status: props.job.status === 'pending' ? 'in_progress' : props.job.status,
    remarks: '',
});
const saveOutput = () => outputForm.post(route('production-jobs.output', props.job.id), { preserveScroll: true });
</script>

<template>
    <Head :title="job.job_card_number" />
    <ErpLayout :title="job.job_card_number">
        <PageHeader
            :title="job.job_card_number"
            :subtitle="`${job.production_order?.production_order_number} · ${stageLabel(job.stage)} · ${job.production_order?.sales_order_item?.button_style_code}`"
        >
            <template #actions>
                <Link :href="route('production-orders.show', job.production_order_id)" class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700">Back to Order</Link>
                <span v-if="locked" class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                    <Lock class="h-3 w-3" /> Locked
                </span>
                <StatusBadge :status="job.status" />
            </template>
        </PageHeader>

        <div
            v-if="!canOperate"
            class="mb-4 flex items-start gap-3 overflow-hidden rounded-2xl border border-rose-200 bg-gradient-to-r from-rose-50 via-white to-white p-4 shadow-sm"
        >
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                <Lock class="h-4 w-4" />
            </span>
            <div>
                <p class="text-sm font-semibold text-rose-900">Restricted Stage Operation</p>
                <p class="mt-0.5 text-xs leading-5 text-rose-700">
                    This job belongs to <strong>{{ stageLabel(job.stage) }}</strong>. Only <strong>{{ requiredRoleLabel }}</strong> or System Administrator can perform assignments, status changes, or record output here. This page is read-only for your current role.
                </p>
            </div>
        </div>

        <div
            v-if="locked"
            class="mb-4 flex items-start gap-3 overflow-hidden rounded-2xl border border-amber-200 bg-gradient-to-r from-amber-50 via-white to-white p-4 shadow-sm"
        >
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                <Lock class="h-4 w-4" />
            </span>
            <div>
                <p class="text-sm font-semibold text-amber-900">Operation locked</p>
                <p class="mt-0.5 text-xs text-amber-700">
                    <span v-if="previousJob">Complete preceding job <strong>{{ previousJob.job_card_number }} ({{ stageLabel(previousJob.stage) }})</strong> before operating this card.</span>
                    <span v-else>This job has been completed or closed and is locked for data integrity.</span>
                </p>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Job Assignment</h2>
                <fieldset :disabled="!canEdit" :class="!canEdit ? 'opacity-60' : ''">
                    <form class="space-y-3" @submit.prevent="saveAssignment">
                        <div>
                            <label class="text-xs font-medium text-slate-600">Machine</label>
                            <select v-model="assignForm.machine_id" :class="inputClass">
                                <option :value="null">Unassigned</option>
                                <option v-for="m in machines" :key="m.id" :value="m.id">{{ m.code }} - {{ m.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-medium text-slate-600">Operator</label>
                            <select v-model="assignForm.assigned_operator_id" :class="inputClass">
                                <option :value="null">Unassigned</option>
                                <option v-for="op in operators" :key="op.id" :value="op.id">{{ op.name }}</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-primary w-full px-3 py-2 text-xs font-semibold text-white">Save Assignment</button>
                    </form>
                </fieldset>
            </section>

            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Status &amp; Timeline</h2>
                <fieldset :disabled="!canEdit" :class="!canEdit ? 'opacity-60' : ''">
                    <form class="space-y-3" @submit.prevent="saveStatus">
                        <div>
                            <label class="text-xs font-medium text-slate-600">Job Status</label>
                            <select v-model="statusForm.status" :class="inputClass">
                                <option value="pending">Pending</option>
                                <option value="in_progress">In progress</option>
                                <option value="paused">Paused</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <dl class="space-y-1 text-xs text-slate-500">
                            <div class="flex justify-between"><dt>Started</dt><dd class="font-medium text-slate-700">{{ job.started_at ?? '—' }}</dd></div>
                            <div class="flex justify-between"><dt>Completed</dt><dd class="font-medium text-slate-700">{{ job.completed_at ?? '—' }}</dd></div>
                        </dl>
                        <button type="submit" class="btn-primary w-full px-3 py-2 text-xs font-semibold text-white">Update Status</button>
                    </form>
                </fieldset>
            </section>

            <!-- Stage QC / Packing: Full Output Counting & Defect Classification -->
            <section v-if="job.stage === 'STAGE_QC_PACKING'" class="erp-card p-5">
                <div class="flex items-center justify-between mb-2">
                    <h2 class="text-sm font-semibold text-slate-800">Final Quality &amp; Output Pieces</h2>
                    <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">QC &amp; Packing Floor</span>
                </div>
                <p class="text-xs text-slate-500 mb-3">Count finished good buttons, record defects for scrap, and prepare for carton packing.</p>

                <fieldset :disabled="!canEdit" :class="!canEdit ? 'opacity-60' : ''">
                    <form class="grid grid-cols-2 gap-3" @submit.prevent="saveOutput">
                        <div class="col-span-2">
                            <label class="text-xs font-medium text-slate-600">Total Inspected / Input Pieces</label>
                            <input v-model.number="outputForm.input_quantity_pieces" type="number" min="0" :class="inputClass" />
                        </div>
                        <div>
                            <label class="text-xs font-medium text-slate-600">Good Output (Passed)</label>
                            <input v-model.number="outputForm.good_output_pieces" type="number" min="0" :class="inputClass" />
                        </div>
                        <div>
                            <label class="text-xs font-medium text-slate-600">Defect Pieces (Scrap/Rework)</label>
                            <input v-model.number="outputForm.defect_pieces" type="number" min="0" :class="inputClass" />
                        </div>
                        <div class="col-span-2">
                            <label class="text-xs font-medium text-slate-600">Remarks / Inspection Notes</label>
                            <input v-model="outputForm.remarks" placeholder="e.g. 100% shade match, passed inspection" :class="inputClass" />
                        </div>
                        <div class="col-span-2">
                            <button type="submit" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-500 shadow-sm">Save Output Pieces</button>
                        </div>
                    </form>
                </fieldset>
            </section>

            <!-- Intermediate Stages (STAGE_PM & STAGE_DESIGN): Piece Count Not Required -->
            <section v-else class="erp-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <h2 class="text-sm font-semibold text-slate-800">Operation Output Pieces</h2>
                        <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">Intermediate Operation</span>
                    </div>

                    <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 text-xs space-y-1.5">
                        <div class="flex items-center gap-1.5 font-semibold text-slate-800">
                            <Info class="h-4 w-4 text-brand-600 shrink-0" />
                            <span>Piece Counting Not Required Here</span>
                        </div>
                        <p class="text-slate-500 leading-relaxed">
                            In button manufacturing, individual pieces are not counted during chemical mixing, casting, blanking, turning, or tumbling. 
                            Progress is tracked by <strong>Job Status</strong> (In progress &rarr; Completed).
                        </p>
                        <p class="text-slate-500 leading-relaxed">
                            Final piece verification, defect sorting, polybag/carton packing, and extra buffer stock allocation take place at the <strong>Quality &amp; Packing stage</strong>.
                        </p>
                    </div>
                </div>

                <!-- Optional Collapse for logging manual count if desired -->
                <div class="mt-3 pt-2 border-t border-slate-100">
                    <button
                        type="button"
                        class="text-xs text-brand-600 hover:text-brand-700 font-semibold inline-flex items-center gap-1"
                        @click="showOptionalPieceCount = !showOptionalPieceCount"
                    >
                        <span>{{ showOptionalPieceCount ? '▲ Hide Manual Count Form' : '+ Optional: Record Estimated Pieces' }}</span>
                    </button>

                    <fieldset v-if="showOptionalPieceCount" :disabled="!canEdit" :class="!canEdit ? 'opacity-60' : ''" class="mt-3">
                        <form class="grid grid-cols-2 gap-3" @submit.prevent="saveOutput">
                            <div class="col-span-2">
                                <label class="text-xs font-medium text-slate-600">Estimated Input Pieces</label>
                                <input v-model.number="outputForm.input_quantity_pieces" type="number" min="0" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-xs font-medium text-slate-600">Good Output</label>
                                <input v-model.number="outputForm.good_output_pieces" type="number" min="0" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-xs font-medium text-slate-600">Defects</label>
                                <input v-model.number="outputForm.defect_pieces" type="number" min="0" :class="inputClass" />
                            </div>
                            <div class="col-span-2">
                                <label class="text-xs font-medium text-slate-600">Remarks</label>
                                <input v-model="outputForm.remarks" :class="inputClass" />
                            </div>
                            <div class="col-span-2">
                                <button type="submit" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-500">Save Estimated Output</button>
                            </div>
                        </form>
                    </fieldset>
                </div>
            </section>
        </div>

        <!-- STAGE_PM: Material Preparation & Chemical Batch Mixing with Full Order Requirements -->
        <div v-if="job.stage === 'STAGE_PM'" class="mt-4 space-y-4">
            <!-- Full Order Recipe Requisition Bar -->
            <div class="rounded-2xl border border-indigo-200 bg-gradient-to-r from-indigo-50 via-white to-purple-50 p-4 shadow-sm">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700">
                            <FlaskConical class="h-5 w-5" />
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900">
                                    Full Order Chemical Requirement: {{ num(targetOrderResinKg) }} kg Resin
                                </h3>
                                <span v-if="orderRecipe" class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                    Recipe Configured
                                </span>
                                <span v-else class="rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                                    Standard Formula
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mt-0.5">
                                Order: <strong>{{ job.production_order?.production_order_number }}</strong> &bull;
                                Target: {{ number(job.production_order?.planned_production_pieces) }} pcs &bull;
                                Mixed so far: <span class="font-bold text-indigo-700 font-mono">{{ num(totalMixedResinKg) }} kg</span> &bull;
                                Remaining to mix: <span class="font-bold text-rose-700 font-mono">{{ num(remainingResinKg) }} kg</span>
                            </p>
                        </div>
                    </div>

                    <!-- Print Requisition Slip Button -->
                    <div class="flex items-center gap-2">
                        <a
                            :href="route('production-orders.recipe.print', job.production_order_id)"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-rose-700 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-rose-800"
                            title="Take printed slip to Store Keeper to dispense raw materials"
                        >
                            <Printer class="h-3.5 w-3.5" />
                            <span>Print Store Requisition Slip</span>
                        </a>
                    </div>
                </div>

                <!-- Mixing Progress Bar -->
                <div class="mt-3">
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-emerald-500 transition-all duration-700"
                            :style="{ width: mixingProgressPct + '%' }"
                        />
                    </div>
                    <div class="mt-1 flex justify-between text-[10px] text-slate-500 font-medium">
                        <span>{{ allOrderBatches.length }} batch(es) mixed on floor</span>
                        <span>{{ mixingProgressPct }}% of total order resin requirement mixed</span>
                    </div>
                </div>
            </div>

            <!-- Dynamic Batch Mixing Grid -->
            <div class="grid gap-4 lg:grid-cols-2">
                <!-- Mix Batch Card -->
                <section class="erp-card p-5 border border-indigo-100 shadow-sm">
                    <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">Mix Chemical Batch</h2>
                            <p class="text-[11px] text-slate-500">Select store chemicals &amp; weigh ingredients for this batch</p>
                        </div>
                        <span class="rounded bg-indigo-50 px-2.5 py-1 text-xs font-bold font-mono text-indigo-700">
                            Batch ≈ {{ totalBatchKg.toFixed(3) }} kg
                        </span>
                    </div>

                    <fieldset :disabled="!canEdit" :class="!canEdit ? 'opacity-60' : ''">
                        <form class="space-y-3" @submit.prevent="issueBatch">
                            <!-- Base Resin Row -->
                            <div class="grid grid-cols-2 gap-3 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                                <div>
                                    <label class="text-xs font-semibold text-slate-700">Base Resin (from Store)</label>
                                    <select v-model="batchForm.resin_material_id" required class="mt-1 block w-full erp-input text-xs">
                                        <option v-for="mat in storeMaterials" :key="mat.id" :value="mat.id">
                                            [{{ mat.code }}] {{ mat.name }} ({{ num(mat.current_stock) }} {{ mat.uom }})
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-slate-700">Resin Weight (kg) *</label>
                                    <input
                                        v-model.number="batchForm.resin_kg"
                                        type="number"
                                        step="0.001"
                                        min="0.001"
                                        required
                                        :class="inputClass"
                                    />
                                    <span class="text-[10px] text-slate-400">Scale base resin weight</span>
                                </div>
                            </div>

                            <!-- Chemical Ingredients from Store -->
                            <div class="rounded-lg border border-slate-200 p-2.5 bg-white">
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-700">Chemical Ingredients</span>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded bg-indigo-50 px-2 py-1 text-[11px] font-semibold text-indigo-700 hover:bg-indigo-100"
                                        @click="addBatchChemicalItem"
                                    >
                                        <Plus class="h-3 w-3" />
                                        <span>Add Chemical</span>
                                    </button>
                                </div>

                                <div class="space-y-1.5 max-h-56 overflow-y-auto">
                                    <div
                                        v-for="(it, idx) in batchForm.items"
                                        :key="idx"
                                        class="flex items-center gap-2 rounded bg-slate-50 p-1.5 border border-slate-200 text-xs"
                                    >
                                        <!-- Material Selector -->
                                        <select v-model="it.material_id" required class="flex-1 erp-input text-xs py-1">
                                            <option v-for="mat in storeMaterials" :key="mat.id" :value="mat.id">
                                                [{{ mat.code }}] {{ mat.name }} (Stock: {{ num(mat.current_stock) }})
                                            </option>
                                        </select>
                                        <!-- Ratio % -->
                                        <div class="relative w-20 shrink-0">
                                            <input
                                                v-model.number="it.ratio_pct"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                max="100"
                                                required
                                                class="w-full erp-input text-xs py-1 pr-4 font-mono text-right"
                                            />
                                            <span class="absolute right-1 top-1 text-[10px] text-slate-400">%</span>
                                        </div>
                                        <!-- Computed Weight to Weigh -->
                                        <div class="w-24 shrink-0 text-right">
                                            <span class="font-mono font-bold text-slate-800 text-[11px]">
                                                {{ ((batchForm.resin_kg * (it.ratio_pct || 0)) / 100).toFixed(3) }} kg
                                            </span>
                                            <span class="block text-[9px] text-slate-400">
                                                ({{ ((batchForm.resin_kg * (it.ratio_pct || 0)) * 10).toFixed(0) }} g)
                                            </span>
                                        </div>
                                        <!-- Remove -->
                                        <button
                                            type="button"
                                            class="text-slate-400 hover:text-rose-600 p-1"
                                            @click="removeBatchChemicalItem(idx)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>

                                    <p v-if="!batchForm.items.length" class="text-center py-2 text-xs text-slate-400 italic">
                                        No chemicals added. Click "Add Chemical" to select from store.
                                    </p>
                                </div>
                            </div>

                            <!-- Reaction Times -->
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="text-xs font-medium text-slate-600">Gel Time (min)</label>
                                    <input v-model="batchForm.gel_time_minutes" type="number" min="1" :class="inputClass" />
                                </div>
                                <div class="flex items-end">
                                    <p class="text-xs text-slate-500">
                                        Total Mix: <strong class="text-slate-900 font-mono text-sm">{{ totalBatchKg.toFixed(3) }} kg</strong>
                                    </p>
                                </div>
                            </div>

                            <button
                                type="submit"
                                :disabled="batchForm.processing"
                                class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm font-bold text-white hover:bg-indigo-500 disabled:opacity-50 shadow"
                            >
                                Issue Batch &amp; Deduct Chemicals from Store
                            </button>
                        </form>
                    </fieldset>
                </section>

                <!-- Mixed Chemical Batches History -->
                <section class="erp-panel">
                    <div class="border-b border-slate-100 px-4 py-3 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">Chemical Batches Mixed</h2>
                            <p class="text-xs text-slate-400">Batches mixed for this job and auto-deducted</p>
                        </div>
                        <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-mono font-bold text-slate-700">
                            {{ job.chemical_batches.length }} batches
                        </span>
                    </div>
                    <div class="max-h-96 overflow-y-auto divide-y divide-slate-100">
                        <div v-for="batch in job.chemical_batches" :key="batch.id" class="px-4 py-3 hover:bg-slate-50/60">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-bold font-mono text-slate-800">{{ batch.batch_number }}</p>
                                    <p class="text-[11px] text-slate-400">
                                        Resin: {{ batch.resin_material?.name || 'UPR' }} &bull; {{ num(batch.resin_kg) }} kg
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs font-bold font-mono text-indigo-700">{{ num(batch.total_mixture_weight_kg) }} kg</p>
                                    <span class="text-[10px] text-slate-400">{{ batch.created_at ? new Date(batch.created_at).toLocaleDateString('en-GB') : '' }}</span>
                                </div>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <span
                                    v-for="issue in batch.issues"
                                    :key="issue.id"
                                    class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-mono font-medium text-slate-700 border border-slate-200"
                                >
                                    {{ issue.material?.code }}: {{ num(issue.quantity_kg, 3) }} kg
                                </span>
                            </div>
                        </div>
                        <p v-if="!job.chemical_batches.length" class="px-4 py-8 text-center text-sm text-slate-400">
                            No batches mixed yet for this job. Use the form to weigh and issue batches.
                        </p>
                    </div>
                </section>
            </div>
        </div>

        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <section class="erp-panel">
                <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-800">QC Inspections</h2></div>
                <div class="divide-y divide-slate-100">
                    <Link
                        v-for="inspection in job.inspections"
                        :key="inspection.id"
                        :href="route('qc-inspections.show', inspection.id)"
                        class="flex items-center justify-between px-4 py-3 hover:bg-slate-50"
                    >
                        <div>
                            <p class="text-sm font-medium text-slate-800">{{ inspection.inspection_number }}</p>
                            <p class="text-xs text-slate-500">{{ inspection.sample_size_pieces }} pcs · {{ inspection.inspection_stage?.replace(/_/g, ' ') }}</p>
                        </div>
                        <StatusBadge :status="inspection.status" />
                    </Link>
                    <div v-if="canEdit && job.stage === 'STAGE_QC_PACKING'" class="flex items-center justify-between px-4 py-3">
                        <p class="text-xs text-slate-500">Record a new quality check for this job</p>
                        <Link :href="route('qc-inspections.create', { job_id: job.id })" class="btn-primary px-3 py-1.5 text-xs font-semibold text-white">New Inspection</Link>
                    </div>
                    <p v-if="!job.inspections.length && (job.stage !== 'STAGE_QC_PACKING' || !canEdit)" class="px-4 py-8 text-center text-sm text-slate-400">No inspections recorded for this job.</p>
                </div>
            </section>

            <section class="erp-panel">
                <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-800">Recorded Scrap</h2></div>
                <div class="divide-y divide-slate-100">
                    <div v-for="scrap in job.scrap_records" :key="scrap.id" class="flex items-center justify-between px-4 py-3">
                        <div>
                            <p class="text-sm font-medium text-slate-800">{{ scrap.scrap_type?.replace(/_/g, ' ') }}</p>
                            <p class="text-xs text-slate-500">{{ scrap.reason ?? 'No reason recorded' }}</p>
                        </div>
                        <p class="text-sm font-semibold text-rose-600">{{ number(scrap.quantity_pieces) }} pcs</p>
                    </div>
                    <p v-if="!job.scrap_records.length" class="px-4 py-8 text-center text-sm text-slate-400">No scrap recorded for this job.</p>
                </div>
            </section>
        </div>
    </ErpLayout>
</template>
