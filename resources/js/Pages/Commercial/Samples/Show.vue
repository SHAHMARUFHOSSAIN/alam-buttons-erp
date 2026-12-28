<script setup lang="ts">
import { computed, ref, onMounted } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    FlaskConical,
    Printer,
    Eye,
    EyeOff,
    DollarSign,
    TrendingUp,
    ShieldCheck,
    Plus,
    Trash2,
    CheckCircle2,
    X,
    AlertCircle,
    Layers,
    FileText,
    Lock,
    Factory,
    Briefcase,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

interface StoreMaterial {
    id: number;
    code: string;
    name: string;
    current_stock: number | string;
    uom: string;
    standard_cost?: number | string;
    category?: { id: number; name: string; code: string };
}

const props = withDefaults(
    defineProps<{
        sample: any;
        availableMaterials?: StoreMaterial[];
        canViewCosts?: boolean;
    }>(),
    {
        availableMaterials: () => [],
        canViewCosts: false,
    }
);

const page = usePage<{ auth: { user: any } }>();
const user = computed(() => page.props.auth?.user);
const roles = computed<string[]>(() => (user.value?.roles ?? []).map((r: any) => r.name));

const isAdmin = computed(() => roles.value.some((r) => ['Admin', 'Managing Director'].includes(r)));
const canUpdateProductionStage = computed(() => isAdmin.value || roles.value.some((r) => ['Production', 'Production Manager'].includes(r)));
const canUpdateBuyerDecision = computed(() => isAdmin.value || roles.value.some((r) => ['Marketing', 'Merchandiser'].includes(r)));

const isProduction = canUpdateProductionStage;
const isMarketing = canUpdateBuyerDecision;

const isProductionOnly = computed(() => canUpdateProductionStage.value && !isAdmin.value && !roles.value.some((r) => ['Marketing', 'Merchandiser'].includes(r)));
const isMarketingOnly = computed(() => canUpdateBuyerDecision.value && !isAdmin.value && !roles.value.some((r) => ['Production', 'Production Manager'].includes(r)));

// Privacy / Confidentiality Mode Toggle
const hideFinancials = ref(false);
const customWeightPerGg = ref<number | null>(null);

const prodStagesList = ['pending', 'lab_in_progress', 'in_casting', 'in_machining', 'in_polishing', 'sample_ready'];
const buyerStagesList = ['approved', 'rejected', 'converted'];

const productionForm = useForm({
    status: prodStagesList.includes(props.sample.status) ? props.sample.status : 'lab_in_progress',
    process_notes: props.sample.process_notes || '',
});

const buyerForm = useForm({
    status: buyerStagesList.includes(props.sample.status) ? props.sample.status : 'approved',
    process_notes: props.sample.process_notes || '',
});

const updateProductionStatus = () => {
    productionForm.post(route('samples.status', props.sample.id));
};

const updateBuyerDecision = () => {
    buyerForm.post(route('samples.status', props.sample.id));
};

const removeSample = () => {
    if (confirm(`Delete sample request "${props.sample.sample_number}"?`)) {
        router.delete(route('samples.destroy', props.sample.id));
    }
};

const stages = [
    { key: 'pending', label: '1. Request', hint: 'Initiated' },
    { key: 'lab_in_progress', label: '2. Lab Recipe', hint: 'Formulation' },
    { key: 'in_casting', label: '3. Casting', hint: 'Sheet/Rod' },
    { key: 'in_machining', label: '4. Machining', hint: 'Turning/Drill' },
    { key: 'in_polishing', label: '5. Polishing', hint: 'Barrel Shine' },
    { key: 'sample_ready', label: '6. Ready', hint: 'Sample Done' },
];

const currentStageIndex = computed(() => {
    const s = props.sample.status;
    if (['approved', 'rejected', 'converted'].includes(s)) return 6;
    const idx = stages.findIndex((st) => st.key === s);
    return idx >= 0 ? idx : 0;
});

// Active store materials grouped by category
const resinMaterials = computed(() =>
    props.availableMaterials.filter((m) => m.code === 'UPR' || m.code.startsWith('RES') || m.category?.code === 'RES')
);
const chemicalMaterials = computed(() => props.availableMaterials);

// Find default UPR or first resin
const defaultResin = computed(() =>
    props.availableMaterials.find((m) => m.code === 'UPR') || resinMaterials.value[0] || props.availableMaterials[0]
);

// Dynamic recipe form with store materials
const recipeForm = useForm({
    name: `${props.sample.style_code} Standard Formulation`,
    resin_material_id: null as number | null,
    resin_kg: 1.0,
    items: [] as { material_id: number; ratio_pct: number; quantity_kg?: number; notes: string }[],
    gel_time_minutes: 8,
    cure_time_minutes: 25,
    remarks: '',
});

// Initialize default standard chemical ingredients if available in store
onMounted(() => {
    if (defaultResin.value) {
        recipeForm.resin_material_id = defaultResin.value.id;
    }

    const sty = props.availableMaterials.find((m) => m.code === 'STY');
    const cob = props.availableMaterials.find((m) => m.code === 'COB');
    const mekp = props.availableMaterials.find((m) => m.code === 'MEKP');
    const prl = props.availableMaterials.find((m) => m.code === 'PRL');
    const pig = props.availableMaterials.find((m) => m.code === 'PIG') || props.availableMaterials.find((m) => m.category?.code === 'PIGMENT');

    const defaultItems: { material_id: number; ratio_pct: number; notes: string }[] = [];
    if (sty) defaultItems.push({ material_id: sty.id, ratio_pct: 7.0, notes: 'Styrene monomer' });
    if (cob) defaultItems.push({ material_id: cob.id, ratio_pct: 0.3, notes: 'Cobalt accelerator 6%' });
    if (mekp) defaultItems.push({ material_id: mekp.id, ratio_pct: 1.5, notes: 'MEKP hardener catalyst' });
    if (prl && props.sample.finish?.includes('pearl')) {
        defaultItems.push({ material_id: prl.id, ratio_pct: 1.0, notes: 'Pearl shimmer powder' });
    }
    if (pig) {
        defaultItems.push({ material_id: pig.id, ratio_pct: 1.0, notes: 'Color shade tint' });
    }

    if (defaultItems.length > 0) {
        recipeForm.items = defaultItems;
    }
});

const addChemicalItem = () => {
    const firstNonResin = props.availableMaterials.find((m) => m.id !== recipeForm.resin_material_id) || props.availableMaterials[0];
    if (firstNonResin) {
        recipeForm.items.push({
            material_id: firstNonResin.id,
            ratio_pct: 1.0,
            notes: '',
        });
    }
};

const removeChemicalItem = (idx: number) => {
    recipeForm.items.splice(idx, 1);
};

const getMaterial = (id: number) => props.availableMaterials.find((m) => m.id === id);

// Computed total recipe trial batch weight
const totalMaterialKg = computed(() => {
    const resin = Number(recipeForm.resin_kg || 0);
    const ingredientsWeight = recipeForm.items.reduce((sum, it) => sum + (resin * Number(it.ratio_pct || 0)) / 100, 0);
    return resin + ingredientsWeight;
});

const addRecipe = () => {
    recipeForm.post(route('samples.recipes.store', props.sample.id), {
        onSuccess: () => {
            // Keep resin, clear custom remarks
            recipeForm.remarks = '';
        },
    });
};

const approve = (id: number) => router.post(route('recipes.approve', id));

const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const num = (value: number | string | null | undefined, decimals = 3) =>
    Number(Number(value || 0).toFixed(decimals)).toLocaleString('en-US');
const inputClass = 'mt-1 block w-full erp-input text-sm';

// Recipe View Modal State
const viewingRecipe = ref<any | null>(null);
const openRecipeModal = (recipe: any) => {
    viewingRecipe.value = recipe;
};
const closeRecipeModal = () => {
    viewingRecipe.value = null;
};
// Dynamic Recipe Costing & Feasibility for the active formulation form
const currentFormulationCost = computed(() => {
    const resin = Number(recipeForm.resin_kg || 0);
    const resinMat = props.availableMaterials.find((m) => m.id === recipeForm.resin_material_id);
    const resinCost = resin * Number(resinMat?.standard_cost || 0);

    const ingredientsCost = recipeForm.items.reduce((sum, it) => {
        const mat = props.availableMaterials.find((m) => m.id === it.material_id);
        const qty = it.quantity_kg !== undefined ? Number(it.quantity_kg) : (resin * Number(it.ratio_pct || 0)) / 100;
        return sum + qty * Number(mat?.standard_cost || 0);
    }, 0);

    const totalCost = resinCost + ingredientsCost;
    const totalWeight = totalMaterialKg.value;
    const costPerKg = totalWeight > 0 ? totalCost / totalWeight : 0;

    const ligne = Number(props.sample.ligne || 24);
    const defaultWeightPerGg = Number((Math.pow(ligne / 24, 2) * 1.45).toFixed(3));
    const weightPerGg = customWeightPerGg.value && customWeightPerGg.value > 0 ? customWeightPerGg.value : defaultWeightPerGg;
    const costPerGg = costPerKg * weightPerGg;
    const targetPrice = Number(props.sample.target_price_per_gg || 0);
    const marginPerGg = targetPrice - costPerGg;
    const marginPct = targetPrice > 0 ? (marginPerGg / targetPrice) * 100 : 0;

    return {
        totalCost,
        costPerKg,
        weightPerGg,
        costPerGg,
        targetPrice,
        marginPerGg,
        marginPct,
    };
});
</script>

<template>
    <Head :title="sample.sample_number" />
    <ErpLayout :title="sample.sample_number">
        <PageHeader :title="sample.sample_number" :subtitle="`${sample.customer?.company_name} · requested by ${sample.requested_by?.name ?? '—'}`">
            <template #actions>
                <Link :href="route('samples.index')" class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700">Back</Link>
                <Link
                    v-if="isMarketing"
                    :href="route('samples.edit', sample.id)"
                    class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700"
                >
                    Edit
                </Link>
                <button
                    v-if="isMarketing"
                    type="button"
                    class="rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50"
                    @click="removeSample"
                >
                    Delete
                </button>
                <Link
                    v-if="sample.status === 'approved' && isMarketing"
                    :href="route('sales-orders.create')"
                    class="btn-primary px-3.5 py-2 text-sm font-medium text-white shadow-sm"
                >
                    Create Sales Order
                </Link>
            </template>
        </PageHeader>

        <!-- Visual Sample Manufacturing Pipeline Stepper -->
        <section class="mb-5 erp-card p-4">
            <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2">
                <div class="flex items-center gap-2">
                    <span class="flex h-2 w-2 rounded-full bg-brand-500 animate-pulse"></span>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Sample Manufacturing Pipeline (Stages 1–6: Production · Stage 7: Marketing)</h3>
                </div>
                <div class="text-[11px] font-semibold text-slate-500">
                    Stage {{ currentStageIndex + 1 }} of {{ stages.length + 1 }}
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                <div
                    v-for="(st, idx) in stages"
                    :key="st.key"
                    class="flex flex-col items-center justify-center rounded-lg border p-2 text-center transition-all relative"
                    :class="[
                        sample.status === st.key
                            ? 'border-indigo-500 bg-indigo-50/70 shadow-xs ring-2 ring-indigo-200'
                            : (idx < currentStageIndex
                                ? 'border-emerald-200 bg-emerald-50/50 text-emerald-800'
                                : 'border-slate-200 bg-slate-50/60 text-slate-400')
                    ]"
                >
                    <span class="text-[9px] font-bold uppercase tracking-wider text-indigo-600 mb-0.5">Production</span>
                    <div class="flex items-center gap-1">
                        <span
                            class="flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold"
                            :class="[
                                sample.status === st.key
                                    ? 'bg-indigo-600 text-white animate-pulse'
                                    : (idx < currentStageIndex ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600')
                            ]"
                        >
                            {{ idx < currentStageIndex ? '✓' : idx + 1 }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs font-bold" :class="sample.status === st.key ? 'text-indigo-950' : (idx < currentStageIndex ? 'text-emerald-900' : 'text-slate-600')">
                        {{ st.label }}
                    </p>
                    <p class="text-[10px]" :class="sample.status === st.key ? 'text-indigo-600 font-semibold' : 'text-slate-400'">
                        {{ st.hint }}
                    </p>
                </div>

                <!-- Final Buyer Decision Card in Stepper -->
                <div
                    class="flex flex-col items-center justify-center rounded-lg border p-2 text-center transition-all relative"
                    :class="[
                        sample.status === 'approved'
                            ? 'border-emerald-500 bg-emerald-50 text-emerald-900 ring-2 ring-emerald-200'
                            : (sample.status === 'rejected'
                                ? 'border-rose-500 bg-rose-50 text-rose-900 ring-2 ring-rose-200'
                                : (sample.status === 'converted'
                                    ? 'border-indigo-500 bg-indigo-50 text-indigo-900 ring-2 ring-indigo-200'
                                    : 'border-slate-200 bg-slate-50/60 text-slate-400'))
                    ]"
                >
                    <span class="text-[9px] font-bold uppercase tracking-wider text-emerald-700 mb-0.5">Marketing</span>
                    <div class="flex items-center gap-1">
                        <span
                            class="flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold"
                            :class="[
                                sample.status === 'approved' ? 'bg-emerald-600 text-white' :
                                (sample.status === 'rejected' ? 'bg-rose-600 text-white' :
                                (sample.status === 'converted' ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-600'))
                            ]"
                        >
                            {{ ['approved', 'converted'].includes(sample.status) ? '✓' : (sample.status === 'rejected' ? '✕' : '7') }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs font-bold">
                        {{
                            sample.status === 'approved' ? 'Buyer Approved' :
                            (sample.status === 'rejected' ? 'Buyer Rejected' :
                            (sample.status === 'converted' ? 'Converted to Order' : 'Buyer Decision'))
                        }}
                    </p>
                    <p class="text-[10px]" :class="['approved', 'converted'].includes(sample.status) ? 'text-emerald-700 font-semibold' : 'text-slate-400'">
                        {{ ['approved', 'rejected', 'converted'].includes(sample.status) ? 'Commercial Done' : 'Awaiting Buyer' }}
                    </p>
                </div>
            </div>
        </section>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Sample Specification</h2>
                <a v-if="sample.image_url" :href="sample.image_url" target="_blank" rel="noopener" class="mb-3 block">
                    <img :src="sample.image_url" alt="Sample reference" class="h-44 w-full rounded-lg border border-slate-200 object-cover" />
                </a>
                <div v-else class="mb-3 flex h-32 items-center justify-center rounded-lg border border-dashed border-slate-200 text-xs text-slate-400">No reference image uploaded</div>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Style</dt><dd class="font-medium font-mono">{{ sample.style_code }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Type</dt><dd class="font-medium capitalize">{{ sample.button_type?.replace(/_/g, ' ') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Ligne / holes</dt><dd class="font-medium">{{ sample.ligne }}L · {{ sample.holes?.replace('_', ' ') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Colour / finish</dt><dd class="font-medium">{{ sample.color_name ?? '—' }} · {{ sample.finish }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Requested qty</dt><dd class="font-medium">{{ sample.requested_quantity_pieces }} pcs</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Target price</dt><dd class="font-medium">{{ money(sample.target_price_per_gg) }} / GG</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Due date</dt><dd class="font-medium">{{ sample.due_date ?? '—' }}</dd></div>
                </dl>
            </section>

            <!-- Status & Process Stage Section -->
            <section class="erp-card p-5 flex flex-col justify-between">
                <div>
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-800">Process Stage &amp; Decision</h2>
                        <StatusBadge :status="sample.status" />
                    </div>

                    <!-- Latest Progress / Floor Note Banner -->
                    <div v-if="sample.process_notes" class="mb-3.5 rounded-lg bg-indigo-50/70 border border-indigo-100 p-2.5 text-xs">
                        <div class="flex items-center justify-between font-semibold text-indigo-900">
                            <span>Latest Floor / Process Note:</span>
                            <span v-if="sample.stage_updated_by" class="text-[10px] text-indigo-600 font-normal">
                                by {{ sample.stage_updated_by.name }}
                            </span>
                        </div>
                        <p class="mt-1 text-slate-700 italic">"{{ sample.process_notes }}"</p>
                    </div>

                    <!-- 1. Factory Floor Process Update (Production Team ONLY) -->
                    <div v-if="canUpdateProductionStage" class="rounded-xl border border-indigo-100 bg-indigo-50/30 p-3.5 mb-3">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-indigo-950 flex items-center gap-1.5">
                                <Factory class="h-3.5 w-3.5 text-indigo-600" />
                                Factory Manufacturing Stage (1 to 6)
                            </span>
                            <span class="rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700">Production Only</span>
                        </div>
                        <form class="space-y-2.5" @submit.prevent="updateProductionStatus">
                            <div>
                                <select v-model="productionForm.status" :class="inputClass" class="text-xs font-medium">
                                    <option value="pending">1. Request Initiated (Awaiting Lab Formulation)</option>
                                    <option value="lab_in_progress">2. Lab Recipe Formulation &amp; Trials</option>
                                    <option value="in_casting">3. Sheet / Rod Liquid Resin Casting</option>
                                    <option value="in_machining">4. Blank Turning, Drilling &amp; Faceting</option>
                                    <option value="in_polishing">5. Barrel Lustering &amp; Polishing</option>
                                    <option value="sample_ready">6. Sample Ready for Buyer Presentation</option>
                                </select>
                            </div>

                            <div>
                                <textarea
                                    v-model="productionForm.process_notes"
                                    rows="2"
                                    :class="inputClass"
                                    class="text-xs"
                                    placeholder="Production observations (e.g. Masterbatch color matched, 100 pcs turned on line 2, sent to polishing)..."
                                ></textarea>
                            </div>

                            <div class="flex justify-end pt-0.5">
                                <button
                                    type="submit"
                                    :disabled="productionForm.processing"
                                    class="btn-primary px-3 py-1.5 text-xs font-semibold text-white shadow-xs inline-flex items-center gap-1"
                                >
                                    <span v-if="productionForm.processing">Saving...</span>
                                    <span v-else>Update Factory Stage</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Locked note for Marketing users regarding factory stages -->
                    <div v-else-if="isMarketingOnly" class="rounded-lg border border-slate-200 bg-slate-50/80 p-2.5 mb-3 text-[11px] text-slate-500 flex items-start gap-2">
                        <Lock class="h-4 w-4 text-slate-400 shrink-0 mt-0.5" />
                        <div>
                            <span class="font-semibold text-slate-700">Factory Stages (1–6) Locked:</span>
                            Manufacturing progress (Lab Formulation &rarr; Casting &rarr; Machining &rarr; Polishing &rarr; Ready) is controlled exclusively by the Production team.
                        </div>
                    </div>

                    <!-- 2. Buyer Decision Update (Marketing Team ONLY) -->
                    <div v-if="canUpdateBuyerDecision" class="rounded-xl border border-emerald-100 bg-emerald-50/30 p-3.5">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-emerald-950 flex items-center gap-1.5">
                                <Briefcase class="h-3.5 w-3.5 text-emerald-600" />
                                Buyer Decision (Stage 7)
                            </span>
                            <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">Marketing Only</span>
                        </div>
                        <form class="space-y-2.5" @submit.prevent="updateBuyerDecision">
                            <div>
                                <select v-model="buyerForm.status" :class="inputClass" class="text-xs font-medium">
                                    <option value="approved">Approved by Buyer</option>
                                    <option value="rejected">Rejected by Buyer</option>
                                    <option value="converted">Converted to Bulk Sales Order</option>
                                </select>
                            </div>

                            <div>
                                <textarea
                                    v-model="buyerForm.process_notes"
                                    rows="2"
                                    :class="inputClass"
                                    class="text-xs"
                                    placeholder="Buyer feedback remarks (e.g. Buyer approved shade, placed bulk order for 5,000 GG)..."
                                ></textarea>
                            </div>

                            <div class="flex justify-end pt-0.5">
                                <button
                                    type="submit"
                                    :disabled="buyerForm.processing"
                                    class="btn-primary bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white shadow-xs inline-flex items-center gap-1"
                                >
                                    <span v-if="buyerForm.processing">Saving...</span>
                                    <span v-else>Record Buyer Decision</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Locked note for Production users regarding buyer decisions -->
                    <div v-else-if="isProductionOnly" class="rounded-lg border border-slate-200 bg-slate-50/80 p-2.5 text-[11px] text-slate-500 flex items-start gap-2">
                        <Lock class="h-4 w-4 text-slate-400 shrink-0 mt-0.5" />
                        <div>
                            <span class="font-semibold text-slate-700">Buyer Decision Locked:</span>
                            Approval, Rejection, and Conversion to Sales Order are updated exclusively by the Marketing team after buyer review.
                        </div>
                    </div>
                </div>
            </section>

            <StatCard label="Lab Recipes" :value="sample.recipes.length" hint="Store chemicals formulated" />
        </div>

        <!-- Lab Recipes Table -->
        <section class="mt-4 erp-panel">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Lab Recipes &amp; Trials (Production)</h2>
                    <p class="text-xs text-slate-400">Chemical formulations submitted for this sample style</p>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        v-if="canViewCosts"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 shadow-2xs hover:bg-slate-50 hover:text-slate-900 transition-colors"
                        @click="hideFinancials = !hideFinancials"
                        :title="hideFinancials ? 'Reveal Financial Numbers' : 'Mask/Blur Financial Numbers'"
                    >
                        <component :is="hideFinancials ? EyeOff : Eye" class="h-3.5 w-3.5 text-slate-500" />
                        <span>{{ hideFinancials ? 'Confidential (Hidden)' : 'Confidential Mode' }}</span>
                    </button>
                    <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">
                        {{ sample.recipes.length }} Formulations
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Recipe Code</th>
                            <th class="px-4 py-3">Base Resin</th>
                            <th class="px-4 py-3">Chemical Ingredients</th>
                            <th class="px-4 py-3 text-right">Batch Wt</th>
                            <th v-if="canViewCosts" class="px-4 py-3 text-right">Cost / GG</th>
                            <th v-if="canViewCosts" class="px-4 py-3 text-right">Margin</th>
                            <th class="px-4 py-3 text-center">Reaction</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="recipe in sample.recipes" :key="recipe.id" class="hover:bg-slate-50/60">
                            <td class="px-4 py-3">
                                <p class="font-bold font-mono text-slate-900">{{ recipe.recipe_code }}</p>
                                <p class="text-xs text-slate-500">{{ recipe.name }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-800">{{ recipe.resin_material?.name || 'Resin (Polyster)' }}</span>
                                <span class="block text-xs font-mono text-slate-500">{{ num(recipe.resin_kg) }} kg</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1 max-w-md">
                                    <template v-if="recipe.items && recipe.items.length">
                                        <span
                                            v-for="it in recipe.items"
                                            :key="it.id"
                                            class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 border border-slate-200"
                                        >
                                            <span class="font-bold text-slate-900 mr-1">{{ it.material?.code }}:</span>
                                            {{ Number(it.ratio_pct).toFixed(1) }}%
                                        </span>
                                    </template>
                                    <template v-else>
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">STY: {{ Number(recipe.styrene_pct).toFixed(1) }}%</span>
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">COB: {{ Number(recipe.cobalt_pct).toFixed(2) }}%</span>
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">MEKP: {{ Number(recipe.mekp_pct).toFixed(1) }}%</span>
                                        <span v-if="Number(recipe.pearl_pct) > 0" class="rounded bg-purple-50 text-purple-700 px-1.5 py-0.5 text-[11px]">Pearl: {{ Number(recipe.pearl_pct).toFixed(1) }}%</span>
                                        <span v-if="Number(recipe.pigment_pct) > 0" class="rounded bg-rose-50 text-rose-700 px-1.5 py-0.5 text-[11px]">Pigment: {{ Number(recipe.pigment_pct).toFixed(1) }}%</span>
                                    </template>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-slate-800">
                                {{ num(recipe.resin_kg * (1 + (recipe.items && recipe.items.length ? recipe.items.reduce((s: number, i: any) => s + Number(i.ratio_pct || 0), 0) : (Number(recipe.styrene_pct) + Number(recipe.cobalt_pct) + Number(recipe.mekp_pct) + Number(recipe.pearl_pct) + Number(recipe.pigment_pct))) / 100)) }} kg
                            </td>
                            <td v-if="canViewCosts" class="px-4 py-3 text-right font-mono" :class="hideFinancials ? 'blur-xs select-none opacity-40' : ''">
                                <span class="font-bold text-slate-900">${{ recipe.feasibility?.material_cost_per_gg ?? '—' }}</span>
                                <span class="block text-[10px] text-slate-400">(${{ recipe.feasibility?.cost_per_kg ?? '—' }}/kg)</span>
                            </td>
                            <td v-if="canViewCosts" class="px-4 py-3 text-right font-mono text-xs" :class="hideFinancials ? 'blur-xs select-none opacity-40' : ''">
                                <span
                                    v-if="recipe.feasibility && recipe.feasibility.target_price_per_gg > 0"
                                    :class="recipe.feasibility.margin_percentage >= 0 ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-rose-700 bg-rose-50 border-rose-200'"
                                    class="inline-flex items-center px-1.5 py-0.5 rounded font-bold border text-[11px]"
                                >
                                    {{ recipe.feasibility.margin_percentage }}%
                                </span>
                                <span v-else class="text-slate-400">—</span>
                            </td>
                            <td class="px-4 py-3 text-center text-xs text-slate-600">
                                <span class="font-mono">{{ recipe.gel_time_minutes ?? '8' }}m gel</span> ·
                                <span class="font-mono">{{ recipe.cure_time_minutes ?? '25' }}m cure</span>
                            </td>
                            <td class="px-4 py-3"><StatusBadge :status="recipe.status" /></td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                                    @click="openRecipeModal(recipe)"
                                >
                                    <Eye class="h-3.5 w-3.5" />
                                    <span>View</span>
                                </button>
                                <a
                                    :href="route('samples.recipes.print', recipe.id)"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-rose-700 hover:text-rose-900"
                                >
                                    <Printer class="h-3.5 w-3.5" />
                                    <span>Print</span>
                                </a>
                                <button
                                    v-if="recipe.status !== 'approved' && (isMarketing || isAdmin)"
                                    class="text-xs font-semibold text-emerald-600 hover:text-emerald-800 ml-2"
                                    @click="approve(recipe.id)"
                                >
                                    Buyer Approve
                                </button>
                                <span v-else class="text-xs text-slate-400 ml-1">
                                    {{ recipe.approved_by?.name ? '✓ ' + recipe.approved_by.name : '' }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!sample.recipes.length">
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-400">
                                No recipes submitted by production lab yet. Use the form below to select chemicals from the store.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Submit New Recipe Form (Production Team Action with Full Store Inventory Selection) -->
        <section v-if="isProduction || isAdmin" class="mt-4 erp-card p-5 border border-indigo-100 shadow-sm">
            <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                        <FlaskConical class="h-4 w-4" />
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">
                            Production Lab: Formulate &amp; Forward New Recipe
                        </h2>
                        <p class="text-xs text-slate-500">
                            Select chemicals directly from the factory store inventory to formulate this sample recipe.
                        </p>
                    </div>
                </div>
                <span class="text-xs font-mono font-bold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-md">
                    Total Trial Mix: {{ totalMaterialKg.toFixed(3) }} kg
                </span>
            </div>

            <form @submit.prevent="addRecipe" class="space-y-4">
                <!-- Row 1: Recipe Meta & Base Resin Selection -->
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="lg:col-span-2">
                        <label class="text-xs font-semibold text-slate-700">Recipe Name *</label>
                        <input v-model="recipeForm.name" required :class="inputClass" placeholder="e.g. Standard 18L Pearl Black" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Base Resin (from Store) *</label>
                        <select v-model="recipeForm.resin_material_id" required :class="inputClass">
                            <option v-for="mat in availableMaterials" :key="mat.id" :value="mat.id">
                                [{{ mat.code }}] {{ mat.name }} (Stock: {{ num(mat.current_stock) }} {{ mat.uom }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Resin Weight (kg) *</label>
                        <input v-model="recipeForm.resin_kg" type="number" step="0.001" min="0.001" required :class="inputClass" />
                    </div>
                </div>

                <!-- Live Recipe Cost & Margin Feasibility (Confidential: visible only to authorized roles) -->
                <div v-if="canViewCosts" class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-2xs">
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-md bg-emerald-100 text-emerald-800">
                                <DollarSign class="h-3.5 w-3.5" />
                            </span>
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-950">
                                    Live Formulation Costing &amp; Feasibility (Confidential)
                                </h4>
                                <p class="text-[11px] text-emerald-700">
                                    Estimated chemical costs based on store purchase standard rates
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-600 border border-emerald-200 shadow-2xs hover:bg-slate-50"
                                @click="hideFinancials = !hideFinancials"
                            >
                                <component :is="hideFinancials ? EyeOff : Eye" class="h-3 w-3" />
                                <span>{{ hideFinancials ? 'Reveal' : 'Mask' }}</span>
                            </button>
                            <span class="text-[11px] font-mono font-bold text-emerald-900 bg-emerald-100/80 px-2 py-0.5 rounded">
                                Mix Cost: ${{ currentFormulationCost.totalCost.toFixed(2) }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6 text-xs" :class="hideFinancials ? 'blur-xs select-none opacity-40' : ''">
                        <div class="rounded-lg bg-white p-2.5 border border-emerald-100 shadow-2xs">
                            <span class="text-slate-500 block text-[10px] uppercase font-bold">Liquid Mix Rate</span>
                            <span class="font-bold text-slate-900 font-mono text-sm">
                                ${{ currentFormulationCost.costPerKg.toFixed(2) }} / kg
                            </span>
                            <span class="block text-[10px] text-slate-400">Total: {{ totalMaterialKg.toFixed(3) }} kg</span>
                        </div>

                        <div class="rounded-lg bg-white p-2.5 border border-emerald-100 shadow-2xs">
                            <span class="text-slate-500 block text-[10px] uppercase font-bold">Est. Wt / GG</span>
                            <div class="flex items-center gap-1 mt-0.5">
                                <input
                                    v-model.number="customWeightPerGg"
                                    type="number"
                                    step="0.05"
                                    min="0.1"
                                    :placeholder="currentFormulationCost.weightPerGg.toString()"
                                    class="w-16 rounded border border-slate-300 px-1 py-0.5 text-xs font-mono font-bold text-slate-800"
                                />
                                <span class="text-[11px] font-bold text-slate-600">kg/GG</span>
                            </div>
                            <span class="block text-[10px] text-slate-400">({{ sample.ligne || 24 }}L standard)</span>
                        </div>

                        <div class="rounded-lg bg-white p-2.5 border border-emerald-100 shadow-2xs">
                            <span class="text-slate-500 block text-[10px] uppercase font-bold">Raw Chemical / GG</span>
                            <span class="font-bold text-rose-700 font-mono text-sm">
                                ${{ currentFormulationCost.costPerGg.toFixed(2) }}
                            </span>
                            <span class="block text-[10px] text-slate-400">Cost per Great Gross</span>
                        </div>

                        <div class="rounded-lg bg-white p-2.5 border border-emerald-100 shadow-2xs">
                            <span class="text-slate-500 block text-[10px] uppercase font-bold">Buyer Target Price</span>
                            <span class="font-bold text-slate-900 font-mono text-sm">
                                ${{ currentFormulationCost.targetPrice.toFixed(2) }}
                            </span>
                            <span class="block text-[10px] text-slate-400">per Great Gross</span>
                        </div>

                        <div class="rounded-lg bg-white p-2.5 border border-emerald-100 shadow-2xs">
                            <span class="text-slate-500 block text-[10px] uppercase font-bold">Material Gross Profit</span>
                            <span class="font-bold font-mono text-sm" :class="currentFormulationCost.marginPerGg >= 0 ? 'text-emerald-700' : 'text-rose-600'">
                                ${{ currentFormulationCost.marginPerGg.toFixed(2) }} / GG
                            </span>
                            <span class="block text-[10px] text-slate-400">Quotation spread</span>
                        </div>

                        <div class="rounded-lg bg-white p-2.5 border border-emerald-100 shadow-2xs">
                            <span class="text-slate-500 block text-[10px] uppercase font-bold">Material Margin</span>
                            <span class="font-bold font-mono text-sm" :class="currentFormulationCost.marginPct >= 0 ? 'text-emerald-700' : 'text-rose-600'">
                                {{ currentFormulationCost.marginPct.toFixed(1) }}%
                            </span>
                            <span class="block text-[10px] text-slate-400">Gross chemical margin</span>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Dynamic Chemical Ingredients Selector -->
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                Chemical Ingredients from Store Inventory
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                Add any Styrene, Cobalt, MEKP, Taiwan Pigment colors, Pearl powder, or Wax from store stock.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow hover:bg-indigo-700"
                            @click="addChemicalItem"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            <span>Add Chemical from Store</span>
                        </button>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="(item, idx) in recipeForm.items"
                            :key="idx"
                            class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 rounded-lg bg-white p-2 border border-slate-200 shadow-sm"
                        >
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-bold text-slate-600">
                                {{ idx + 1 }}
                            </span>
                            <!-- Chemical Picker -->
                            <div class="flex-1 min-w-0">
                                <select v-model="item.material_id" required class="block w-full erp-input text-xs py-1.5">
                                    <option v-for="mat in availableMaterials" :key="mat.id" :value="mat.id">
                                        [{{ mat.code }}] {{ mat.name }} — Stock: {{ num(mat.current_stock) }} {{ mat.uom }} ({{ mat.category?.name || 'Chemical' }})
                                    </option>
                                </select>
                            </div>
                            <!-- Ratio % of Resin -->
                            <div class="w-32 shrink-0">
                                <div class="relative">
                                    <input
                                        v-model.number="item.ratio_pct"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        required
                                        placeholder="Ratio %"
                                        class="block w-full erp-input text-xs py-1.5 pr-6 font-mono text-right"
                                    />
                                    <span class="absolute right-2 top-2 text-xs text-slate-400">%</span>
                                </div>
                            </div>
                            <!-- Calculated Trial Weight -->
                            <div class="w-28 shrink-0 text-right">
                                <span class="text-xs font-mono font-bold text-slate-800">
                                    {{ ((recipeForm.resin_kg * (item.ratio_pct || 0)) / 100).toFixed(4) }} kg
                                </span>
                                <span class="block text-[10px] text-slate-400">
                                    ({{ ((recipeForm.resin_kg * (item.ratio_pct || 0)) * 10).toFixed(1) }} g)
                                </span>
                            </div>
                            <!-- Notes / Purpose -->
                            <div class="w-44 shrink-0">
                                <input
                                    v-model="item.notes"
                                    type="text"
                                    placeholder="Notes (e.g. Red tint)"
                                    class="block w-full erp-input text-xs py-1.5"
                                />
                            </div>
                            <!-- Remove Item -->
                            <button
                                type="button"
                                class="shrink-0 rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                title="Remove Chemical"
                                @click="removeChemicalItem(idx)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>

                        <div v-if="!recipeForm.items.length" class="py-4 text-center text-xs text-slate-400 italic">
                            No chemicals added yet. Click "Add Chemical from Store" to add ingredients.
                        </div>
                    </div>
                </div>

                <!-- Row 3: Reaction Times & Remarks -->
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Gel Time (minutes)</label>
                        <input v-model="recipeForm.gel_time_minutes" type="number" min="1" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Cure Time (minutes)</label>
                        <input v-model="recipeForm.cure_time_minutes" type="number" min="1" :class="inputClass" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-semibold text-slate-700">Lab Remarks / Formulation Notes</label>
                        <input v-model="recipeForm.remarks" placeholder="Optional notes for casting floor" :class="inputClass" />
                    </div>
                </div>

                <!-- Footer Submit & Batch Summary -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 border-t border-slate-100 pt-3">
                    <div class="text-xs text-slate-600">
                        Total Formulated Trial Batch:
                        <span class="font-bold text-slate-900 text-sm font-mono">{{ totalMaterialKg.toFixed(3) }} kg</span>
                        <span class="text-slate-400 ml-1">({{ recipeForm.items.length }} chemicals selected)</span>
                    </div>
                    <button
                        type="submit"
                        :disabled="recipeForm.processing"
                        class="btn-primary inline-flex items-center justify-center gap-1.5 px-5 py-2.5 text-xs font-semibold text-white shadow-sm disabled:opacity-50"
                    >
                        <FlaskConical class="h-4 w-4" />
                        <span>Forward Recipe to Marketing</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- View Recipe Modal -->
        <div
            v-if="viewingRecipe"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
        >
            <div class="relative w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold font-mono text-slate-900">{{ viewingRecipe.recipe_code }}</h3>
                            <StatusBadge :status="viewingRecipe.status" />
                        </div>
                        <p class="text-xs text-slate-500">{{ viewingRecipe.name }} · {{ sample.customer?.company_name }}</p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="closeRecipeModal"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-4 space-y-4">
                    <!-- Base Resin Info -->
                    <div class="grid grid-cols-2 gap-3 text-xs rounded-xl bg-slate-50 p-3 border border-slate-200">
                        <div>
                            <span class="text-slate-500">Base Resin:</span>
                            <p class="font-bold text-slate-900">{{ viewingRecipe.resin_material?.name || 'Resin (Polyster)' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-500">Resin Weight:</span>
                            <p class="font-bold font-mono text-slate-900">{{ num(viewingRecipe.resin_kg) }} kg</p>
                        </div>
                        <div>
                            <span class="text-slate-500">Gel / Cure Time:</span>
                            <p class="font-medium text-slate-800">{{ viewingRecipe.gel_time_minutes ?? 8 }} min / {{ viewingRecipe.cure_time_minutes ?? 25 }} min</p>
                        </div>
                        <div>
                            <span class="text-slate-500">Approval:</span>
                            <p class="font-medium text-slate-800">{{ viewingRecipe.approved_by?.name || 'Pending Approval' }}</p>
                        </div>
                    </div>

                    <!-- Commercial Cost & Margin Feasibility (Confidential) -->
                    <div v-if="canViewCosts && viewingRecipe.feasibility" class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-3.5">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-950 flex items-center gap-1.5">
                                <DollarSign class="h-3.5 w-3.5 text-emerald-700" />
                                Recipe Cost &amp; Commercial Feasibility
                            </span>
                            <button
                                type="button"
                                class="text-[11px] font-semibold text-slate-500 hover:text-slate-800"
                                @click="hideFinancials = !hideFinancials"
                            >
                                {{ hideFinancials ? 'Reveal Financials' : 'Mask Financials' }}
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 text-xs font-mono" :class="hideFinancials ? 'blur-xs select-none opacity-40' : ''">
                            <div class="rounded-lg bg-white p-2 border border-emerald-100">
                                <span class="text-slate-500 block text-[10px] font-sans">Mix Rate / kg</span>
                                <span class="font-bold text-slate-900">${{ viewingRecipe.feasibility.cost_per_kg }}</span>
                            </div>
                            <div class="rounded-lg bg-white p-2 border border-emerald-100">
                                <span class="text-slate-500 block text-[10px] font-sans">Cost / GG ({{ viewingRecipe.feasibility.ligne }}L)</span>
                                <span class="font-bold text-rose-700">${{ viewingRecipe.feasibility.material_cost_per_gg }}</span>
                            </div>
                            <div class="rounded-lg bg-white p-2 border border-emerald-100">
                                <span class="text-slate-500 block text-[10px] font-sans">Target Buyer Price</span>
                                <span class="font-bold text-slate-900">${{ viewingRecipe.feasibility.target_price_per_gg }}</span>
                            </div>
                            <div class="rounded-lg bg-white p-2 border border-emerald-100">
                                <span class="text-slate-500 block text-[10px] font-sans">Material Margin</span>
                                <span class="font-bold" :class="viewingRecipe.feasibility.margin_percentage >= 0 ? 'text-emerald-700' : 'text-rose-600'">
                                    {{ viewingRecipe.feasibility.margin_percentage }}% (${{ viewingRecipe.feasibility.gross_margin_per_gg }})
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Formulated Ingredients</h4>
                        <table class="w-full border-collapse border border-slate-200 text-xs">
                            <thead>
                                <tr class="bg-slate-100 text-left text-slate-600">
                                    <th class="border border-slate-200 px-3 py-1.5">Material</th>
                                    <th class="border border-slate-200 px-3 py-1.5 text-right">Ratio (%)</th>
                                    <th class="border border-slate-200 px-3 py-1.5 text-right">Weight (kg)</th>
                                    <th class="border border-slate-200 px-3 py-1.5">Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="it in viewingRecipe.items" :key="it.id">
                                    <td class="border border-slate-200 px-3 py-1.5 font-medium text-slate-800">
                                        [{{ it.material?.code }}] {{ it.material?.name }}
                                    </td>
                                    <td class="border border-slate-200 px-3 py-1.5 text-right font-mono">{{ Number(it.ratio_pct).toFixed(2) }}%</td>
                                    <td class="border border-slate-200 px-3 py-1.5 text-right font-mono font-bold">{{ num(it.quantity_kg, 4) }} kg</td>
                                    <td class="border border-slate-200 px-3 py-1.5 text-slate-500">{{ it.notes || '—' }}</td>
                                </tr>
                                <tr v-if="!viewingRecipe.items || !viewingRecipe.items.length">
                                    <td colspan="4" class="border border-slate-200 px-3 py-3 text-center text-slate-400">
                                        Standard legacy ratios recorded.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="viewingRecipe.remarks" class="text-xs text-slate-600 bg-amber-50 p-2.5 rounded-lg border border-amber-200">
                        <span class="font-bold text-amber-900">Remarks:</span> {{ viewingRecipe.remarks }}
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-3">
                    <button
                        type="button"
                        class="btn-secondary px-3.5 py-1.5 text-xs font-semibold text-slate-700"
                        @click="closeRecipeModal"
                    >
                        Close
                    </button>
                    <a
                        :href="route('samples.recipes.print', viewingRecipe.id)"
                        target="_blank"
                        class="btn-primary inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white shadow-sm"
                    >
                        <Printer class="h-4 w-4" />
                        <span>Print Official Recipe Card</span>
                    </a>
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
