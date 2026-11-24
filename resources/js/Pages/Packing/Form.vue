<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Boxes,
    CheckCircle2,
    Clock,
    Factory,
    HelpCircle,
    Info,
    Layers,
    Package,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    Truck,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

interface OrderItem {
    id: number;
    production_order_number: string;
    target_quantity_pieces: number;
    planned_production_pieces: number;
    status: string;
    sales_order_item?: {
        id: number;
        sales_order_id: number;
        button_style_code: string;
        color_code: string;
        ligne: number;
        quantity_gg: number;
    };
    sales_order?: {
        id: number;
        order_number: string;
        customer?: {
            id: number;
            company_name: string;
        };
    };
    jobs?: Array<{
        id: number;
        production_order_id: number;
        stage: string;
        operation_code: string;
        defect_pieces: number;
        good_output_pieces: number;
        status: string;
    }>;
}

const props = defineProps<{
    orders: OrderItem[];
    selectedOrderId: number | null;
}>();

const form = useForm({
    production_order_id: props.selectedOrderId ?? null,
    packing_type: 'carton_and_polybag' as 'carton_and_polybag' | 'polybag_only',
    total_pieces: 0,
    pieces_per_polybag: 144, // 1 Gross per polybag standard
    polybags_per_carton: 12, // 12 polybags per carton default (12 x 144 = 1728 = 1 GG)
    pieces_per_carton: 1728,
    is_manual_cartons: false,
    total_cartons: 0,
    defect_pieces: 0,
    remarks: '',
});

const selected = computed(() => props.orders.find((order) => order.id === form.production_order_id));

const total_produced_pieces = ref<number>(0);

// Watch selected order to set default quantities
watch(selected, (order) => {
    if (order) {
        const planned = Number(order.planned_production_pieces || order.target_quantity_pieces || 0);
        total_produced_pieces.value = planned;
        // Pre-fill existing defect pieces logged in factory jobs if any
        const existingJobDefects = order.jobs?.reduce((sum, j) => sum + Number(j.defect_pieces ?? 0), 0) ?? 0;
        form.defect_pieces = existingJobDefects;
        // Good output pieces = Total produced - defects
        form.total_pieces = Math.max(0, total_produced_pieces.value - form.defect_pieces);
        recalculateCartonPieces();
    }
}, { immediate: true });

// Helper to convert pieces to GG
const toGg = (pieces: number) => (Number(pieces || 0) / 1728).toFixed(2);
const number = (val: number) => new Intl.NumberFormat('en-US').format(val || 0);

// Handlers for automatic defect deduction: Total Produced - Defect = Good Output
const onTotalProducedChange = (val: number) => {
    total_produced_pieces.value = Math.max(0, Number(val || 0));
    form.total_pieces = Math.max(0, total_produced_pieces.value - Number(form.defect_pieces || 0));
    recalculateCartonPieces();
};

const onDefectChange = (val: number) => {
    form.defect_pieces = Math.max(0, Number(val || 0));
    form.total_pieces = Math.max(0, Number(total_produced_pieces.value || 0) - form.defect_pieces);
    recalculateCartonPieces();
};

const onGoodPiecesChange = (val: number) => {
    form.total_pieces = Math.max(0, Number(val || 0));
    total_produced_pieces.value = form.total_pieces + Number(form.defect_pieces || 0);
    recalculateCartonPieces();
};

// Calculated polybags count
const totalPolybags = computed(() => {
    if (!form.pieces_per_polybag || form.pieces_per_polybag <= 0) return 0;
    return Math.ceil(Number(form.total_pieces) / Number(form.pieces_per_polybag));
});

// Update pieces_per_carton when polybags_per_carton or pieces_per_polybag change
const recalculateCartonPieces = () => {
    if (form.packing_type === 'carton_and_polybag') {
        const polyPerCarton = Math.max(1, Number(form.polybags_per_carton) || 1);
        form.pieces_per_carton = form.pieces_per_polybag * polyPerCarton;
        if (!form.is_manual_cartons) {
            form.total_cartons = Math.ceil(totalPolybags.value / polyPerCarton);
        }
    } else {
        form.total_cartons = 0;
    }
};

watch(() => [form.polybags_per_carton, form.pieces_per_polybag, form.total_pieces, form.packing_type], () => {
    recalculateCartonPieces();
});

// When user manually updates pieces_per_carton
const onPiecesPerCartonChange = () => {
    if (form.pieces_per_carton > 0 && form.pieces_per_polybag > 0) {
        form.polybags_per_carton = Math.round(form.pieces_per_carton / form.pieces_per_polybag);
        if (!form.is_manual_cartons) {
            form.total_cartons = Math.ceil(Number(form.total_pieces) / Number(form.pieces_per_carton));
        }
    }
};

// Allocation calculations
const targetPieces = computed(() => Number(selected.value?.target_quantity_pieces ?? 0));
const targetGg = computed(() => toGg(targetPieces.value));

const orderAllocatedPieces = computed(() => {
    return Math.min(Number(form.total_pieces || 0), targetPieces.value);
});
const orderAllocatedGg = computed(() => toGg(orderAllocatedPieces.value));

const extraStockPieces = computed(() => {
    return Math.max(0, Number(form.total_pieces || 0) - targetPieces.value);
});
const extraStockGg = computed(() => toGg(extraStockPieces.value));

const defectPieces = computed(() => Math.max(0, Number(form.defect_pieces || 0)));
const defectGg = computed(() => toGg(defectPieces.value));

const defectPercentage = computed(() => {
    const total = Number(total_produced_pieces.value || 0);
    if (total <= 0) return '0.0';
    return ((defectPieces.value / total) * 100).toFixed(1);
});

// Preset button click handlers
const setOutputToTarget = () => {
    if (selected.value) {
        form.total_pieces = Number(selected.value.target_quantity_pieces);
        total_produced_pieces.value = form.total_pieces + Number(form.defect_pieces || 0);
        recalculateCartonPieces();
    }
};

const setOutputToPlanned = () => {
    if (selected.value) {
        total_produced_pieces.value = Number(selected.value.planned_production_pieces);
        form.total_pieces = Math.max(0, total_produced_pieces.value - Number(form.defect_pieces || 0));
        recalculateCartonPieces();
    }
};

const submit = () => {
    form.post(route('packing.store'));
};

const inputClass = 'mt-1 block w-full erp-input text-sm';
</script>

<template>
    <Head title="Final QC & Packing Run" />
    <ErpLayout title="Final QC & Packing Run">
        <PageHeader
            title="Final QC & Packing Run"
            subtitle="Close out inspected button output into polybags/cartons, fulfill buyer order delivery, and register leftover extra stock into Finished Goods."
        >
            <template #actions>
                <Link :href="route('packing.index')" class="btn-secondary px-3.5 py-2 text-xs font-semibold text-slate-700">
                    &larr; Back to Packing List
                </Link>
            </template>
        </PageHeader>

        <form class="space-y-6" @submit.prevent="submit">
            <!-- STEP 1: PRODUCTION ORDER SELECTION -->
            <section class="erp-card p-6">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3 mb-4">
                    <Factory class="h-5 w-5 text-brand-600" />
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">1. Production Order Selection</h2>
                        <p class="text-xs text-slate-500">Choose the production order ready for final QC inspection and warehouse packing.</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="text-xs font-semibold text-slate-700">Select Production Order *</label>
                        <select v-model="form.production_order_id" :class="inputClass" class="font-medium text-slate-900">
                            <option :value="null">— Select order to pack —</option>
                            <option v-for="order in orders" :key="order.id" :value="order.id">
                                {{ order.production_order_number }} · {{ order.sales_order?.customer?.company_name ?? 'Buyer' }} · {{ order.sales_order_item?.button_style_code }} ({{ order.sales_order_item?.color_code }} / {{ order.sales_order_item?.ligne }}L) · {{ Number(order.target_quantity_pieces).toLocaleString() }} pcs ({{ (Number(order.target_quantity_pieces)/1728).toFixed(2) }} GG)
                            </option>
                        </select>
                        <p v-if="form.errors.production_order_id" class="mt-1 text-xs text-rose-600 font-medium">
                            {{ form.errors.production_order_id }}
                        </p>
                    </div>
                </div>

                <!-- SELECTED ORDER SUMMARY BANNER -->
                <div v-if="selected" class="mt-5 rounded-xl border border-blue-100 bg-blue-50/60 p-4">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 text-xs">
                        <div>
                            <span class="text-slate-500 block">Buyer / Customer:</span>
                            <strong class="text-slate-900 text-sm font-bold">{{ selected.sales_order?.customer?.company_name ?? '—' }}</strong>
                            <span class="text-[11px] text-slate-500 block">SO: {{ selected.sales_order?.order_number ?? '—' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Button Style &amp; Ligne:</span>
                            <strong class="text-slate-900 text-sm font-bold">{{ selected.sales_order_item?.button_style_code }}</strong>
                            <span class="text-[11px] text-slate-500 block">{{ selected.sales_order_item?.color_code }} · {{ selected.sales_order_item?.ligne }} Ligne</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Buyer Order Target:</span>
                            <strong class="text-brand-700 text-sm font-bold">{{ number(selected.target_quantity_pieces) }} pcs</strong>
                            <span class="text-[11px] text-brand-600 font-mono block">≈ {{ toGg(selected.target_quantity_pieces) }} GG</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Planned with Factory Buffer:</span>
                            <strong class="text-slate-800 text-sm font-bold">{{ number(selected.planned_production_pieces) }} pcs</strong>
                            <span class="text-[11px] text-slate-500 font-mono block">≈ {{ toGg(selected.planned_production_pieces) }} GG</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- STEP 2: TOTAL PRODUCTION PIECES & QC DEFECT COUNT -->
            <section class="erp-card p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3 mb-4">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="h-5 w-5 text-emerald-600" />
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">2. Production Output &amp; QC Inspection</h2>
                            <p class="text-xs text-slate-500">মোট উৎপাদিত বোতাম থেকে বাদ পড়া নষ্ট বোতাম মাইনাস হয়ে নেট প্যাকিং ও স্টক নির্ধারণ হবে।</p>
                        </div>
                    </div>
                    <div v-if="selected" class="flex items-center gap-2">
                        <button
                            type="button"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-xs transition"
                            @click="setOutputToTarget"
                        >
                            🎯 Exact Order ({{ number(selected.target_quantity_pieces) }} pcs)
                        </button>
                        <button
                            type="button"
                            class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-100 shadow-xs transition"
                            @click="setOutputToPlanned"
                        >
                            📦 Full Buffer ({{ number(selected.planned_production_pieces) }} pcs)
                        </button>
                    </div>
                </div>

                <!-- 3 CONNECTED METRICS: TOTAL PRODUCED - DEFECT = GOOD PACKED -->
                <div class="grid gap-4 sm:grid-cols-3">
                    <!-- 1. TOTAL PRODUCED -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-bold text-slate-700">১. মোট উৎপাদন (Total Output)</label>
                            <span class="text-[11px] font-mono text-slate-500">≈ {{ toGg(total_produced_pieces) }} GG</span>
                        </div>
                        <input
                            :value="total_produced_pieces"
                            type="number"
                            min="1"
                            class="block w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-base font-bold text-slate-900 shadow-xs font-mono focus:border-brand-500 focus:ring-brand-500"
                            @input="onTotalProducedChange(Number(($event.target as HTMLInputElement).value))"
                        />
                        <p class="mt-1.5 text-[11px] text-slate-400">মেশিন থেকে উৎপাদিত মোট বোতাম</p>
                    </div>

                    <!-- 2. QC DEFECT (MINUS) -->
                    <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-4">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-bold text-rose-800">২. বাদ পড়া নষ্ট (QC Defect -)</label>
                            <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-mono font-bold text-rose-700">
                                {{ defectPercentage }}% Scrap
                            </span>
                        </div>
                        <input
                            :value="form.defect_pieces"
                            type="number"
                            min="0"
                            class="block w-full rounded-lg border-rose-300 bg-white px-3 py-2 text-base font-bold text-rose-700 shadow-xs font-mono focus:border-rose-500 focus:ring-rose-500"
                            @input="onDefectChange(Number(($event.target as HTMLInputElement).value))"
                        />
                        <p class="mt-1.5 text-[11px] text-rose-600 font-mono">≈ {{ toGg(defectPieces) }} GG স্ক্র্যাপে জমা হবে</p>
                        <p v-if="form.errors.defect_pieces" class="mt-1 text-xs text-rose-600 font-medium">
                            {{ form.errors.defect_pieces }}
                        </p>
                    </div>

                    <!-- 3. NET GOOD PACKED (EQUALS) -->
                    <div class="rounded-xl border border-emerald-300 bg-emerald-50/60 p-4">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-bold text-emerald-900">৩. প্যাকিংযোগ্য ভালো মাল (Net Good =)</label>
                            <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[11px] font-mono font-bold text-emerald-800">
                                ≈ {{ toGg(form.total_pieces) }} GG
                            </span>
                        </div>
                        <input
                            :value="form.total_pieces"
                            type="number"
                            min="1"
                            class="block w-full rounded-lg border-emerald-400 bg-white px-3 py-2 text-base font-black text-emerald-800 shadow-xs font-mono focus:border-emerald-500 focus:ring-emerald-500"
                            @input="onGoodPiecesChange(Number(($event.target as HTMLInputElement).value))"
                        />
                        <p class="mt-1.5 text-[11px] text-emerald-700">মোট উৎপাদন থেকে নষ্ট বোতাম বাদ দেওয়া নেট সংখ্যা</p>
                        <p v-if="form.errors.total_pieces" class="mt-1 text-xs text-rose-600 font-medium">
                            {{ form.errors.total_pieces }}
                        </p>
                    </div>
                </div>

                <!-- ALLOCATION BREAKDOWN -->
                <div v-if="selected" class="mt-5 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
                        <Boxes class="h-4 w-4 text-brand-600" />
                        স্টক ও ডেলিভারি হিসাব (Allocation Breakdown)
                    </h3>

                    <div class="grid gap-3 sm:grid-cols-3">
                        <!-- 1. BUYER ORDER ALLOCATION -->
                        <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-3.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-600">১. বায়ার ডেলিভারি</span>
                                <Truck class="h-4 w-4 text-indigo-600" />
                            </div>
                            <p class="text-lg font-black text-indigo-900 mt-1 font-mono">
                                {{ number(orderAllocatedPieces) }} pcs
                            </p>
                            <p class="text-xs font-medium text-indigo-700 font-mono">
                                ≈ {{ orderAllocatedGg }} GG
                                <span v-if="orderAllocatedPieces === targetPieces" class="text-emerald-700 font-bold"> (100% Target)</span>
                                <span v-else class="text-amber-700 font-bold"> (Short: {{ number(targetPieces - orderAllocatedPieces) }} pcs)</span>
                            </p>
                            <p class="mt-1.5 text-[11px] text-slate-500">চালানের মাধ্যমে বায়ারকে ডেলিভারি করা হবে</p>
                        </div>

                        <!-- 2. EXTRA FREE STOCK -->
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-3.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-emerald-900">২. অতিরিক্ত ফ্রি স্টক (Extra Free)</span>
                                <Sparkles class="h-4 w-4 text-emerald-600" />
                            </div>
                            <p class="text-lg font-black text-emerald-800 mt-1 font-mono">
                                +{{ number(extraStockPieces) }} pcs
                            </p>
                            <p class="text-xs font-bold text-emerald-700 font-mono">
                                ≈ +{{ extraStockGg }} GG
                            </p>
                            <p class="mt-1.5 text-[11px] text-emerald-700">অর্ডারের অতিরিক্ত, ওয়্যারহাউসে ফ্রি স্টক জমা থাকবে</p>
                        </div>

                        <!-- 3. QC DEFECT / SCRAP -->
                        <div class="rounded-xl border border-rose-100 bg-rose-50/40 p-3.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-600">৩. ম্যানুফ্যাকচারিং স্ক্র্যাপ</span>
                                <ShieldAlert class="h-4 w-4 text-rose-600" />
                            </div>
                            <p class="text-lg font-black text-rose-700 mt-1 font-mono">
                                {{ number(defectPieces) }} pcs
                            </p>
                            <p class="text-xs font-medium text-rose-600 font-mono">
                                ≈ {{ defectGg }} GG ({{ defectPercentage }}%)
                            </p>
                            <p class="mt-1.5 text-[11px] text-slate-500">স্ক্র্যাপ লেজারে সংরক্ষিত হবে</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- STEP 3: PACKAGING CONFIGURATION (POLYBAGS & CARTONS) -->
            <section class="erp-card p-6">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3 mb-4">
                    <Package class="h-5 w-5 text-indigo-600" />
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">3. Packaging Configuration (প্যাকিং ও কার্টনিং)</h2>
                        <p class="text-xs text-slate-500">Configure polybag quantities, carton sizes, or choose polybag-only delivery without outer cartons.</p>
                    </div>
                </div>

                <!-- PACKING MODE SELECTOR -->
                <div class="mb-5">
                    <label class="text-xs font-bold text-slate-700 block mb-2">Packing Format / মোড়ক ধরণ *</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label
                            class="relative flex cursor-pointer rounded-xl border p-4 shadow-sm transition"
                            :class="form.packing_type === 'carton_and_polybag' ? 'border-brand-600 bg-brand-50/40 ring-2 ring-brand-500' : 'border-slate-200 bg-white hover:bg-slate-50'"
                        >
                            <input
                                v-model="form.packing_type"
                                type="radio"
                                value="carton_and_polybag"
                                class="sr-only"
                            />
                            <div class="flex items-center gap-3">
                                <div class="rounded-lg p-2" :class="form.packing_type === 'carton_and_polybag' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600'">
                                    <Boxes class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-900">📦 Cartons &amp; Polybags (কার্টন ও পলি প্যাক)</p>
                                    <p class="text-xs text-slate-500">Standard export/factory packaging in master corrugated cartons.</p>
                                </div>
                            </div>
                        </label>

                        <label
                            class="relative flex cursor-pointer rounded-xl border p-4 shadow-sm transition"
                            :class="form.packing_type === 'polybag_only' ? 'border-amber-600 bg-amber-50/40 ring-2 ring-amber-500' : 'border-slate-200 bg-white hover:bg-slate-50'"
                        >
                            <input
                                v-model="form.packing_type"
                                type="radio"
                                value="polybag_only"
                                class="sr-only"
                            />
                            <div class="flex items-center gap-3">
                                <div class="rounded-lg p-2" :class="form.packing_type === 'polybag_only' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600'">
                                    <Package class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-900">🛍️ Polybags Only / No Carton (শুধু পলি প্যাক / কার্টন ছাড়া)</p>
                                    <p class="text-xs text-slate-500">Direct shipment or local dispatch in polybags/master sacks without outer cartons.</p>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- PACKING FIELDS -->
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <!-- PIECES PER POLYBAG -->
                    <div>
                        <label class="text-xs font-semibold text-slate-700">Pieces / Polybag * (প্রতি পলিতে পিস)</label>
                        <input
                            v-model.number="form.pieces_per_polybag"
                            type="number"
                            min="1"
                            :class="inputClass"
                            @input="recalculateCartonPieces"
                        />
                        <p class="mt-1 text-[11px] text-slate-400">Standard: 144 pcs (1 Gross)</p>
                    </div>

                    <!-- WHEN CARTON PACKING IS SELECTED -->
                    <template v-if="form.packing_type === 'carton_and_polybag'">
                        <!-- POLYBAGS PER CARTON -->
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-semibold text-slate-700">Polybags / Carton * (কার্টনে পলি সংখ্যা)</label>
                                <span class="text-[11px] text-brand-600 font-medium">Auto-calculates</span>
                            </div>
                            <input
                                v-model.number="form.polybags_per_carton"
                                type="number"
                                min="1"
                                :class="inputClass"
                                @input="recalculateCartonPieces"
                            />
                            <p class="mt-1 text-[11px] text-slate-400">e.g. 10 or 12 polybags per carton</p>
                        </div>

                        <!-- PIECES PER CARTON -->
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-semibold text-slate-700">Pieces / Carton (কার্টনে মোট পিস)</label>
                                <span class="text-[11px] text-slate-400">{{ form.pieces_per_polybag }} × {{ form.polybags_per_carton }}</span>
                            </div>
                            <input
                                v-model.number="form.pieces_per_carton"
                                type="number"
                                min="1"
                                :class="inputClass"
                                @input="onPiecesPerCartonChange"
                            />
                            <p class="mt-1 text-[11px] text-slate-400">
                                ≈ {{ (Number(form.pieces_per_carton || 0) / 1728).toFixed(2) }} GG / carton
                            </p>
                        </div>

                        <!-- MANUAL CARTON COUNT OVERRIDE -->
                        <div class="sm:col-span-2 lg:col-span-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                            <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-800">
                                <input
                                    v-model="form.is_manual_cartons"
                                    type="checkbox"
                                    class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                    @change="recalculateCartonPieces"
                                />
                                কার্টন সংখ্যা ম্যানুয়ালি সেট করুন (কার্টনের আকার ছোট/বড় হলে বা নির্দিষ্ট কার্টন সংখ্যা থাকলে)
                            </label>

                            <div v-if="form.is_manual_cartons" class="mt-3 max-w-xs">
                                <label class="text-xs font-medium text-slate-600">Manual Total Cartons Count *</label>
                                <input
                                    v-model.number="form.total_cartons"
                                    type="number"
                                    min="1"
                                    :class="inputClass"
                                />
                                <p class="mt-1 text-[11px] text-amber-700">
                                    কার্টনের সংখ্যা স্বয়ংক্রিয় গণনার পরিবর্তে সরাসরি এই সংখ্যা সংরক্ষণ করা হবে।
                                </p>
                            </div>
                        </div>
                    </template>

                    <!-- WHEN POLYBAG ONLY IS SELECTED -->
                    <div v-else class="sm:col-span-2 lg:col-span-3 rounded-xl border border-amber-200 bg-amber-50/50 p-4">
                        <div class="flex items-start gap-3">
                            <Info class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" />
                            <div>
                                <p class="text-xs font-bold text-amber-900">কার্টন ছাড়া প্যাকিং মোড সক্রিয় (Polybag Only)</p>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    কোনো আউটার কার্টন তৈরি হবে না। মোট {{ totalPolybags }} টি পলি প্যাক সরাসরি ওয়্যারহাউসে রেডি থাকবে এবং চালানের মাধ্যমে ডেলিভারি করা যাবে।
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- REMARKS -->
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="text-xs font-semibold text-slate-700">Remarks / Packaging Notes</label>
                        <input
                            v-model="form.remarks"
                            placeholder="e.g. Packed with silica gel, buyer barcode stickers attached..."
                            :class="inputClass"
                        />
                    </div>
                </div>
            </section>

            <!-- STEP 4: FINAL PACKING SUMMARY PREVIEW -->
            <section class="erp-card p-6 bg-gradient-to-br from-slate-900 to-slate-800 text-white">
                <div class="flex items-center justify-between border-b border-slate-700 pb-3 mb-4">
                    <div>
                        <h2 class="text-sm font-bold text-white flex items-center gap-2">
                            <CheckCircle2 class="h-5 w-5 text-emerald-400" />
                            Final Run Verification (চূড়ান্ত প্যাকিং প্রিভিউ)
                        </h2>
                        <p class="text-xs text-slate-400">Review all counts before confirming warehouse lot creation.</p>
                    </div>
                    <span class="rounded-full bg-emerald-500/20 px-3 py-1 text-xs font-semibold text-emerald-300">
                        Ready to Commit
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4 lg:grid-cols-6">
                    <div>
                        <p class="text-xs text-slate-400">Total Packed</p>
                        <p class="text-xl font-bold font-mono">{{ number(form.total_pieces) }}</p>
                        <p class="text-[11px] text-emerald-400 font-mono">≈ {{ toGg(form.total_pieces) }} GG</p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Polybags</p>
                        <p class="text-xl font-bold font-mono text-amber-400">{{ totalPolybags }}</p>
                        <p class="text-[11px] text-slate-400">@ {{ form.pieces_per_polybag }} pcs/bag</p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Cartons</p>
                        <p class="text-xl font-bold font-mono text-cyan-400">
                            {{ form.packing_type === 'carton_and_polybag' ? (form.is_manual_cartons ? form.total_cartons : Math.ceil(totalPolybags / form.polybags_per_carton)) : '0 (None)' }}
                        </p>
                        <p class="text-[11px] text-slate-400">
                            {{ form.packing_type === 'carton_and_polybag' ? `${form.polybags_per_carton} bags/ctn` : 'Polybags only' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Order Delivery</p>
                        <p class="text-xl font-bold font-mono text-indigo-300">{{ number(orderAllocatedPieces) }}</p>
                        <p class="text-[11px] text-indigo-300 font-mono">≈ {{ orderAllocatedGg }} GG</p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Extra Free Stock</p>
                        <p class="text-xl font-bold font-mono text-emerald-400">+{{ number(extraStockPieces) }}</p>
                        <p class="text-[11px] text-emerald-300 font-mono">≈ +{{ extraStockGg }} GG</p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Defect Pieces</p>
                        <p class="text-xl font-bold font-mono text-rose-400">{{ number(defectPieces) }}</p>
                        <p class="text-[11px] text-rose-300 font-mono">{{ defectPercentage }}% Scrap</p>
                    </div>
                </div>
            </section>

            <!-- SUBMIT BUTTONS -->
            <div class="flex items-center gap-3 pt-2">
                <button
                    type="submit"
                    :disabled="form.processing || !form.production_order_id || form.total_pieces <= 0"
                    class="btn-primary inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white shadow-md disabled:opacity-50"
                >
                    <Package class="h-4 w-4" />
                    Complete Packing &amp; Receive to Warehouse
                </button>
                <Link
                    :href="route('packing.index')"
                    class="btn-secondary px-5 py-2.5 text-sm font-semibold text-slate-700"
                >
                    Cancel
                </Link>
            </div>
        </form>
    </ErpLayout>
</template>
