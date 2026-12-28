<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Boxes,
    Check,
    CheckCircle2,
    Clock,
    Cog,
    FileText,
    Layers,
    Package,
    Printer,
    Shield,
    ShieldAlert,
    ShieldCheck,
    Sparkles,
    Truck,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{
    order: any;
    summary: any;
    pipelines?: any[];
    latestClearance: any | null;
    challans?: any[];
    canModify?: boolean;
}>();

const page = usePage<{ auth: { user: any } }>();
const user = computed(() => page.props.auth?.user);
const roles = computed<string[]>(() => (user.value?.roles ?? []).map((r: any) => r.name));

const isAdmin = computed(() => roles.value.some((r) => ['Admin', 'Managing Director'].includes(r)));
const isProduction = computed(() => isAdmin.value || roles.value.some((r) => ['Production', 'Production Manager'].includes(r)));
const isMarketing = computed(() => isAdmin.value || roles.value.some((r) => ['Marketing', 'Merchandiser'].includes(r)));
const isQc = computed(() => isAdmin.value || roles.value.some((r) => ['QC Inspector', 'QC'].includes(r)));

const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const number = (value: number) => new Intl.NumberFormat('en-US').format(value ?? 0);
const post = (name: string) => router.post(route(name, props.order.id));
const removeOrder = () => {
    if (confirm(`Delete sales order "${props.order.order_number}"?`)) {
        router.delete(route('sales-orders.destroy', props.order.id));
    }
};

const stageGroupLabel = (group: string) => {
    if (group === 'STAGE_PM') return 'Material Prep (Production Team)';
    if (group === 'STAGE_DESIGN') return 'Design & Machining (Designer)';
    if (group === 'STAGE_QC_PACKING') return 'Quality & Packing (QC Team)';
    return group;
};
</script>

<template>
    <Head :title="order.order_number" />
    <ErpLayout :title="order.order_number">
        <PageHeader :title="order.order_number" :subtitle="`${order.customer?.company_name} · Buyer PO ${order.customer_po_number ?? '—'}`">
            <template #actions>
                <!-- Production Team Action: Confirm Order -->
                <button
                    v-if="order.status === 'draft' && isProduction"
                    class="btn-primary px-3.5 py-2 text-sm font-medium text-white shadow-sm"
                    @click="post('sales-orders.confirm')"
                >
                    Confirm Order (Production)
                </button>

                <!-- Production Team Action: Start Production -->
                <button
                    v-if="['confirmed', 'in_production'].includes(order.status) && isProduction"
                    class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-medium text-white hover:bg-indigo-500 shadow-sm"
                    @click="post('sales-orders.start-production')"
                >
                    Start Production
                </button>

                <!-- Marketing indicator when draft is awaiting production confirmation -->
                <span
                    v-if="order.status === 'draft' && !isProduction"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200"
                >
                    <Clock class="h-3.5 w-3.5 text-amber-500" /> Sent to Production (Awaiting Confirmation)
                </span>

                <Link
                    v-if="canModify && (isMarketing || isAdmin)"
                    :href="route('sales-orders.edit', order.id)"
                    class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700"
                >
                    Edit
                </Link>

                <button
                    v-if="canModify && (isMarketing || isAdmin)"
                    type="button"
                    class="rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50"
                    @click="removeOrder"
                >
                    Delete
                </button>

                <button
                    v-if="!['completed', 'cancelled'].includes(order.status) && (isMarketing || isAdmin)"
                    class="rounded-lg border border-rose-200 bg-white px-3.5 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50"
                    @click="post('sales-orders.cancel')"
                >
                    Cancel Order
                </button>
                <StatusBadge :status="order.status" />
            </template>
        </PageHeader>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-6">
            <StatCard label="Order Value" :value="money(order.total_amount)" />
            <StatCard label="Ordered Pieces" :value="number(summary.ordered_pieces)" hint="Total required" />
            <StatCard label="Produced in FG" :value="number(summary.produced_pieces)" tone="success" hint="Finished goods" />
            <StatCard label="Delivered (Challan)" :value="number(summary.delivered_pieces)" tone="success" hint="Dispatched to buyer" />
            <StatCard label="Extra Stock Left" :value="number(summary.extra_stock_pieces)" tone="success" hint="Free excess in warehouse" />
            <StatCard label="Total Defect Pieces" :value="number(summary.total_defect_pieces)" tone="danger" :hint="`${summary.defect_rate_percent}% defect rate`" />
        </div>

        <!-- ========================================================================================= -->
        <!-- COMPLETE MULTI-STAGE PROCESS TRACKING (সব প্রসেস, কমপ্লিট ও বাকি এক পেজে) -->
        <!-- ========================================================================================= -->
        <section class="mt-6 space-y-6">
            <div class="flex flex-col gap-2 rounded-2xl border border-brand-200 bg-brand-50/40 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">
                        Live Order Process &amp; Floor Pipeline Tracking
                    </h2>
                    <p class="text-xs text-slate-600">
                        ফ্যাক্টরির প্রতিটি প্রসেস, চলমান কাজ এবং সম্পন্ন ও বাকি পিসের রিয়েল-টাইম ট্র্যাকিং।
                    </p>
                </div>
                <!-- Status Legend -->
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-emerald-800">
                        <Check class="h-3.5 w-3.5 text-emerald-600 stroke-[3]" /> Completed (সম্পন্ন)
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2.5 py-1 text-indigo-800">
                        <Sparkles class="h-3.5 w-3.5 text-indigo-600 animate-pulse" /> In Progress (চলমান)
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-200 px-2.5 py-1 text-slate-700">
                        <Clock class="h-3.5 w-3.5 text-slate-500" /> Remaining (বাকি প্রসেস)
                    </span>
                </div>
            </div>

            <!-- Pipeline Cards for Each Item -->
            <div v-for="itemPipe in pipelines" :key="itemPipe.item_id" class="erp-card overflow-hidden p-6 shadow-sm">
                <!-- Item Header & Counts -->
                <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-3.5">
                        <img
                            v-if="itemPipe.image_url"
                            :src="itemPipe.image_url"
                            :alt="itemPipe.style_code"
                            class="h-14 w-14 rounded-xl border border-slate-200 object-cover shadow-sm"
                        />
                        <div v-else class="flex h-14 w-14 items-center justify-center rounded-xl border border-dashed border-slate-200 text-xs text-slate-400">
                            No img
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-black text-slate-900">{{ itemPipe.style_code }}</h3>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ itemPipe.button_type }}</span>
                            </div>
                            <p class="text-xs text-slate-500">{{ itemPipe.spec }}</p>
                            <p v-if="itemPipe.production_order_number" class="mt-0.5 font-mono text-[11px] text-brand-600">
                                Production Order: {{ itemPipe.production_order_number }}
                            </p>
                        </div>
                    </div>

                    <!-- Target / Completed / Remaining Counter Badges -->
                    <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-5">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-2.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Ordered</span>
                            <span class="mt-0.5 block text-sm font-black text-slate-800">{{ number(itemPipe.ordered_pieces) }} <span class="text-[9px] font-normal text-slate-500">pcs</span></span>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-2.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-emerald-700">Produced (FG)</span>
                            <span class="mt-0.5 block text-sm font-black text-emerald-800">{{ number(itemPipe.produced_pieces) }} <span class="text-[9px] font-normal text-emerald-600">pcs</span></span>
                        </div>
                        <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-2.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-indigo-700">Delivered</span>
                            <span class="mt-0.5 block text-sm font-black text-indigo-800">{{ number(itemPipe.delivered_pieces) }} <span class="text-[9px] font-normal text-indigo-600">pcs</span></span>
                        </div>
                        <div class="rounded-xl border border-emerald-300 bg-emerald-100/70 p-2.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-emerald-800">Extra Stock Left</span>
                            <span class="mt-0.5 block text-sm font-black text-emerald-900">+{{ number(itemPipe.extra_stock_pieces) }} <span class="text-[9px] font-normal text-emerald-700">pcs</span></span>
                        </div>
                        <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-2.5">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-rose-700">Defects</span>
                            <span class="mt-0.5 block text-sm font-black text-rose-800">{{ number(itemPipe.defect_pieces) }} <span class="text-[9px] font-normal text-rose-600">pcs</span></span>
                        </div>
                    </div>
                </div>

                <!-- Progress Bar & Active Stage Summary -->
                <div class="mt-4 flex items-center justify-between text-xs">
                    <span class="font-medium text-slate-600">
                        Current Floor Stage: <strong class="text-slate-900">{{ itemPipe.current_step_name }}</strong>
                    </span>
                    <span class="font-bold text-slate-700">
                        {{ itemPipe.completed_stages_count }} of {{ itemPipe.total_stages_count }} Stages Done ({{ itemPipe.progress_percent }}%)
                    </span>
                </div>
                <div class="mt-2 h-2.5 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div
                        class="h-full rounded-full transition-all duration-700"
                        :class="itemPipe.progress_percent >= 100 ? 'bg-emerald-500' : 'bg-brand-500'"
                        :style="{ width: `${itemPipe.progress_percent}%` }"
                    />
                </div>

                <!-- 1. HORIZONTAL STEP PROGRESS PIPELINE (Visual Workflow Timeline) -->
                <div class="mt-6 overflow-x-auto pb-2">
                    <div class="flex min-w-[850px] items-center justify-between">
                        <template v-for="(stage, sIdx) in itemPipe.stages" :key="stage.code">
                            <!-- Step Node -->
                            <div class="relative flex flex-col items-center text-center group flex-1">
                                <!-- Status Icon Circle -->
                                <div
                                    class="relative flex h-10 w-10 items-center justify-center rounded-full text-xs font-bold transition shadow-sm"
                                    :class="{
                                        'bg-emerald-500 text-white ring-4 ring-emerald-100': stage.status === 'completed',
                                        'bg-indigo-600 text-white ring-4 ring-indigo-200 animate-pulse': stage.status === 'in_progress',
                                        'bg-slate-200 text-slate-500': stage.status === 'pending'
                                    }"
                                >
                                    <Check v-if="stage.status === 'completed'" class="h-5 w-5 stroke-[3]" />
                                    <Sparkles v-else-if="stage.status === 'in_progress'" class="h-5 w-5" />
                                    <span v-else>{{ stage.step }}</span>
                                </div>

                                <!-- Step Title -->
                                <p class="mt-2 text-xs font-bold leading-tight" :class="stage.status === 'completed' ? 'text-emerald-900' : (stage.status === 'in_progress' ? 'text-indigo-900' : 'text-slate-400')">
                                    {{ stage.name }}
                                </p>

                                <!-- Step Status Tag -->
                                <span
                                    class="mt-1 inline-block rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                                    :class="{
                                        'bg-emerald-100 text-emerald-800': stage.status === 'completed',
                                        'bg-indigo-100 text-indigo-800': stage.status === 'in_progress',
                                        'bg-slate-100 text-slate-500': stage.status === 'pending'
                                    }"
                                >
                                    {{ stage.status === 'completed' ? 'Done' : (stage.status === 'in_progress' ? 'Working' : 'Remaining') }}
                                </span>
                            </div>

                            <!-- Connector Line (Except last step) -->
                            <div
                                v-if="sIdx < itemPipe.stages.length - 1"
                                class="h-1 flex-1 -mt-7 rounded transition-colors"
                                :class="stage.status === 'completed' ? 'bg-emerald-400' : 'bg-slate-200'"
                            />
                        </template>
                    </div>
                </div>

                <!-- 2. DETAILED ALL-PROCESS LIST (Table showing full details of all stages on the same page) -->
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">
                        Detailed Process Breakdown (সবগুলো ধাপের বিস্তারিত স্থিতি)
                    </h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/80 text-left font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-3 py-2 text-center" style="width: 45px">Step</th>
                                    <th class="px-3 py-2">Process / Operation</th>
                                    <th class="px-3 py-2">Department Group</th>
                                    <th class="px-3 py-2 text-center">Status</th>
                                    <th class="px-3 py-2 text-right">Good Output (Pcs)</th>
                                    <th class="px-3 py-2 text-right">Defect (Pcs)</th>
                                    <th class="px-3 py-2">Machine / Operator</th>
                                    <th class="px-3 py-2 text-right">Completed At</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="stage in itemPipe.stages"
                                    :key="stage.code"
                                    class="transition"
                                    :class="{
                                        'bg-emerald-50/30': stage.status === 'completed',
                                        'bg-indigo-50/40 font-semibold': stage.status === 'in_progress',
                                        'text-slate-400': stage.status === 'pending'
                                    }"
                                >
                                    <td class="px-3 py-2.5 text-center font-bold">
                                        {{ stage.step }}
                                    </td>
                                    <td class="px-3 py-2.5 font-bold" :class="stage.status === 'completed' ? 'text-slate-900' : (stage.status === 'in_progress' ? 'text-indigo-900' : 'text-slate-500')">
                                        {{ stage.name }}
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-500">
                                        {{ stageGroupLabel(stage.stage_group) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <span
                                            v-if="stage.status === 'completed'"
                                            class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-800"
                                        >
                                            <Check class="h-3 w-3 stroke-[3]" /> Completed
                                        </span>
                                        <span
                                            v-else-if="stage.status === 'in_progress'"
                                            class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-bold text-indigo-800 animate-pulse"
                                        >
                                            <Sparkles class="h-3 w-3" /> In Progress
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500"
                                        >
                                            <Clock class="h-3 w-3" /> Remaining
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono" :class="stage.good_output_pieces > 0 ? 'font-bold text-emerald-700' : ''">
                                        {{ stage.good_output_pieces > 0 ? number(stage.good_output_pieces) : '—' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono" :class="stage.defect_pieces > 0 ? 'font-bold text-rose-600' : ''">
                                        {{ stage.defect_pieces > 0 ? number(stage.defect_pieces) : '—' }}
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <span v-if="stage.machine" class="font-medium text-slate-800">{{ stage.machine }}</span>
                                        <span v-if="stage.operator" class="text-slate-500"> ({{ stage.operator }})</span>
                                        <span v-if="!stage.machine && !stage.operator">—</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right text-slate-500">
                                        {{ stage.completed_at ?? '—' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================================= -->
        <!-- POST-DELIVERY EXTRA STOCK & CHALLANS RECONCILIATION -->
        <!-- ========================================================================================= -->
        <section class="mt-6 erp-panel overflow-hidden">
            <div class="flex flex-col gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Post-Delivery Extra Stock &amp; Challans Reconciliation (ডেলিভারি চালান ও এক্সট্রা স্টক হিসাব)
                    </h2>
                    <p class="text-xs text-slate-500">
                        বায়ারকে চালান ডেলিভারি দেওয়ার পর কত পিস ডেলিভারি হলো, আর ফ্যাক্টরি ওয়্যারহাউজে কত পিস এক্সট্রা স্টক রয়ে গেল।
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Link
                        v-if="(isQc || isAdmin) && summary.produced_pieces > summary.delivered_pieces"
                        :href="route('challans.create', { sales_order_id: order.id })"
                        class="btn-primary px-3.5 py-1.5 text-xs font-semibold text-white"
                    >
                        + Make Delivery Challan
                    </Link>
                    <Link
                        :href="route('finished-goods.index')"
                        class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700"
                    >
                        View Finished Goods Ledger &rarr;
                    </Link>
                </div>
            </div>

            <!-- 4-Box Reconciliation Summary -->
            <div class="grid grid-cols-2 gap-4 border-b border-slate-100 bg-slate-50/50 p-5 sm:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-3.5 text-center shadow-xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Produced (FG)</p>
                    <p class="mt-1 font-mono text-lg font-black text-slate-900">{{ number(summary.produced_pieces) }} pcs</p>
                    <p class="text-[10px] text-slate-500">Finished button output</p>
                </div>
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-3.5 text-center shadow-xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-700">Delivered to Buyer</p>
                    <p class="mt-1 font-mono text-lg font-black text-indigo-900">{{ number(summary.delivered_pieces) }} pcs</p>
                    <p class="text-[10px] text-indigo-600">Dispatched via challan(s)</p>
                </div>
                <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-3.5 text-center shadow-xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Extra / Leftover Stock</p>
                    <p class="mt-1 font-mono text-lg font-black text-emerald-900">+{{ number(summary.extra_stock_pieces) }} pcs</p>
                    <p class="text-[10px] font-semibold text-emerald-700">Free excess in warehouse</p>
                </div>
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-center shadow-xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-rose-800">Total Defect Pieces</p>
                    <p class="mt-1 font-mono text-lg font-black text-rose-900">{{ number(summary.total_defect_pieces) }} pcs</p>
                    <p class="text-[10px] font-semibold text-rose-700">{{ summary.defect_rate_percent }}% loss rate</p>
                </div>
            </div>

            <!-- Delivery Challans Table -->
            <div class="p-5">
                <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-600">
                    Dispatched Delivery Challans for this Order
                </h3>
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">Challan #</th>
                                <th class="px-4 py-2.5">Challan Date</th>
                                <th class="px-4 py-2.5">Driver &amp; Vehicle</th>
                                <th class="px-4 py-2.5 text-right">Total Cartons</th>
                                <th class="px-4 py-2.5 text-right font-bold text-indigo-900">Delivered Quantity</th>
                                <th class="px-4 py-2.5 text-center">Status</th>
                                <th class="px-4 py-2.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="challan in challans" :key="challan.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-bold text-slate-900">{{ challan.challan_number }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ challan.challan_date }}</td>
                                <td class="px-4 py-3 text-xs">
                                    <p class="font-medium text-slate-800">{{ challan.driver_name ?? '—' }}</p>
                                    <p class="text-slate-400">{{ challan.vehicle_number }} {{ challan.driver_phone ? `(${challan.driver_phone})` : '' }}</p>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs">{{ challan.total_cartons ?? 0 }} ctn</td>
                                <td class="px-4 py-3 text-right font-mono font-bold text-indigo-700">
                                    {{ number(challan.total_pieces) }} pcs
                                    <span class="text-[10px] font-normal text-slate-500">({{ challan.total_quantity_gg }} GG)</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <StatusBadge :status="challan.status" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <Link
                                            :href="route('challans.print', challan.id)"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 rounded bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200"
                                        >
                                            <Printer class="h-3 w-3" /> Print
                                        </Link>
                                        <Link
                                            :href="route('challans.show', challan.id)"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-800"
                                        >
                                            Details &rarr;
                                        </Link>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!challans || !challans.length">
                                <td colspan="7" class="px-4 py-8 text-center text-xs text-slate-400">
                                    No delivery challans prepared yet for this order.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Order Details & Clearance Grid -->
        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Order Details</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Order date</dt><dd class="font-medium">{{ order.order_date }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Delivery due</dt><dd class="font-medium">{{ order.delivery_due_date }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Payment terms</dt><dd class="font-medium">{{ order.payment_terms }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Currency</dt><dd class="font-medium">{{ order.currency }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd class="font-medium">{{ money(order.discount_amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Tax</dt><dd class="font-medium">{{ money(order.tax_amount) }}</dd></div>
                </dl>
            </section>

            <!-- Accounts Clearance -->
            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Accounts Clearance</h2>
                <template v-if="latestClearance">
                    <div class="flex items-center justify-between">
                        <StatusBadge :status="latestClearance.status" />
                        <span class="text-xs text-slate-400">{{ latestClearance.cleared_at ?? latestClearance.created_at }}</span>
                    </div>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-500">Customer due</dt><dd class="font-medium">{{ money(latestClearance.customer_total_due) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Oldest unpaid</dt><dd class="font-medium">{{ latestClearance.oldest_unpaid_age_days }} days</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-500">Evaluated by</dt><dd class="font-medium">{{ latestClearance.evaluated_by?.name ?? 'System' }}</dd></div>
                    </dl>
                    <p v-if="latestClearance.block_reason" class="mt-3 rounded-md bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ latestClearance.block_reason }}</p>
                    <Link v-if="!isProduction || isAdmin" :href="route('clearances.index')" class="mt-3 inline-block text-xs font-medium text-slate-600 hover:text-slate-900">Go to clearances →</Link>
                </template>
                <template v-else>
                    <p class="text-sm text-slate-500">Not yet evaluated.</p>
                    <button v-if="!isProduction || isAdmin" class="mt-3 btn-secondary px-3 py-1.5 text-xs font-medium text-slate-700" @click="post('clearances.evaluate')">Evaluate Clearance</button>
                </template>
            </section>

            <section class="erp-card p-5">
                <h2 class="mb-3 text-sm font-semibold text-slate-800">Documents</h2>
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs font-medium uppercase text-slate-400">Challans</p>
                        <Link v-for="challan in order.challans" :key="challan.id" :href="route('challans.show', challan.id)" class="mt-1 flex items-center justify-between rounded-md border border-slate-100 px-2 py-1.5 hover:bg-slate-50">
                            <span>{{ challan.challan_number }}</span>
                            <StatusBadge :status="challan.status" />
                        </Link>
                        <p v-if="!order.challans?.length" class="mt-1 text-xs text-slate-400">No challans yet.</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase text-slate-400">Invoices</p>
                        <Link v-for="invoice in order.invoices" :key="invoice.id" :href="route('invoices.show', invoice.id)" class="mt-1 flex items-center justify-between rounded-md border border-slate-100 px-2 py-1.5 hover:bg-slate-50">
                            <span>{{ invoice.invoice_number }}</span>
                            <span class="text-xs font-medium">{{ money(invoice.total_amount) }}</span>
                        </Link>
                        <p v-if="!order.invoices?.length" class="mt-1 text-xs text-slate-400">No invoices yet.</p>
                    </div>
                </div>
            </section>
        </div>

        <!-- Order Items Lines -->
        <section class="mt-6 erp-panel">
            <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-800">Order Items (Commercial)</h2></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Style</th>
                            <th class="px-4 py-3">Spec</th>
                            <th class="px-4 py-3 text-right">Qty GG</th>
                            <th class="px-4 py-3 text-right">Pieces</th>
                            <th class="px-4 py-3 text-right">Price / GG</th>
                            <th class="px-4 py-3 text-right">Line Total</th>
                            <th class="px-4 py-3 text-right">Delivered</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in order.items" :key="item.id">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <a v-if="item.image_url" :href="item.image_url" target="_blank" rel="noopener">
                                        <img :src="item.image_url" :alt="item.button_style_code" class="h-11 w-11 rounded-md border border-slate-200 object-cover" />
                                    </a>
                                    <div v-else class="flex h-11 w-11 items-center justify-center rounded-md border border-dashed border-slate-200 text-[9px] text-slate-400">No img</div>
                                    <div>
                                        <p class="font-medium text-slate-800">{{ item.button_style_code }}</p>
                                        <p class="text-xs text-slate-500">{{ item.button_type }}</p>
                                        <p v-if="item.sample_request?.sample_number" class="text-[11px] text-indigo-500">Sample {{ item.sample_request.sample_number }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ item.ligne }}L · {{ item.holes }} · {{ item.color_code }} / {{ item.finish }}</td>
                            <td class="px-4 py-3 text-right">{{ Number(item.quantity_gg).toFixed(4) }}</td>
                            <td class="px-4 py-3 text-right">{{ number(Math.round(item.quantity_gg * 1728)) }}</td>
                            <td class="px-4 py-3 text-right">{{ money(item.unit_price_per_gg) }}</td>
                            <td class="px-4 py-3 text-right font-medium">{{ money(item.line_total) }}</td>
                            <td class="px-4 py-3 text-right">{{ Number(item.delivered_gg).toFixed(4) }} GG</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Production Orders list (Visible to Production & Admin) -->
        <section v-if="isProduction" class="mt-6 erp-panel">
            <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-800">Production Orders (Floor Cards)</h2></div>
            <div class="divide-y divide-slate-100">
                <Link v-for="po in order.production_orders" :key="po.id" :href="route('production-orders.show', po.id)" class="flex items-center justify-between px-4 py-3 hover:bg-slate-50">
                    <div>
                        <p class="text-sm font-medium text-slate-800">{{ po.production_order_number }}</p>
                        <p class="text-xs text-slate-500">{{ po.jobs?.length ?? 0 }} jobs · {{ po.lots?.length ?? 0 }} finished lots · target {{ Number(po.target_quantity_gg).toFixed(4) }} GG</p>
                    </div>
                    <StatusBadge :status="po.status" />
                </Link>
                <p v-if="!order.production_orders?.length" class="px-4 py-8 text-center text-sm text-slate-400">No production orders yet. Confirm and start production.</p>
            </div>
        </section>
    </ErpLayout>
</template>
