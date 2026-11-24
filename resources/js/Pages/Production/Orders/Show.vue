<script setup lang="ts">
import { computed, ref, type Component } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    ArrowRight,
    ArrowUpRight,
    Boxes,
    CalendarClock,
    Check,
    CheckCircle2,
    Clock,
    Cog,
    Edit3,
    Eye,
    EyeOff,
    DollarSign,
    Wallet,
    Factory,
    FlaskConical,
    Gauge,
    Layers,
    Lock,
    Package,
    PackageCheck,
    Plus,
    Printer,
    Recycle,
    ShieldCheck,
    Sparkles,
    Target,
    Timer,
    Trash2,
    TrendingUp,
    X,
    XCircle,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = withDefaults(
    defineProps<{
        order: any;
        nextJob: any | null;
        flow: Record<string, { code: string; name: string; stage: string }>;
        approvedSampleRecipe?: any | null;
        storeMaterials?: any[];
        canViewCosts?: boolean;
        costAnalysis?: any;
        userRoleCategory?: string;
    }>(),
    {
        approvedSampleRecipe: null,
        storeMaterials: () => [],
        canViewCosts: false,
        costAnalysis: null,
        userRoleCategory: 'other',
    }
);

const number = (value: number | string | null | undefined) => new Intl.NumberFormat('en-US').format(Number(value ?? 0));
const num = (value: number | string | null | undefined, decimals = 3) =>
    Number(Number(value || 0).toFixed(decimals)).toLocaleString('en-US');
const money = (value: number | string | null | undefined) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(value ?? 0));

const hideFinancials = ref(false);
const pct = (part: number | string, total: number | string) => {
    const t = Number(total ?? 0);
    return t > 0 ? Math.min(100, Math.round((Number(part ?? 0) / t) * 100)) : 0;
};
const rate = (part: number | string, total: number | string) => {
    const t = Number(total ?? 0);
    return t > 0 ? (Number(part ?? 0) / t) * 100 : 0;
};
const label = (value: string | null | undefined) =>
    (value ?? '')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());
const stageLabel = (stage: string | null | undefined) => label((stage ?? '').replace('STAGE_', ''));
const jobName = (code: string) => props.flow?.[code]?.name ?? label(code);

const goodOutput = computed(() => props.order.jobs.reduce((sum: number, job: any) => sum + Number(job.good_output_pieces ?? 0), 0));
const defectOutput = computed(() => props.order.jobs.reduce((sum: number, job: any) => sum + Number(job.defect_pieces ?? 0), 0));
const scrapOutput = computed(() => props.order.jobs.reduce((sum: number, job: any) => sum + Number(job.scrap_pieces ?? 0), 0));
const inputOutput = computed(() => props.order.jobs.reduce((sum: number, job: any) => sum + Number(job.input_quantity_pieces ?? 0), 0));
const completedJobs = computed(() => props.order.jobs.filter((job: any) => job.status === 'completed').length);
const runningJobs = computed(() => props.order.jobs.filter((job: any) => job.status === 'in_progress').length);
const pendingJobs = computed(() => props.order.jobs.filter((job: any) => ['pending', 'paused'].includes(job.status)).length);

const progress = computed(() => pct(goodOutput.value, props.order.planned_production_pieces));
const jobProgress = computed(() => pct(completedJobs.value, props.order.jobs.length));
const yieldRate = computed(() => rate(goodOutput.value, goodOutput.value + defectOutput.value));
const defectRate = computed(() => rate(defectOutput.value, goodOutput.value + defectOutput.value));
const scrapRate = computed(() => rate(scrapOutput.value, goodOutput.value + defectOutput.value + scrapOutput.value));

const inspections = computed(() => props.order.jobs.flatMap((job: any) => job.inspections ?? []));
const inspectionsPassed = computed(() =>
    inspections.value.filter((inspection: any) => ['passed', 'passed_with_minor_defects'].includes(inspection.status)).length,
);
const qcPassRate = computed(() => rate(inspectionsPassed.value, inspections.value.length));

const batches = computed(() => props.order.jobs.flatMap((job: any) => (job.chemical_batches ?? []).map((batch: any) => ({ ...batch, job }))));
const batchWeight = computed(() => batches.value.reduce((sum: number, batch: any) => sum + Number(batch.total_mixture_weight_kg ?? 0), 0));

const lotsAvailable = computed(() =>
    props.order.lots.reduce((sum: number, lot: any) => sum + Math.max(0, Number(lot.total_pieces_produced ?? 0) - Number(lot.order_allocated_pieces ?? 0)), 0),
);
const packedPieces = computed(() => props.order.packing_orders.reduce((sum: number, pack: any) => sum + Number(pack.total_pieces ?? 0), 0));
const totalLots = computed(() => props.order.lots.reduce((sum: number, lot: any) => sum + Number(lot.total_pieces_produced ?? 0), 0));

const finishedGoodPieces = computed(() => {
    if (packedPieces.value > 0) return packedPieces.value;
    if (totalLots.value > 0) return totalLots.value;
    return goodOutput.value;
});

// Smart effective progress: If finished goods are packed, use piece count. While in intermediate manufacturing on the shop floor, use job completion rate!
const effectiveProgress = computed(() => {
    if (props.order.status === 'completed') return 100;
    if (finishedGoodPieces.value > 0) {
        return Math.min(100, pct(finishedGoodPieces.value, props.order.planned_production_pieces));
    }
    return jobProgress.value;
});

const circumference = 2 * Math.PI * 52;
const ringOffset = computed(() => circumference - (circumference * effectiveProgress.value) / 100);

const daysLeft = computed(() => {
    if (!props.order.target_completion_date) return null;
    const target = new Date(`${props.order.target_completion_date}T00:00:00`);
    if (Number.isNaN(target.getTime())) return null;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return Math.round((target.getTime() - today.getTime()) / 86_400_000);
});

const schedule = computed(() => {
    if (props.order.status === 'completed') return { text: 'Completed', tone: 'success', hint: 'Order closed' };
    const days = daysLeft.value;
    if (days === null) return { text: 'No target date', tone: 'muted', hint: 'Set a completion target' };
    if (days < 0) return { text: `${Math.abs(days)} days overdue`, tone: 'danger', hint: 'Escalate with production planning' };
    if (days === 0) return { text: 'Due today', tone: 'warning', hint: 'Final push required' };
    if (days <= 3) return { text: `${days} days left`, tone: 'warning', hint: 'Approaching completion target' };
    return { text: `${days} days left`, tone: 'ok', hint: 'On track against target' };
});

const stageDefs: { key: string; label: string; short: string; roleLabel: string; icon: Component; tile: string; bar: string }[] = [
    { key: 'STAGE_PM', label: 'Material Prep', short: 'PM', roleLabel: 'Production Only', icon: FlaskConical, tile: 'bg-cyan-400/15 text-cyan-200', bar: 'from-cyan-400 to-sky-400' },
    { key: 'STAGE_DESIGN', label: 'Design & Machining', short: 'DSG', roleLabel: 'Designer Only', icon: Cog, tile: 'bg-violet-400/15 text-violet-200', bar: 'from-violet-400 to-purple-400' },
    { key: 'STAGE_QC_PACKING', label: 'Quality & Packing', short: 'QC', roleLabel: 'QC Team Only', icon: ShieldCheck, tile: 'bg-fuchsia-400/15 text-fuchsia-200', bar: 'from-fuchsia-400 to-pink-400' },
];

const stages = computed(() =>
    stageDefs.map((definition) => {
        const jobs = props.order.jobs.filter((job: any) => job.stage === definition.key);
        const completed = jobs.filter((job: any) => job.status === 'completed').length;
        const running = jobs.filter((job: any) => job.status === 'in_progress').length;
        const ready = jobs.some((job: any) => job.actionable);
        const state =
            props.order.status === 'completed' || (jobs.length > 0 && completed === jobs.length)
                ? 'done'
                : running > 0 || completed > 0
                  ? 'active'
                  : ready
                    ? 'ready'
                    : jobs.length > 0
                      ? 'pending'
                      : 'idle';

        return {
            ...definition,
            jobs,
            total: jobs.length,
            completed,
            running,
            ready,
            state,
            progress: jobs.length > 0 ? Math.round((completed / jobs.length) * 100) : 0,
        };
    }),
);

const jobRowIcon = (status: string): Component => {
    if (status === 'completed') return CheckCircle2;
    if (status === 'in_progress') return Activity;
    if (status === 'paused') return AlertTriangle;
    if (status === 'cancelled') return XCircle;
    return Clock;
};

const jobIconClass = (status: string) => {
    if (status === 'completed') return 'bg-emerald-50 text-emerald-600 ring-emerald-100';
    if (status === 'in_progress') return 'bg-brand-50 text-brand-600 ring-brand-100';
    if (status === 'paused') return 'bg-amber-50 text-amber-600 ring-amber-100';
    if (status === 'cancelled') return 'bg-slate-100 text-slate-400 ring-slate-200';
    return 'bg-slate-50 text-slate-400 ring-slate-100';
};

const stageDot = (state: string) => {
    if (state === 'done') return 'bg-emerald-400';
    if (state === 'active' || state === 'ready') return 'bg-brand-400';
    if (state === 'pending') return 'bg-slate-400';
    return 'bg-white/20';
};

// --- Chemical Recipe & Full Order Requisition State ---
const recipeModalOpen = ref(false);

const orderRecipe = computed(() => props.order.recipe);

// Find default UPR resin material
const defaultResinMaterial = computed(() =>
    props.storeMaterials.find((m: any) => m.code === 'UPR') ||
    props.storeMaterials.find((m: any) => m.code?.startsWith('RES')) ||
    props.storeMaterials[0]
);

const estimatedResinKg = computed(() => {
    const qtyGg = Number(props.order.sales_order_item?.quantity_gg || 0);
    return qtyGg > 0 ? Number((qtyGg * 1.1).toFixed(2)) : 10.0;
});

const orderRecipeForm = useForm({
    sample_recipe_id: null as number | null,
    resin_material_id: null as number | null,
    total_resin_kg: 10.0,
    batch_resin_kg: 20.0,
    planned_batches_count: 1,
    gel_time_minutes: 8,
    cure_time_minutes: 25,
    notes: '',
    items: [] as { material_id: number; ratio_pct: number; notes: string }[],
});

const totalOrderMixedResinKg = computed(() =>
    batches.value.reduce((sum: number, b: any) => sum + Number(b.resin_kg || 0), 0)
);

const totalOrderTargetResinKg = computed(() =>
    Number(orderRecipe.value?.total_resin_kg || estimatedResinKg.value)
);

const recipeMixingProgress = computed(() =>
    pct(totalOrderMixedResinKg.value, totalOrderTargetResinKg.value)
);

const loadDefaultRecipeItems = () => {
    const sty = props.storeMaterials.find((m: any) => m.code === 'STY');
    const cob = props.storeMaterials.find((m: any) => m.code === 'COB');
    const mekp = props.storeMaterials.find((m: any) => m.code === 'MEKP');
    const prl = props.storeMaterials.find((m: any) => m.code === 'PRL');
    const pig = props.storeMaterials.find((m: any) => m.code === 'PIG') || props.storeMaterials.find((m: any) => m.category?.code === 'PIGMENT');

    const defaults: { material_id: number; ratio_pct: number; notes: string }[] = [];
    if (sty) defaults.push({ material_id: sty.id, ratio_pct: 7.0, notes: 'Styrene monomer' });
    if (cob) defaults.push({ material_id: cob.id, ratio_pct: 0.3, notes: 'Cobalt accelerator 6%' });
    if (mekp) defaults.push({ material_id: mekp.id, ratio_pct: 1.5, notes: 'MEKP catalyst' });
    if (prl && props.order.sales_order_item?.finish?.includes('pearl')) {
        defaults.push({ material_id: prl.id, ratio_pct: 1.0, notes: 'Pearl lustre powder' });
    }
    if (pig) {
        defaults.push({ material_id: pig.id, ratio_pct: 1.0, notes: 'Color tint' });
    }
    return defaults;
};

const openRecipeModal = () => {
    if (orderRecipe.value && orderRecipe.value.items?.length) {
        orderRecipeForm.sample_recipe_id = orderRecipe.value.sample_recipe_id;
        orderRecipeForm.resin_material_id = orderRecipe.value.resin_material_id;
        orderRecipeForm.total_resin_kg = Number(orderRecipe.value.total_resin_kg);
        orderRecipeForm.batch_resin_kg = Number(orderRecipe.value.batch_resin_kg);
        orderRecipeForm.planned_batches_count = orderRecipe.value.planned_batches_count;
        orderRecipeForm.gel_time_minutes = orderRecipe.value.gel_time_minutes ?? 8;
        orderRecipeForm.cure_time_minutes = orderRecipe.value.cure_time_minutes ?? 25;
        orderRecipeForm.notes = orderRecipe.value.notes || '';
        orderRecipeForm.items = orderRecipe.value.items.map((it: any) => ({
            material_id: it.material_id,
            ratio_pct: Number(it.ratio_pct),
            notes: it.notes || '',
        }));
    } else {
        orderRecipeForm.sample_recipe_id = props.approvedSampleRecipe?.id || null;
        orderRecipeForm.resin_material_id = defaultResinMaterial.value?.id || null;
        orderRecipeForm.total_resin_kg = estimatedResinKg.value;
        orderRecipeForm.batch_resin_kg = Math.min(20, estimatedResinKg.value);
        orderRecipeForm.planned_batches_count = Math.max(1, Math.ceil(estimatedResinKg.value / 20));
        orderRecipeForm.gel_time_minutes = 8;
        orderRecipeForm.cure_time_minutes = 25;
        orderRecipeForm.notes = '';
        orderRecipeForm.items = loadDefaultRecipeItems();
    }
    recipeModalOpen.value = true;
};

const importSampleRecipe = () => {
    if (!props.approvedSampleRecipe) return;
    const sr = props.approvedSampleRecipe;
    orderRecipeForm.sample_recipe_id = sr.id;
    if (sr.resin_material_id) {
        orderRecipeForm.resin_material_id = sr.resin_material_id;
    } else {
        orderRecipeForm.resin_material_id = defaultResinMaterial.value?.id || null;
    }
    orderRecipeForm.total_resin_kg = estimatedResinKg.value;
    orderRecipeForm.batch_resin_kg = Math.min(20, estimatedResinKg.value);
    orderRecipeForm.planned_batches_count = Math.max(1, Math.ceil(estimatedResinKg.value / 20));
    orderRecipeForm.gel_time_minutes = sr.gel_time_minutes ?? 8;
    orderRecipeForm.cure_time_minutes = sr.cure_time_minutes ?? 25;
    orderRecipeForm.notes = `Imported from Sample Recipe ${sr.recipe_code} (${sr.name})`;

    if (sr.items && sr.items.length) {
        orderRecipeForm.items = sr.items.map((it: any) => ({
            material_id: it.material_id,
            ratio_pct: Number(it.ratio_pct),
            notes: it.notes || '',
        }));
    } else {
        orderRecipeForm.items = loadDefaultRecipeItems();
    }

    recipeModalOpen.value = true;
};

const addOrderRecipeItem = () => {
    const firstMat = props.storeMaterials.find((m: any) => m.id !== orderRecipeForm.resin_material_id) || props.storeMaterials[0];
    if (firstMat) {
        orderRecipeForm.items.push({
            material_id: firstMat.id,
            ratio_pct: 1.0,
            notes: '',
        });
    }
};

const removeOrderRecipeItem = (idx: number) => {
    orderRecipeForm.items.splice(idx, 1);
};

const submitOrderRecipe = () => {
    orderRecipeForm.post(route('production-orders.recipe.save', props.order.id), {
        onSuccess: () => {
            recipeModalOpen.value = false;
        },
    });
};

const modalTotalMixKg = computed(() => {
    const resin = Number(orderRecipeForm.total_resin_kg || 0);
    const ingr = orderRecipeForm.items.reduce((sum, it) => sum + (resin * Number(it.ratio_pct || 0)) / 100, 0);
    return resin + ingr;
});

const getMaterialInfo = (id: number) => props.storeMaterials.find((m: any) => m.id === id);

const modalEstimatedCost = computed(() => {
    const resin = Number(orderRecipeForm.total_resin_kg || 0);
    const resinMat = props.storeMaterials.find((m: any) => m.id === orderRecipeForm.resin_material_id);
    const resinCost = resin * Number(resinMat?.standard_cost || 0);

    const ingrCost = orderRecipeForm.items.reduce((sum, it) => {
        const mat = props.storeMaterials.find((m: any) => m.id === it.material_id);
        const qty = (resin * Number(it.ratio_pct || 0)) / 100;
        return sum + qty * Number(mat?.standard_cost || 0);
    }, 0);

    const totalCost = resinCost + ingrCost;
    const totalMix = modalTotalMixKg.value;
    const costPerKg = totalMix > 0 ? totalCost / totalMix : 0;
    const orderGg = Number(props.order.sales_order_item?.quantity_gg || 0);
    const costPerGg = orderGg > 0 ? totalCost / orderGg : 0;

    return {
        totalCost,
        costPerKg,
        costPerGg,
    };
});
</script>

<template>
    <Head :title="order.production_order_number" />
    <ErpLayout :title="order.production_order_number">
        <PageHeader
            eyebrow="Production Tracking"
            :title="order.production_order_number"
            :subtitle="`${order.sales_order?.order_number ?? '—'} · ${order.sales_order?.customer?.company_name ?? '—'} · ${order.sales_order_item?.button_style_code ?? '—'} ${order.sales_order_item?.color_code ?? ''}`"
        >
            <template #actions>
                <Link :href="route('production-orders.index')" class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700">Back to board</Link>
                <StatusBadge :status="order.status" />
            </template>
        </PageHeader>

        <section class="relative overflow-hidden rounded-2xl bg-ink-gradient-radial p-5 text-white shadow-lift ring-1 ring-inset ring-white/10 sm:p-6">
            <div class="pointer-events-none absolute inset-0 bg-grid-light bg-[size:32px_32px] opacity-[0.05]" />
            <div class="pointer-events-none absolute inset-0 erp-noise opacity-60" />
            <div class="pointer-events-none absolute -left-16 -top-20 h-64 w-64 animate-float rounded-full bg-brand-500/25 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-20 right-1/4 h-56 w-56 rounded-full bg-violet-500/20 blur-3xl" />

            <div class="relative grid gap-6 xl:grid-cols-[minmax(0,1fr)_280px] xl:items-center">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-center">
                    <div class="flex items-center gap-4">
                        <div class="relative h-28 w-28 shrink-0">
                            <svg viewBox="0 0 120 120" class="h-28 w-28 -rotate-90">
                                <defs>
                                    <linearGradient id="orderProgressRing" x1="0" y1="0" x2="1" y2="1">
                                        <stop offset="0%" stop-color="#818cf8" />
                                        <stop offset="50%" stop-color="#a78bfa" />
                                        <stop offset="100%" stop-color="#e879f9" />
                                    </linearGradient>
                                </defs>
                                <circle cx="60" cy="60" r="52" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="10" />
                                <circle
                                    cx="60"
                                    cy="60"
                                    r="52"
                                    fill="none"
                                    stroke="url(#orderProgressRing)"
                                    stroke-width="10"
                                    stroke-linecap="round"
                                    :stroke-dasharray="circumference"
                                    :stroke-dashoffset="ringOffset"
                                    class="transition-all duration-1000 ease-premium"
                                />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-1">
                                <p class="text-2xl font-bold tabular-nums text-white">{{ effectiveProgress }}%</p>
                                <p class="text-[9px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                                    {{ finishedGoodPieces > 0 ? 'of plan' : 'floor progress' }}
                                </p>
                            </div>
                        </div>
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand-300">
                                {{ finishedGoodPieces > 0 ? 'Overall Completion' : 'Floor Workflow Progress' }}
                            </p>
                            <p v-if="finishedGoodPieces > 0" class="mt-1 text-sm text-slate-300">
                                <span class="font-semibold text-emerald-300">{{ number(finishedGoodPieces) }}</span> good of
                                <span class="font-semibold text-white">{{ number(order.planned_production_pieces) }}</span> planned
                            </p>
                            <div v-else class="mt-1 text-sm text-slate-300">
                                <span class="font-semibold text-brand-300">{{ completedJobs }} of {{ order.jobs.length }} processes done</span>
                                <span class="block text-[10px] text-slate-400 mt-0.5">Pieces counted &amp; packaged at final QC &amp; Packing</span>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-400">
                                {{ completedJobs }} of {{ order.jobs.length }} jobs completed · {{ runningJobs }} running
                            </p>
                            <div class="mt-2 h-1.5 w-44 overflow-hidden rounded-full bg-white/10">
                                <div class="h-full rounded-full bg-gradient-to-r from-brand-400 to-fuchsia-400 transition-all duration-700" :style="{ width: effectiveProgress + '%' }" />
                            </div>
                        </div>
                    </div>

                    <div class="grid flex-1 gap-2.5 sm:grid-cols-3">
                        <div v-for="stage in stages" :key="stage.key" class="rounded-xl border border-white/10 bg-white/[0.04] p-3 backdrop-blur">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg" :class="stage.tile">
                                    <component :is="stage.icon" class="h-3.5 w-3.5" />
                                </span>
                                <span class="flex items-center gap-1 text-[9px] font-semibold uppercase tracking-[0.12em]" :class="stage.state === 'done' ? 'text-emerald-300' : stage.state === 'active' || stage.state === 'ready' ? 'text-brand-200' : 'text-slate-500'">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="stageDot(stage.state)" />
                                    {{ stage.state === 'done' ? 'Done' : stage.state === 'active' ? 'In progress' : stage.state === 'ready' ? 'Ready' : stage.state === 'pending' ? 'Queued' : 'No jobs' }}
                                </span>
                            </div>
                            <p class="mt-2 text-xs font-semibold text-white">{{ stage.label }}</p>
                            <div class="mt-2 flex items-center justify-between text-[10px] text-slate-400">
                                <span>{{ stage.completed }}/{{ stage.total }} jobs</span>
                                <span class="font-semibold text-slate-300">{{ stage.progress }}%</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-white/10">
                                <div class="h-full rounded-full bg-gradient-to-r transition-all duration-700" :class="stage.bar" :style="{ width: stage.progress + '%' }" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-white/10 bg-white/[0.05] p-4 backdrop-blur">
                    <div class="flex items-center justify-between">
                        <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                            <CalendarClock class="h-3 w-3 text-brand-300" /> Schedule health
                        </p>
                        <span
                            class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                            :class="
                                schedule.tone === 'danger'
                                    ? 'bg-rose-400/15 text-rose-300'
                                    : schedule.tone === 'warning'
                                      ? 'bg-amber-400/15 text-amber-300'
                                      : schedule.tone === 'success'
                                        ? 'bg-emerald-400/15 text-emerald-300'
                                        : 'bg-white/10 text-slate-300'
                            "
                        >
                            {{ schedule.text }}
                        </span>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-white">{{ order.target_completion_date ?? 'No target date' }}</p>
                    <p class="mt-0.5 text-[11px] text-slate-400">{{ schedule.hint }}</p>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <div class="rounded-lg bg-white/[0.04] p-2">
                            <p class="text-[9px] uppercase tracking-wide text-slate-500">Started</p>
                            <p class="mt-0.5 text-[11px] font-semibold text-slate-200">{{ order.start_date ?? '—' }}</p>
                        </div>
                        <div class="rounded-lg bg-white/[0.04] p-2">
                            <p class="text-[9px] uppercase tracking-wide text-slate-500">Delivery due</p>
                            <p class="mt-0.5 text-[11px] font-semibold text-slate-200">{{ order.sales_order?.delivery_due_date ?? '—' }}</p>
                        </div>
                    </div>
                    <Link
                        v-if="nextJob"
                        :href="route('production-jobs.show', nextJob.id)"
                        class="mt-3 flex items-center justify-between rounded-lg bg-white/10 px-3 py-2 text-xs font-semibold text-white transition hover:bg-white/15"
                    >
                        <span class="truncate">Next: {{ nextJob.job_card_number }}</span>
                        <ArrowRight class="h-3.5 w-3.5 shrink-0" />
                    </Link>
                </div>
            </div>
        </section>

        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
            <StatCard label="Target Pieces" :value="number(order.target_quantity_pieces)" :icon="Target" />
            <StatCard label="Planned Pieces" :value="number(order.planned_production_pieces)" hint="Includes buffer" :icon="Layers" />
            <StatCard label="Good Output" :value="number(goodOutput)" tone="success" :icon="TrendingUp" />
            <StatCard label="Defect Pieces" :value="number(defectOutput)" tone="danger" :icon="AlertTriangle" />
            <StatCard label="Scrap Pieces" :value="number(scrapOutput)" tone="warning" :icon="Recycle" />
            <StatCard label="QC Pass Rate" :value="qcPassRate.toFixed(0) + '%'" :hint="`${inspectionsPassed}/${inspections.length} inspections`" :icon="ShieldCheck" />
        </div>

        <!-- Production Chemical Recipe & Store Requisition Panel -->
        <section class="mt-4 erp-card border border-indigo-200/80 p-5 shadow-sm bg-gradient-to-br from-white via-indigo-50/20 to-white">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700">
                        <FlaskConical class="h-5 w-5" />
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-sm font-bold text-slate-900">
                                Chemical Recipe Formulation &amp; Store Requisition (Full Order)
                            </h2>
                            <span v-if="orderRecipe" class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                Recipe Formulated
                            </span>
                            <span v-else class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                                Recipe Not Set
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">
                            Required chemicals calculated for this entire order ({{ number(order.planned_production_pieces) }} pcs / {{ order.sales_order_item?.quantity_gg }} GG) with Store Requisition Slip.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <!-- Print Store Requisition Slip -->
                    <a
                        :href="route('production-orders.recipe.print', order.id)"
                        target="_blank"
                        class="btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white shadow-sm"
                        title="Print copy for Store Keeper to dispense chemicals"
                    >
                        <Printer class="h-3.5 w-3.5" />
                        <span>Print Store Requisition Slip</span>
                    </a>

                    <!-- Edit / Formulate Recipe Button -->
                    <button
                        type="button"
                        class="btn-secondary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50"
                        @click="openRecipeModal"
                    >
                        <Edit3 class="h-3.5 w-3.5" />
                        <span>{{ orderRecipe ? 'Edit Recipe Formulation' : 'Formulate Recipe' }}</span>
                    </button>
                </div>
            </div>

            <!-- Executive Chemical Costing & Profitability Card (Confidential: visible only to authorized roles) -->
            <div v-if="canViewCosts && costAnalysis" class="mt-4 rounded-xl border border-emerald-200/90 bg-gradient-to-r from-emerald-50/70 via-white to-emerald-50/40 p-4 shadow-2xs">
                <div class="mb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-emerald-100 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
                            <DollarSign class="h-4 w-4" />
                        </span>
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-950 flex items-center gap-2">
                                <span>Chemical Cost &amp; Material Profitability Intelligence</span>
                                <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">Confidential</span>
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                Planned recipe budget vs actual store inventory deducted for this order
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 shadow-2xs hover:bg-slate-50 transition-colors self-start sm:self-auto"
                        @click="hideFinancials = !hideFinancials"
                        :title="hideFinancials ? 'Reveal Financial Numbers' : 'Mask/Blur Financial Numbers'"
                    >
                        <component :is="hideFinancials ? EyeOff : Eye" class="h-3.5 w-3.5 text-slate-500" />
                        <span>{{ hideFinancials ? 'Confidential (Hidden)' : 'Confidential Mode' }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6 text-xs" :class="hideFinancials ? 'blur-xs select-none opacity-40' : ''">
                    <div class="rounded-lg bg-white p-2.5 border border-slate-200 shadow-2xs">
                        <span class="text-slate-500 block text-[10px] uppercase font-bold">Planned Chemical Budget</span>
                        <span class="font-bold text-slate-900 font-mono text-sm">
                            {{ money(costAnalysis.budgeted_chemical_cost) }}
                        </span>
                        <span class="block text-[10px] text-slate-400">Total recipe requirement</span>
                    </div>

                    <div class="rounded-lg bg-white p-2.5 border border-slate-200 shadow-2xs">
                        <span class="text-slate-500 block text-[10px] uppercase font-bold">Actual Chemical Issued</span>
                        <span class="font-bold text-rose-700 font-mono text-sm">
                            {{ money(costAnalysis.actual_chemical_cost) }}
                        </span>
                        <span class="block text-[10px] text-slate-400">Store stock deducted</span>
                    </div>

                    <div class="rounded-lg bg-white p-2.5 border border-slate-200 shadow-2xs">
                        <span class="text-slate-500 block text-[10px] uppercase font-bold">Budget Variance</span>
                        <span class="font-bold font-mono text-sm" :class="costAnalysis.is_under_budget ? 'text-emerald-700' : 'text-rose-600'">
                            {{ costAnalysis.is_under_budget ? '+' : '' }}{{ money(costAnalysis.variance_cost) }}
                        </span>
                        <span class="block text-[10px]" :class="costAnalysis.is_under_budget ? 'text-emerald-600 font-medium' : 'text-rose-600 font-medium'">
                            {{ costAnalysis.is_under_budget ? 'Under Budget (Saved)' : 'Cost Overrun' }}
                        </span>
                    </div>

                    <div class="rounded-lg bg-white p-2.5 border border-slate-200 shadow-2xs">
                        <span class="text-slate-500 block text-[10px] uppercase font-bold">Cost / GG (Budgeted)</span>
                        <span class="font-bold text-slate-900 font-mono text-sm">
                            ${{ costAnalysis.budgeted_cost_per_gg }} / GG
                        </span>
                        <span class="block text-[10px] text-slate-400">Price: ${{ costAnalysis.unit_price_per_gg }}/GG</span>
                    </div>

                    <div class="rounded-lg bg-white p-2.5 border border-slate-200 shadow-2xs">
                        <span class="text-slate-500 block text-[10px] uppercase font-bold">Material Gross Profit</span>
                        <span class="font-bold font-mono text-sm text-emerald-700">
                            {{ money(costAnalysis.estimated_gross_profit) }}
                        </span>
                        <span class="block text-[10px] text-slate-400">Order value: {{ money(costAnalysis.total_revenue) }}</span>
                    </div>

                    <div class="rounded-lg bg-white p-2.5 border border-slate-200 shadow-2xs">
                        <span class="text-slate-500 block text-[10px] uppercase font-bold">Material Margin</span>
                        <span class="font-bold font-mono text-sm text-emerald-700">
                            {{ costAnalysis.estimated_margin_pct }}%
                        </span>
                        <span class="block text-[10px] text-emerald-600 font-medium">Chemical Gross Spread</span>
                    </div>
                </div>
            </div>

            <!-- If Recipe is Configured -->
            <div v-if="orderRecipe && orderRecipe.items?.length" class="mt-4 space-y-4">
                <!-- Summary KPI Chips -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 text-xs">
                    <div class="rounded-lg bg-slate-50 p-2.5 border border-slate-200">
                        <span class="text-slate-500 block text-[10px] uppercase font-bold">Base Resin Material</span>
                        <span class="font-bold text-slate-900 text-sm">
                            {{ orderRecipe.resin_material?.name || 'Resin (Polyster)' }}
                        </span>
                        <span class="block text-[10px] font-mono text-slate-400">[{{ orderRecipe.resin_material?.code || 'UPR' }}]</span>
                    </div>
                    <div class="rounded-lg bg-rose-50/60 p-2.5 border border-rose-200/60">
                        <span class="text-rose-800 block text-[10px] uppercase font-bold">Full Order Resin Target</span>
                        <span class="font-bold text-rose-700 text-sm font-mono">{{ num(orderRecipe.total_resin_kg) }} kg</span>
                        <span class="block text-[10px] text-rose-600">for {{ number(order.planned_production_pieces) }} pcs</span>
                    </div>
                    <div class="rounded-lg bg-indigo-50/60 p-2.5 border border-indigo-200/60">
                        <span class="text-indigo-800 block text-[10px] uppercase font-bold">Batch Size &amp; Count</span>
                        <span class="font-bold text-indigo-700 text-sm font-mono">
                            {{ num(orderRecipe.batch_resin_kg) }} kg / batch
                        </span>
                        <span class="block text-[10px] text-indigo-600">&bull; {{ orderRecipe.planned_batches_count }} batch(es) planned</span>
                    </div>
                    <div class="rounded-lg bg-emerald-50/60 p-2.5 border border-emerald-200/60">
                        <span class="text-emerald-800 block text-[10px] uppercase font-bold">Floor Mixed Progress</span>
                        <span class="font-bold text-emerald-700 text-sm font-mono">
                            {{ num(totalOrderMixedResinKg) }} / {{ num(totalOrderTargetResinKg) }} kg
                        </span>
                        <span class="block text-[10px] text-emerald-600">{{ recipeMixingProgress }}% mixed across {{ batches.length }} batches</span>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div>
                    <div class="flex items-center justify-between text-[11px] mb-1">
                        <span class="text-slate-600 font-medium">Chemical Batch Mixing Progress:</span>
                        <span class="font-mono font-bold text-slate-800">{{ totalOrderMixedResinKg.toFixed(1) }} of {{ totalOrderTargetResinKg.toFixed(1) }} kg resin ({{ recipeMixingProgress }}%)</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 border border-slate-200">
                        <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 via-purple-500 to-emerald-500 transition-all duration-700" :style="{ width: recipeMixingProgress + '%' }" />
                    </div>
                </div>

                <!-- Chemicals Requirement & Store Stock Table -->
                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left font-bold uppercase text-[10px] text-slate-600">
                            <tr>
                                <th class="px-3 py-2">Item Code</th>
                                <th class="px-3 py-2">Chemical / Material Name</th>
                                <th class="px-3 py-2">Category</th>
                                <th class="px-3 py-2 text-right">Store Balance</th>
                                <th class="px-3 py-2 text-right">Formula %</th>
                                <th class="px-3 py-2 text-right">Total Order Qty</th>
                                <th class="px-3 py-2 text-right">Per Batch Qty</th>
                                <th class="px-3 py-2">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <!-- Base Resin Row -->
                            <tr class="bg-rose-50/30 font-semibold">
                                <td class="px-3 py-2 font-mono text-slate-900">{{ orderRecipe.resin_material?.code || 'UPR' }}</td>
                                <td class="px-3 py-2 text-slate-900">{{ orderRecipe.resin_material?.name || 'Resin (Polyester)' }} (Base)</td>
                                <td class="px-3 py-2 text-slate-500">{{ orderRecipe.resin_material?.category?.name || 'Resin' }}</td>
                                <td class="px-3 py-2 text-right font-mono text-slate-700">
                                    {{ num(orderRecipe.resin_material?.current_stock) }} {{ orderRecipe.resin_material?.uom || 'drum' }}
                                </td>
                                <td class="px-3 py-2 text-right font-mono">100.00%</td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-rose-700">{{ num(orderRecipe.total_resin_kg) }} kg</td>
                                <td class="px-3 py-2 text-right font-mono text-slate-800">{{ num(orderRecipe.batch_resin_kg) }} kg</td>
                                <td class="px-3 py-2 text-slate-500 italic">Base polymer</td>
                            </tr>
                            <!-- Dynamic Recipe Ingredients -->
                            <tr v-for="it in orderRecipe.items" :key="it.id">
                                <td class="px-3 py-2 font-mono font-bold text-slate-900">{{ it.material?.code }}</td>
                                <td class="px-3 py-2 font-medium text-slate-800">{{ it.material?.name }}</td>
                                <td class="px-3 py-2 text-slate-500">{{ it.material?.category?.name }}</td>
                                <td class="px-3 py-2 text-right font-mono">
                                    <span :class="Number(it.material?.current_stock || 0) < Number(it.total_quantity_kg || 0) ? 'text-rose-600 font-bold' : 'text-slate-700'">
                                        {{ num(it.material?.current_stock) }} {{ it.material?.uom }}
                                    </span>
                                    <span v-if="Number(it.material?.current_stock || 0) < Number(it.total_quantity_kg || 0)" class="block text-[9px] text-rose-500 font-sans font-bold">Low Stock!</span>
                                </td>
                                <td class="px-3 py-2 text-right font-mono font-semibold text-slate-800">{{ Number(it.ratio_pct).toFixed(2) }}%</td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">
                                    {{ num(it.total_quantity_kg, 4) }} kg
                                    <span class="block text-[10px] font-normal text-slate-400">({{ (Number(it.total_quantity_kg) * 1000).toFixed(0) }} g)</span>
                                </td>
                                <td class="px-3 py-2 text-right font-mono text-slate-700">
                                    {{ num(it.batch_quantity_kg, 4) }} kg
                                </td>
                                <td class="px-3 py-2 text-slate-500">{{ it.notes || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- If Recipe NOT Set: Call to Action & Sample Recipe Import -->
            <div v-else class="mt-4 rounded-xl border border-dashed border-amber-300 bg-amber-50/50 p-4">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-xs font-bold text-amber-900">
                            Order Chemical Recipe Not Formulated Yet
                        </h3>
                        <p class="text-xs text-amber-700 mt-0.5">
                            Formulate the recipe for this order so the lab &amp; store keeper know exact chemical quantities needed (Estimated resin: {{ estimatedResinKg }} kg).
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Import Approved Sample Recipe if available -->
                        <button
                            v-if="approvedSampleRecipe"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow hover:bg-emerald-700"
                            @click="importSampleRecipe"
                        >
                            <Sparkles class="h-3.5 w-3.5" />
                            <span>Import Sample Recipe ({{ approvedSampleRecipe.recipe_code }})</span>
                        </button>

                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-bold text-white shadow hover:bg-indigo-700"
                            @click="openRecipeModal"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            <span>Formulate Recipe from Store</span>
                        </button>
                    </div>
                </div>

                <div v-if="approvedSampleRecipe" class="mt-3 rounded-lg bg-white p-3 border border-emerald-200 text-xs">
                    <span class="font-bold text-emerald-800">Approved Sample Recipe available for style {{ order.sales_order_item?.button_style_code }}:</span>
                    <span class="font-mono font-bold text-slate-900 ml-1">{{ approvedSampleRecipe.recipe_code }}</span>
                    <span class="text-slate-500 ml-1">({{ approvedSampleRecipe.name }})</span>
                    <p class="text-[11px] text-slate-600 mt-0.5">
                        Click "Import Sample Recipe" above to automatically load the tested formulation and scale chemical quantities to this order.
                    </p>
                </div>
            </div>
        </section>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section class="erp-panel xl:col-span-2">
                <div class="erp-panel-header">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Routing & Job Timeline</h2>
                        <p class="text-[11px] text-slate-400">End-to-end traceability across every operation</p>
                    </div>
                    <div class="hidden items-center gap-3 text-[10px] font-medium text-slate-400 sm:flex">
                        <span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500" /> Completed {{ completedJobs }}</span>
                        <span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-brand-500" /> Running {{ runningJobs }}</span>
                        <span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-slate-300" /> Pending {{ pendingJobs }}</span>
                    </div>
                </div>

                <div class="space-y-5 p-4 sm:p-5">
                    <div v-for="stage in stages" :key="stage.key" class="rounded-xl border border-slate-100 bg-slate-50/40 p-3 sm:p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-slate-600 shadow-sm ring-1 ring-inset ring-slate-200/70">
                                    <component :is="stage.icon" class="h-4 w-4" />
                                </span>
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <p class="text-xs font-semibold text-slate-800">{{ stage.label }}</p>
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold text-slate-600">{{ stage.roleLabel }}</span>
                                    </div>
                                    <p class="text-[10px] text-slate-400">{{ stage.completed }} completed · {{ stage.total }} jobs · {{ stage.progress }}%</p>
                                </div>
                            </div>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset"
                                :class="
                                    stage.state === 'done'
                                        ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                                        : stage.state === 'active' || stage.state === 'ready'
                                          ? 'bg-brand-50 text-brand-700 ring-brand-200'
                                          : stage.state === 'pending'
                                            ? 'bg-amber-50 text-amber-700 ring-amber-200'
                                            : 'bg-slate-50 text-slate-500 ring-slate-200'
                                "
                            >
                                {{ stage.state === 'done' ? 'Complete' : stage.state === 'active' ? 'In progress' : stage.state === 'ready' ? 'Ready' : stage.state === 'pending' ? 'Queued' : 'Not routed' }}
                            </span>
                        </div>

                        <div v-if="stage.jobs.length" class="relative pl-1">
                            <div v-for="(job, index) in stage.jobs" :key="job.id" class="relative flex gap-3 pb-3 last:pb-0">
                                <div class="relative flex w-8 shrink-0 flex-col items-center">
                                    <span class="relative z-10 flex h-8 w-8 items-center justify-center rounded-full ring-1 ring-inset" :class="jobIconClass(job.status)">
                                        <component :is="jobRowIcon(job.status)" class="h-3.5 w-3.5" />
                                    </span>
                                    <span v-if="index < stage.jobs.length - 1" class="absolute bottom-0 left-1/2 top-8 w-px -translate-x-1/2 bg-gradient-to-b from-slate-200 to-slate-100" />
                                </div>
                                <div
                                    class="min-w-0 flex-1 rounded-xl border border-slate-100 p-3 transition duration-200 hover:border-slate-200 hover:shadow-sm"
                                    :class="job.locked && job.status === 'pending' ? 'bg-slate-50/70' : 'bg-white'"
                                >
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-semibold text-slate-800">
                                                {{ jobName(job.operation_code) }}
                                                <span class="ml-1 font-normal text-slate-400">#{{ job.sequence }}</span>
                                            </p>
                                            <p class="mt-0.5 truncate text-[10px] text-slate-400">{{ job.job_card_number }}</p>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                v-if="job.locked && job.status === 'pending'"
                                                class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500"
                                            >
                                                <Lock class="h-2.5 w-2.5" /> Locked
                                            </span>
                                            <StatusBadge :status="job.status" />
                                        </div>
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px] text-slate-500">
                                        <span class="flex items-center gap-1"><Cog class="h-3 w-3 text-slate-400" /> {{ job.machine?.name ?? 'Unassigned' }}</span>
                                        <span class="flex items-center gap-1"><Factory class="h-3 w-3 text-slate-400" /> {{ job.operator?.name ?? 'No operator' }}</span>
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2 text-[10px]">
                                        <div v-if="Number(job.good_output_pieces) > 0 || Number(job.input_quantity_pieces) > 0" class="flex flex-wrap items-center gap-3">
                                            <span class="text-slate-400">Input <span class="font-semibold text-slate-600">{{ number(job.input_quantity_pieces) }}</span></span>
                                            <span class="text-emerald-600">Good <span class="font-semibold">{{ number(job.good_output_pieces) }}</span></span>
                                            <span class="text-rose-500">Defect <span class="font-semibold">{{ number(job.defect_pieces) }}</span></span>
                                            <span v-if="Number(job.scrap_pieces) > 0" class="text-amber-600">Scrap <span class="font-semibold">{{ number(job.scrap_pieces) }}</span></span>
                                        </div>
                                        <div v-else class="flex flex-wrap items-center gap-2">
                                            <span v-if="job.stage === 'STAGE_PM'" class="text-slate-500">
                                                Chemical &amp; Blank Prep &bull; <strong class="text-slate-700">{{ job.chemical_batches?.length || 0 }} batch(es)</strong>
                                            </span>
                                            <span v-else-if="job.stage === 'STAGE_DESIGN'" class="text-slate-500">
                                                Tooling &amp; Finishing &bull; <span class="italic text-slate-400">Piece count at QC/Packing</span>
                                            </span>
                                            <span v-else class="text-slate-500 font-medium">
                                                Final count, defect sorting &amp; packing
                                            </span>
                                        </div>
                                        <Link
                                            v-if="job.actionable"
                                            :href="route('production-jobs.show', job.id)"
                                            class="inline-flex items-center gap-1 font-semibold text-brand-600 hover:text-brand-700"
                                        >
                                            Open job <ArrowUpRight class="h-3 w-3" />
                                        </Link>
                                        <Link
                                            v-else-if="job.status === 'completed'"
                                            :href="route('production-jobs.show', job.id)"
                                            class="inline-flex items-center gap-1 font-semibold text-slate-500 hover:text-slate-700"
                                        >
                                            <Eye class="h-3 w-3" /> View
                                        </Link>
                                        <div v-else-if="job.is_sequence_ready && !job.user_can_work" class="inline-flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 rounded bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                                                <Lock class="h-2.5 w-2.5" /> {{ job.stage_role_label }}
                                            </span>
                                            <Link :href="route('production-jobs.show', job.id)" class="text-[10px] font-medium text-slate-500 hover:text-slate-700 underline">
                                                View
                                            </Link>
                                        </div>
                                        <span v-else class="inline-flex items-center gap-1 font-semibold text-slate-400">
                                            <Lock class="h-3 w-3" /> Locked
                                        </span>
                                    </div>
                                    <div v-if="job.started_at || job.completed_at" class="mt-1 flex flex-wrap gap-x-3 text-[9px] text-slate-400">
                                        <span v-if="job.started_at">Started {{ job.started_at }}</span>
                                        <span v-if="job.completed_at">Completed {{ job.completed_at }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p v-else class="rounded-lg border border-dashed border-slate-200 bg-white/60 px-3 py-4 text-center text-[11px] text-slate-400">
                            No operation routed in this stage yet.
                        </p>
                    </div>
                </div>
            </section>

            <div class="space-y-4">
                <section class="erp-card p-5">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-800">Order Snapshot</h2>
                        <span class="erp-chip">{{ label(order.sales_order_item?.button_type) }}</span>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-sm">
                        <div><dt class="text-[10px] uppercase tracking-wide text-slate-400">Style</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ order.sales_order_item?.button_style_code ?? '—' }}</dd></div>
                        <div><dt class="text-[10px] uppercase tracking-wide text-slate-400">Colour</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ order.sales_order_item?.color_code ?? '—' }}</dd></div>
                        <div><dt class="text-[10px] uppercase tracking-wide text-slate-400">Ligne</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ order.sales_order_item?.ligne }}L</dd></div>
                        <div><dt class="text-[10px] uppercase tracking-wide text-slate-400">Holes</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ label(order.sales_order_item?.holes) }}</dd></div>
                        <div><dt class="text-[10px] uppercase tracking-wide text-slate-400">Finish</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ label(order.sales_order_item?.finish) }}</dd></div>
                        <div><dt class="text-[10px] uppercase tracking-wide text-slate-400">Buffer</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ Number(order.buffer_percentage).toFixed(1) }}%</dd></div>
                        <div class="col-span-2"><dt class="text-[10px] uppercase tracking-wide text-slate-400">Buyer</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ order.sales_order?.customer?.company_name ?? '—' }}</dd></div>
                        <div class="col-span-2"><dt class="text-[10px] uppercase tracking-wide text-slate-400">Sales order</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ order.sales_order?.order_number ?? '—' }}</dd></div>
                    </dl>
                    <p v-if="order.remarks" class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-[11px] leading-5 text-slate-500">{{ order.remarks }}</p>
                </section>

                <section class="erp-card p-5">
                    <h2 class="mb-3 text-sm font-semibold text-slate-800">Quality & Yield</h2>
                    <div class="space-y-3">
                        <div>
                            <div class="flex items-center justify-between text-[11px]"><span class="text-slate-500">First pass yield</span><span class="font-bold text-emerald-600">{{ yieldRate.toFixed(1) }}%</span></div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500" :style="{ width: Math.min(100, yieldRate) + '%' }" /></div>
                        </div>
                        <div>
                            <div class="flex items-center justify-between text-[11px]"><span class="text-slate-500">Defect rate</span><span class="font-bold text-rose-500">{{ defectRate.toFixed(1) }}%</span></div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-pink-500" :style="{ width: Math.min(100, defectRate) + '%' }" /></div>
                        </div>
                        <div>
                            <div class="flex items-center justify-between text-[11px]"><span class="text-slate-500">Scrap rate</span><span class="font-bold text-amber-600">{{ scrapRate.toFixed(1) }}%</span></div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500" :style="{ width: Math.min(100, scrapRate) + '%' }" /></div>
                        </div>
                        <div>
                            <div class="flex items-center justify-between text-[11px]"><span class="text-slate-500">QC pass rate</span><span class="font-bold text-brand-600">{{ qcPassRate.toFixed(0) }}%</span></div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-violet-500" :style="{ width: Math.min(100, qcPassRate) + '%' }" /></div>
                        </div>
                    </div>
                    <div class="mt-4 space-y-1.5">
                        <div v-for="inspection in inspections.slice(-3)" :key="inspection.id" class="flex items-center justify-between rounded-lg border border-slate-100 px-2.5 py-1.5">
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-semibold text-slate-700">{{ inspection.inspection_number }}</p>
                                <p class="text-[9px] text-slate-400">{{ number(inspection.sample_size_pieces) }} pcs · {{ label(inspection.inspection_stage) }}</p>
                            </div>
                            <StatusBadge :status="inspection.status" />
                        </div>
                        <p v-if="!inspections.length" class="rounded-lg bg-slate-50 px-3 py-3 text-center text-[11px] text-slate-400">No QC inspections recorded yet.</p>
                    </div>
                </section>

                <section class="relative overflow-hidden rounded-2xl bg-brand-gradient p-5 text-white shadow-glow">
                    <div class="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full bg-white/20 blur-2xl" />
                    <p class="relative flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-brand-100">
                        <Activity class="h-3 w-3" /> Next actionable job
                    </p>
                    <template v-if="nextJob">
                        <p class="relative mt-2 text-lg font-bold">{{ nextJob.job_card_number }}</p>
                        <p class="relative mt-0.5 text-xs text-brand-100">{{ jobName(nextJob.operation_code) }} · {{ stageLabel(nextJob.stage) }}</p>
                        <div class="relative mt-3 flex flex-wrap gap-1.5">
                            <span class="rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-medium">{{ nextJob.machine?.name ?? 'Unassigned machine' }}</span>
                            <span class="rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-medium">{{ nextJob.operator?.name ?? 'No operator' }}</span>
                        </div>
                        <Link :href="route('production-jobs.show', nextJob.id)" class="relative mt-4 inline-flex items-center gap-1 rounded-xl bg-white px-3 py-2 text-xs font-bold text-brand-700 transition hover:-translate-y-px hover:bg-brand-50">
                            Open job card <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </template>
                    <template v-else>
                        <p class="relative mt-2 text-lg font-bold">All jobs complete</p>
                        <p class="relative mt-0.5 text-xs text-brand-100">This order has no pending or running operations.</p>
                    </template>
                </section>
            </div>
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section class="erp-panel">
                <div class="erp-panel-header">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Finished Goods Lots</h2>
                        <p class="text-[11px] text-slate-400">Produced and allocated stock</p>
                    </div>
                    <span class="erp-chip">{{ number(lotsAvailable) }} available</span>
                </div>
                <div class="divide-y divide-slate-100">
                    <div v-for="lot in order.lots" :key="lot.id" class="px-4 py-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800">{{ lot.lot_number }}</p>
                                <p class="text-[10px] text-slate-400">{{ number(lot.total_pieces_produced) }} produced · {{ number(lot.order_allocated_pieces) }} allocated</p>
                            </div>
                            <StatusBadge :status="lot.status" />
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-500" :style="{ width: pct(lot.total_pieces_produced - lot.order_allocated_pieces, lot.total_pieces_produced) + '%' }" />
                        </div>
                    </div>
                    <p v-if="!order.lots.length" class="px-4 py-8 text-center text-sm text-slate-400">No finished lots yet.</p>
                </div>
            </section>

            <section class="erp-panel">
                <div class="erp-panel-header">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Packing Activity</h2>
                        <p class="text-[11px] text-slate-400">Polybag and carton readiness</p>
                    </div>
                    <span class="erp-chip">{{ number(packedPieces) }} pcs</span>
                </div>
                <div class="divide-y divide-slate-100">
                    <div v-for="pack in order.packing_orders" :key="pack.id" class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Package class="h-3.5 w-3.5" /></span>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800">{{ pack.packing_order_number }}</p>
                                <p class="text-[10px] text-slate-400">{{ number(pack.total_pieces) }} pcs · {{ number(pack.total_cartons) }} cartons</p>
                            </div>
                        </div>
                        <StatusBadge :status="pack.status" />
                    </div>
                    <p v-if="!order.packing_orders.length" class="px-4 py-8 text-center text-sm text-slate-400">Not packed yet.</p>
                </div>
            </section>

            <section class="erp-panel">
                <div class="erp-panel-header">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Chemical Batches</h2>
                        <p class="text-[11px] text-slate-400">{{ batchWeight.toFixed(1) }} kg mixed across jobs</p>
                    </div>
                    <span class="erp-chip">{{ batches.length }} batches</span>
                </div>
                <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                    <div v-for="batch in batches" :key="batch.id" class="flex items-center justify-between gap-3 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cyan-600"><FlaskConical class="h-3.5 w-3.5" /></span>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800">{{ batch.batch_number }}</p>
                                <p class="truncate text-[10px] text-slate-400">{{ batch.job?.job_card_number }} · {{ Number(batch.total_mixture_weight_kg).toFixed(2) }} kg</p>
                            </div>
                        </div>
                        <StatusBadge :status="batch.status" />
                    </div>
                    <p v-if="!batches.length" class="px-4 py-8 text-center text-sm text-slate-400">No chemical batches mixed.</p>
                </div>
            </section>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="erp-card flex items-center gap-3 p-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 text-slate-500"><Boxes class="h-4 w-4" /></span>
                <div><p class="text-[10px] uppercase tracking-wide text-slate-400">Total produced</p><p class="text-sm font-bold text-slate-800">{{ number(totalLots) }} pcs</p></div>
            </div>
            <div class="erp-card flex items-center gap-3 p-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><PackageCheck class="h-4 w-4" /></span>
                <div><p class="text-[10px] uppercase tracking-wide text-slate-400">Available stock</p><p class="text-sm font-bold text-slate-800">{{ number(lotsAvailable) }} pcs</p></div>
            </div>
            <div class="erp-card flex items-center gap-3 p-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><Gauge class="h-4 w-4" /></span>
                <div><p class="text-[10px] uppercase tracking-wide text-slate-400">Input processed</p><p class="text-sm font-bold text-slate-800">{{ number(inputOutput) }} pcs</p></div>
            </div>
            <div class="erp-card flex items-center gap-3 p-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><Timer class="h-4 w-4" /></span>
                <div><p class="text-[10px] uppercase tracking-wide text-slate-400">Batches mixed</p><p class="text-sm font-bold text-slate-800">{{ batches.length }} / {{ number(batchWeight) }} kg</p></div>
            </div>
        </div>

        <!-- Recipe Formulation Modal -->
        <div
            v-if="recipeModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto"
        >
            <div class="relative w-full max-w-3xl rounded-2xl bg-white p-6 shadow-2xl my-8">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">
                                {{ orderRecipe ? 'Edit Production Chemical Recipe' : 'Formulate Production Chemical Recipe' }}
                            </h3>
                            <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-mono font-bold text-indigo-700">
                                {{ order.production_order_number }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">
                            Configure base resin and dynamic chemicals from the store inventory for this button production run.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="recipeModalOpen = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitOrderRecipe" class="mt-4 space-y-4">
                    <!-- Live Estimated Chemical Cost Budget (Confidential: visible only to authorized roles) -->
                    <div v-if="canViewCosts" class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-3.5 text-xs">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-emerald-950 flex items-center gap-1.5 uppercase tracking-wider text-[11px]">
                                <DollarSign class="h-3.5 w-3.5 text-emerald-700" />
                                Estimated Chemical Cost Budget (Confidential)
                            </span>
                            <span class="font-mono font-bold text-emerald-800 bg-white px-2.5 py-0.5 rounded border border-emerald-200">
                                Total Budget: {{ money(modalEstimatedCost.totalCost) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 font-mono text-[11px]">
                            <div class="rounded-md bg-white p-2 border border-emerald-100">
                                <span class="text-slate-400 block text-[10px] font-sans">Mix Rate</span>
                                <span class="font-bold text-slate-800">${{ modalEstimatedCost.costPerKg.toFixed(2) }} / kg</span>
                            </div>
                            <div class="rounded-md bg-white p-2 border border-emerald-100">
                                <span class="text-slate-400 block text-[10px] font-sans">Cost per GG</span>
                                <span class="font-bold text-rose-700">${{ modalEstimatedCost.costPerGg.toFixed(2) }} / GG</span>
                            </div>
                            <div class="rounded-md bg-white p-2 border border-emerald-100">
                                <span class="text-slate-400 block text-[10px] font-sans">Total Mix Weight</span>
                                <span class="font-bold text-slate-800">{{ modalTotalMixKg.toFixed(2) }} kg</span>
                            </div>
                        </div>
                    </div>

                    <!-- Base Resin & Order Volumes -->
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="lg:col-span-2">
                            <label class="text-xs font-semibold text-slate-700">Base Resin (from Store) *</label>
                            <select v-model="orderRecipeForm.resin_material_id" required class="mt-1 block w-full erp-input text-xs">
                                <option v-for="mat in storeMaterials" :key="mat.id" :value="mat.id">
                                    [{{ mat.code }}] {{ mat.name }} (Stock: {{ num(mat.current_stock) }} {{ mat.uom }})
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-700">Full Order Resin (kg) *</label>
                            <input
                                v-model.number="orderRecipeForm.total_resin_kg"
                                type="number"
                                step="0.01"
                                min="0.01"
                                required
                                class="mt-1 block w-full erp-input text-xs font-mono"
                            />
                            <span class="text-[10px] text-slate-400">Estimated ~{{ estimatedResinKg }} kg</span>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-700">Batch Resin Size (kg) *</label>
                            <input
                                v-model.number="orderRecipeForm.batch_resin_kg"
                                type="number"
                                step="0.01"
                                min="0.01"
                                required
                                class="mt-1 block w-full erp-input text-xs font-mono"
                            />
                            <span class="text-[10px] text-slate-400">Per drum / sheet batch</span>
                        </div>
                    </div>

                    <!-- Dynamic Ingredients Table -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                    Chemical Ingredients from Store Inventory
                                </h4>
                                <p class="text-[11px] text-slate-500">
                                    Select chemicals (Styrene, Cobalt, MEKP, Taiwan Pigment colors, Pearl, etc.) with ratios.
                                </p>
                            </div>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow hover:bg-indigo-700"
                                @click="addOrderRecipeItem"
                            >
                                <Plus class="h-3.5 w-3.5" />
                                <span>Add Store Chemical</span>
                            </button>
                        </div>

                        <div class="space-y-2 max-h-60 overflow-y-auto">
                            <div
                                v-for="(item, idx) in orderRecipeForm.items"
                                :key="idx"
                                class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 rounded-lg bg-white p-2 border border-slate-200 shadow-sm"
                            >
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-bold text-slate-600">
                                    {{ idx + 1 }}
                                </span>
                                <!-- Chemical Selector -->
                                <div class="flex-1 min-w-0">
                                    <select v-model="item.material_id" required class="block w-full erp-input text-xs py-1.5">
                                        <option v-for="mat in storeMaterials" :key="mat.id" :value="mat.id">
                                            [{{ mat.code }}] {{ mat.name }} — Stock: {{ num(mat.current_stock) }} {{ mat.uom }}
                                        </option>
                                    </select>
                                </div>
                                <!-- Ratio % -->
                                <div class="w-28 shrink-0">
                                    <div class="relative">
                                        <input
                                            v-model.number="item.ratio_pct"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="100"
                                            required
                                            placeholder="%"
                                            class="block w-full erp-input text-xs py-1.5 pr-5 font-mono text-right"
                                        />
                                        <span class="absolute right-1.5 top-1.5 text-xs text-slate-400">%</span>
                                    </div>
                                </div>
                                <!-- Calculated Full Order Weight -->
                                <div class="w-28 shrink-0 text-right">
                                    <span class="text-xs font-mono font-bold text-slate-800">
                                        {{ ((orderRecipeForm.total_resin_kg * (item.ratio_pct || 0)) / 100).toFixed(3) }} kg
                                    </span>
                                    <span class="block text-[10px] text-slate-400">
                                        Batch: {{ ((orderRecipeForm.batch_resin_kg * (item.ratio_pct || 0)) / 100).toFixed(3) }} kg
                                    </span>
                                </div>
                                <!-- Notes -->
                                <div class="w-36 shrink-0">
                                    <input
                                        v-model="item.notes"
                                        type="text"
                                        placeholder="Notes"
                                        class="block w-full erp-input text-xs py-1.5"
                                    />
                                </div>
                                <!-- Delete Button -->
                                <button
                                    type="button"
                                    class="shrink-0 rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                    @click="removeOrderRecipeItem(idx)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>

                            <div v-if="!orderRecipeForm.items.length" class="py-4 text-center text-xs text-slate-400 italic">
                                No chemicals added. Click "Add Store Chemical" to formulate ingredients.
                            </div>
                        </div>
                    </div>

                    <!-- Processing Times & Notes -->
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="text-xs font-semibold text-slate-700">Gel Time (min)</label>
                            <input v-model="orderRecipeForm.gel_time_minutes" type="number" min="1" class="mt-1 block w-full erp-input text-xs" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-700">Cure Time (min)</label>
                            <input v-model="orderRecipeForm.cure_time_minutes" type="number" min="1" class="mt-1 block w-full erp-input text-xs" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-semibold text-slate-700">Special Instructions / Remarks</label>
                            <input v-model="orderRecipeForm.notes" placeholder="Notes for casting floor / store keeper" class="mt-1 block w-full erp-input text-xs" />
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                        <div class="text-xs text-slate-600">
                            Total Full Order Chemical Weight:
                            <span class="font-bold text-slate-900 font-mono text-sm ml-1">
                                {{ modalTotalMixKg.toFixed(3) }} kg
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="btn-secondary px-3.5 py-2 text-xs font-semibold text-slate-700"
                                @click="recipeModalOpen = false"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="orderRecipeForm.processing"
                                class="btn-primary inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white shadow-sm disabled:opacity-50"
                            >
                                <FlaskConical class="h-4 w-4" />
                                <span>Save &amp; Generate Requisition Slip</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </ErpLayout>
</template>
