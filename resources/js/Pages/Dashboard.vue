<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    ArrowRight,
    ArrowUpRight,
    Boxes,
    Briefcase,
    CheckCircle2,
    Clock,
    Cog,
    Cpu,
    DollarSign,
    Eye,
    Factory,
    FileText,
    FlaskConical,
    HardHat,
    History,
    Laptop,
    Lock,
    Monitor,
    Package,
    PackageCheck,
    PackageMinus,
    PackagePlus,
    Plus,
    Printer,
    ShieldAlert,
    ShieldCheck,
    ShoppingCart,
    Sliders,
    Sparkles,
    Truck,
    Users,
    Warehouse,
    Wrench,
    X,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{
    roleType: 'marketing' | 'production' | 'designer' | 'qc' | 'store' | 'admin';
    stats: Record<string, number>;
    orderTracking: any[];
    productionQueue: any[];
    recentSamples: any[];
    recentOrders: any[];
    recentProduction: any[];
    storeLowStockList?: any[];
    storeLowStockPartsList?: any[];
    machinesUnderAttention?: any[];
    assetsUnderRepairList?: any[];
    assetsReadyInStoreList?: any[];
    recentStockLedgers?: any[];
    recentPartsLedgers?: any[];
    recentAssetLogs?: any[];
}>();

const page = usePage<{ auth: { user: any } }>();
const user = computed(() => page.props.auth?.user);
const firstName = computed(() => (user.value?.name ?? 'Team').split(' ')[0]);
const today = new Intl.DateTimeFormat('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date());

const number = (value: number) => new Intl.NumberFormat('en-US').format(value ?? 0);
const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const moneyBdt = (value: number) => '৳ ' + new Intl.NumberFormat('en-BD').format(value ?? 0);

const storeStockTab = ref<'chemicals' | 'parts'>('chemicals');
const storeActivityTab = ref<'chemicals' | 'parts' | 'assets'>('chemicals');
const previewImageModal = ref<string | null>(null);

// Buyer Sample Process Update (Production Floor & Marketing)
const showSampleProcessModal = ref(false);
const activeSample = ref<any | null>(null);
const modalMode = ref<'production' | 'marketing'>('production');

const sampleProcessForm = useForm({
    status: 'lab_in_progress',
    process_notes: '',
});

const openSampleProcessModal = (sample: any, mode: 'production' | 'marketing' = 'production') => {
    activeSample.value = sample;
    modalMode.value = mode;

    if (mode === 'production') {
        const prodStages = ['pending', 'lab_in_progress', 'in_casting', 'in_machining', 'in_polishing', 'sample_ready'];
        sampleProcessForm.status = prodStages.includes(sample.status) ? sample.status : 'lab_in_progress';
    } else {
        const buyerStages = ['approved', 'rejected', 'converted'];
        sampleProcessForm.status = buyerStages.includes(sample.status) ? sample.status : 'approved';
    }

    sampleProcessForm.process_notes = sample.process_notes || '';
    showSampleProcessModal.value = true;
};

const submitSampleProcess = () => {
    if (!activeSample.value) return;
    sampleProcessForm.post(route('samples.status', activeSample.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showSampleProcessModal.value = false;
            activeSample.value = null;
        },
    });
};
</script>

<template>
    <Head title="Dashboard" />
    <ErpLayout :title="
        roleType === 'marketing' ? 'Marketing Dashboard' :
        (roleType === 'production' ? 'Material Prep Dashboard' :
        (roleType === 'designer' ? 'Design & Machining Dashboard' :
        (roleType === 'qc' ? 'Quality & Packing Dashboard' :
        (roleType === 'store' ? 'Store & Warehouse Dashboard' : 'Operations Dashboard'))))
    ">
        <PageHeader
            :title="
                roleType === 'marketing' ? 'Commercial & Marketing Dashboard' :
                (roleType === 'production' ? 'Material Prep & Casting Dashboard' :
                (roleType === 'designer' ? 'Tooling & Design Dashboard' :
                (roleType === 'qc' ? 'Quality & Packing Dashboard' :
                (roleType === 'store' ? 'Factory Store & Warehouse Dashboard' : 'Operations Dashboard'))))
            "
            :subtitle="
                roleType === 'marketing'
                    ? 'Manage buyer accounts, send sample requests, create sales orders and track live factory floor progress.'
                    : (roleType === 'production'
                        ? 'Material preparation, chemical batch formulation, sheet/rod casting and blank punching (3 processes).'
                        : (roleType === 'designer'
                            ? 'Tooling & design floor: Turning & rim shaping, hole drilling, laser engraving and barrel polishing (4 processes).'
                            : (roleType === 'qc'
                                ? 'Quality inspection, defect classification, polybag & carton packing and finished goods warehouse (2 processes).'
                                : (roleType === 'store'
                                    ? 'Raw materials stock management: chemical receipts, automatic recipe deductions, manual issues and live balances.'
                                    : 'Complete executive view of commercial, production, quality, financials and team members.'))))
            "
        >
            <template #actions>
                <!-- Marketing Actions -->
                <div v-if="roleType === 'marketing'" class="flex flex-wrap items-center gap-2">
                    <Link :href="route('customers.create')" class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700">
                        + New Customer
                    </Link>
                    <Link :href="route('samples.create')" class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700">
                        + New Sample
                    </Link>
                    <Link :href="route('sales-orders.create')" class="btn-primary px-3.5 py-1.5 text-xs font-semibold text-white">
                        + New Sales Order
                    </Link>
                </div>

                <!-- Production Actions -->
                <div v-else-if="roleType === 'production'" class="flex flex-wrap items-center gap-2">
                    <Link :href="route('production-orders.index')" class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700">
                        Production Orders
                    </Link>
                    <Link :href="route('materials.index')" class="btn-primary px-3.5 py-1.5 text-xs font-semibold text-white">
                        Raw Materials
                    </Link>
                </div>

                <!-- Designer Actions -->
                <div v-else-if="roleType === 'designer'" class="flex flex-wrap items-center gap-2">
                    <Link :href="route('production-orders.index')" class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700">
                        Production Orders
                    </Link>
                    <Link :href="route('products.index')" class="btn-primary px-3.5 py-1.5 text-xs font-semibold text-white">
                        Products Catalog
                    </Link>
                </div>

                <!-- QC Actions -->
                <div v-else-if="roleType === 'qc'" class="flex flex-wrap items-center gap-2">
                    <Link :href="route('qc-inspections.create')" class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700">
                        + New QC Inspection
                    </Link>
                    <Link :href="route('packing.create')" class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700">
                        + New Packing
                    </Link>
                    <Link :href="route('challans.create')" class="btn-primary px-3.5 py-1.5 text-xs font-semibold text-white">
                        + Make Delivery Challan
                    </Link>
                </div>

                <!-- Store Keeper Actions -->
                <div v-else-if="roleType === 'store'" class="flex flex-wrap items-center gap-2">
                    <Link :href="route('materials.index')" class="btn-primary px-3.5 py-1.5 text-xs font-semibold text-white">
                        Manage Store &amp; Stock In/Out
                    </Link>
                    <Link :href="route('finished-goods.index')" class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700">
                        Finished Goods &amp; Excess
                    </Link>
                    <Link :href="route('challans.index')" class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700">
                        Delivery Challans
                    </Link>
                </div>

                <!-- Admin Actions -->
                <div v-else class="flex flex-wrap items-center gap-2">
                    <Link :href="route('users.create')" class="btn-secondary px-3 py-1.5 text-xs font-semibold text-slate-700">
                        + Create User
                    </Link>
                    <Link :href="route('sales-orders.create')" class="btn-primary px-3.5 py-1.5 text-xs font-semibold text-white">
                        + New Sales Order
                    </Link>
                </div>
            </template>
        </PageHeader>

        <!-- Welcome Banner Card -->
        <section class="relative overflow-hidden rounded-2xl bg-ink-gradient-radial p-6 text-white shadow-lift ring-1 ring-inset ring-white/10 sm:p-7">
            <div class="pointer-events-none absolute inset-0 bg-grid-light bg-[size:32px_32px] opacity-[0.05]" />
            <div class="pointer-events-none absolute inset-0 erp-noise opacity-70" />
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 animate-float rounded-full bg-brand-500/30 blur-3xl" />

            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/25 bg-emerald-400/10 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400" />
                            {{ roleType.toUpperCase() }} PORTAL ACTIVE
                        </span>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-300">{{ today }}</p>
                    </div>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight">Welcome back, {{ firstName }}.</h2>
                    <p class="mt-1 text-sm text-slate-300">
                        <template v-if="roleType === 'marketing'">
                            You have <span class="font-semibold text-white">{{ number(stats.open_orders) }}</span> open buyer orders and <span class="font-semibold text-white">{{ number(stats.draft_orders_pending) }}</span> orders awaiting production confirmation.
                        </template>
                        <template v-else-if="roleType === 'production'">
                            The floor is operating with <span class="font-semibold text-white">{{ number(stats.jobs_in_progress) }}</span> active machine jobs and <span class="font-semibold text-white">{{ number(stats.production_orders) }}</span> production orders.
                        </template>
                        <template v-else-if="roleType === 'designer'">
                            You have <span class="font-semibold text-white">{{ number(stats.design_jobs_pending) }}</span> design &amp; machining jobs queued for processing (Turning, Drilling, Laser &amp; Polishing).
                        </template>
                        <template v-else-if="roleType === 'qc'">
                            You have <span class="font-semibold text-white">{{ number(stats.qc_jobs_pending) }}</span> jobs queued for Quality Control inspection &amp; Polybag/Carton packing.
                        </template>
                        <template v-else-if="roleType === 'store'">
                            Factory store live: Tracking <span class="font-semibold text-white">{{ number(stats.store_total_materials) }}</span> raw materials &amp; chemicals. Currently <span class="font-semibold text-amber-300">{{ number(stats.store_low_stock_count) }}</span> items require purchase restock.
                        </template>
                        <template v-else>
                            Factory &amp; commercial operations live. <span class="font-semibold text-white">{{ number(stats.jobs_in_progress) }}</span> jobs running across all departments.
                        </template>
                    </p>
                </div>
            </div>
        </section>

        <!-- ========================================================================================= -->
        <!-- MARKETING DASHBOARD VIEW -->
        <!-- ========================================================================================= -->
        <template v-if="roleType === 'marketing'">
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <StatCard label="Active Buyers" :value="number(stats.customers)" :icon="Users" />
                <StatCard label="Orders In Floor" :value="number(stats.open_orders)" :icon="ShoppingCart" />
                <StatCard label="Sent To Production" :value="number(stats.draft_orders_pending)" hint="Awaiting confirm" tone="warning" :icon="Clock" />
                <StatCard label="Samples In Lab" :value="number(stats.samples_in_progress)" tone="warning" :icon="FlaskConical" />
                <StatCard label="Samples Approved" :value="number(stats.samples_approved)" tone="success" :icon="CheckCircle2" />
                <StatCard label="Completed Orders" :value="number(stats.completed_orders)" tone="success" :icon="PackageCheck" />
            </div>

            <!-- LIVE ORDER PROCESS & REMAINING TRACKER -->
            <section class="mt-6 erp-panel">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Factory Floor Order Progress &amp; Process Tracker</h2>
                        <p class="text-[11px] text-slate-400">Live operational status, active process stage, completed pieces and remaining count.</p>
                    </div>
                    <Link :href="route('sales-orders.index')" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700">
                        All Sales Orders <ArrowRight class="h-3.5 w-3.5" />
                    </Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Order &amp; Buyer</th>
                                <th class="px-4 py-3">Due Date</th>
                                <th class="px-4 py-3">Current Process / Stage</th>
                                <th class="px-4 py-3 text-right">Ordered (Pcs)</th>
                                <th class="px-4 py-3 text-right">Completed</th>
                                <th class="px-4 py-3 text-right text-rose-600 font-bold">Remaining</th>
                                <th class="px-4 py-3" style="width: 140px">Progress</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="order in orderTracking" :key="order.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-900">{{ order.order_number }}</p>
                                    <p class="text-xs text-slate-500">{{ order.customer }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600">
                                    {{ order.delivery_due_date ?? '—' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="order.status === 'draft' ? 'bg-amber-50 text-amber-700' : (order.status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700')"
                                    >
                                        <Sparkles class="h-3 w-3" />
                                        {{ order.current_process }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-medium text-slate-800">
                                    {{ number(order.ordered_pieces) }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-semibold text-emerald-600">
                                    {{ number(order.completed_pieces) }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-bold" :class="order.remaining_pieces > 0 ? 'text-rose-600' : 'text-slate-400'">
                                    {{ number(order.remaining_pieces) }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 rounded-full bg-slate-100 overflow-hidden">
                                            <div
                                                class="h-full rounded-full transition-all duration-500"
                                                :class="order.progress_percent >= 100 ? 'bg-emerald-500' : 'bg-brand-500'"
                                                :style="{ width: `${order.progress_percent}%` }"
                                            />
                                        </div>
                                        <span class="font-mono text-xs text-slate-500">{{ order.progress_percent }}%</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <Link :href="route('sales-orders.show', order.id)" class="text-xs font-semibold text-brand-600 hover:text-brand-800">
                                        Track &rarr;
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="!orderTracking.length">
                                <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-400">No active orders yet. Click "+ New Sales Order" to start.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Recent Samples List -->
            <div class="mt-6 grid gap-4 lg:grid-cols-2">
                <section class="erp-panel p-5">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Recent Buyer Samples &amp; Lab Trials</h2>
                            <p class="text-[11px] text-slate-400">Live floor development stages &amp; formulation status.</p>
                        </div>
                        <Link :href="route('samples.index')" class="text-xs font-semibold text-brand-600 hover:text-brand-700">View all</Link>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <div
                            v-for="sample in recentSamples"
                            :key="sample.id"
                            class="flex flex-col gap-2 py-3 hover:bg-slate-50/70 rounded-lg px-2 transition-colors"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="sample.image_url"
                                        :src="sample.image_url"
                                        :alt="sample.sample_number"
                                        class="h-10 w-10 rounded-md border border-slate-200 object-cover cursor-pointer hover:opacity-90"
                                        @click="previewImageModal = sample.image_url"
                                    />
                                    <div v-else class="flex h-10 w-10 items-center justify-center rounded-md border border-dashed border-slate-200 text-[9px] text-slate-400">No img</div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <Link :href="route('samples.show', sample.id)" class="font-semibold text-slate-900 hover:text-brand-600">
                                                {{ sample.sample_number }}
                                            </Link>
                                            <span class="text-xs font-mono font-medium text-slate-600 bg-slate-100 px-1 rounded">{{ sample.style_code }}</span>
                                        </div>
                                        <p class="text-xs text-slate-500">{{ sample.customer?.company_name }} · Due {{ sample.due_date ?? '—' }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <StatusBadge :status="sample.status" />
                                    <button
                                        v-if="!['approved', 'rejected', 'converted'].includes(sample.status)"
                                        type="button"
                                        class="rounded-lg bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-100 border border-emerald-200 inline-flex items-center gap-1 transition-colors"
                                        @click="openSampleProcessModal(sample, 'marketing')"
                                        title="Record Buyer Decision (Marketing Only)"
                                    >
                                        <Briefcase class="h-3 w-3" />
                                        Buyer Decision
                                    </button>
                                    <Link :href="route('samples.show', sample.id)" class="text-xs font-semibold text-brand-600 hover:text-brand-800">
                                        Track &rarr;
                                    </Link>
                                </div>
                            </div>
                            <!-- Process note from production floor -->
                            <div v-if="sample.process_notes" class="ml-13 rounded-md bg-indigo-50/60 border border-indigo-100/70 px-2.5 py-1 text-[11px] text-indigo-900 flex items-start gap-1.5">
                                <span class="font-bold text-indigo-700 shrink-0">Factory Note:</span>
                                <span class="italic text-indigo-800 truncate">{{ sample.process_notes }}</span>
                                <span v-if="sample.stage_updated_by" class="ml-auto text-[10px] text-indigo-500 shrink-0">({{ sample.stage_updated_by.name }})</span>
                            </div>
                        </div>
                        <p v-if="!recentSamples.length" class="py-6 text-center text-xs text-slate-400">No sample requests created yet.</p>
                    </div>
                </section>

                <section class="erp-panel p-5">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-800">Quick Marketing Actions</h2>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <Link :href="route('customers.create')" class="flex flex-col justify-between rounded-xl border border-slate-200 p-4 hover:border-brand-300 hover:bg-slate-50">
                            <div>
                                <Users class="h-5 w-5 text-brand-600" />
                                <p class="mt-2 text-sm font-bold text-slate-900">Add New Buyer</p>
                                <p class="text-xs text-slate-500">Register a new garments/apparel customer.</p>
                            </div>
                            <span class="mt-3 text-xs font-semibold text-brand-600">Register Buyer &rarr;</span>
                        </Link>

                        <Link :href="route('samples.create')" class="flex flex-col justify-between rounded-xl border border-slate-200 p-4 hover:border-brand-300 hover:bg-slate-50">
                            <div>
                                <FlaskConical class="h-5 w-5 text-indigo-600" />
                                <p class="mt-2 text-sm font-bold text-slate-900">Send Sample Request</p>
                                <p class="text-xs text-slate-500">Forward button reference to production lab.</p>
                            </div>
                            <span class="mt-3 text-xs font-semibold text-indigo-600">Send to Lab &rarr;</span>
                        </Link>

                        <Link :href="route('sales-orders.create')" class="flex flex-col justify-between rounded-xl border border-slate-200 p-4 sm:col-span-2 hover:border-brand-300 hover:bg-slate-50">
                            <div>
                                <ShoppingCart class="h-5 w-5 text-emerald-600" />
                                <p class="mt-2 text-sm font-bold text-slate-900">Create Sales Order</p>
                                <p class="text-xs text-slate-500">Create order from approved sample and submit to Production team.</p>
                            </div>
                            <span class="mt-3 text-xs font-semibold text-emerald-600">Submit Sales Order &rarr;</span>
                        </Link>
                    </div>
                </section>
            </div>
        </template>

        <!-- ========================================================================================= -->
        <!-- PRODUCTION DASHBOARD VIEW (Material Prep - 3 Processes) -->
        <!-- ========================================================================================= -->
        <template v-else-if="roleType === 'production'">
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <StatCard label="Jobs Running" :value="number(stats.jobs_in_progress)" tone="warning" :icon="Factory" />
                <StatCard label="Production Orders" :value="number(stats.production_orders)" :icon="Boxes" />
                <StatCard label="Pending Confirm" :value="number(stats.draft_orders_pending)" hint="New buyer orders" tone="warning" :icon="ShoppingCart" />
                <StatCard label="Sample Trials" :value="number(stats.pending_sample_trials)" hint="Lab recipes needed" tone="warning" :icon="FlaskConical" />
                <StatCard label="FG Pieces" :value="number(stats.finished_goods_pieces)" tone="success" :icon="PackageCheck" />
                <StatCard label="Low Stock Mat" :value="number(stats.low_stock_materials)" tone="danger" :icon="AlertTriangle" />
            </div>

            <div class="mt-6 grid gap-4 lg:grid-cols-2">
                <!-- Incoming Orders to Confirm & Start Production -->
                <section class="erp-panel p-5">
                    <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Incoming Buyer Orders (Marketing Submissions)</h2>
                            <p class="text-[11px] text-slate-400">Confirm order and generate floor job cards.</p>
                        </div>
                        <Link :href="route('sales-orders.index')" class="text-xs font-semibold text-brand-600 hover:text-brand-700">View orders</Link>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <div
                            v-for="order in recentOrders"
                            :key="order.id"
                            class="flex items-center justify-between py-3"
                        >
                            <div>
                                <p class="font-bold text-slate-900">{{ order.order_number }}</p>
                                <p class="text-xs text-slate-500">{{ order.customer?.company_name }} · Due {{ order.delivery_due_date }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <StatusBadge :status="order.status" />
                                <Link :href="route('sales-orders.show', order.id)" class="btn-secondary px-2.5 py-1 text-xs font-medium text-slate-700">
                                    {{ order.status === 'draft' ? 'Review & Confirm' : 'Open' }}
                                </Link>
                            </div>
                        </div>
                        <p v-if="!recentOrders.length" class="py-6 text-center text-xs text-slate-400">No incoming orders.</p>
                    </div>
                </section>

                <!-- Active Material Prep Queue (STAGE_PM) -->
                <section class="erp-panel p-5">
                    <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Material Prep Floor Queue (3 Processes)</h2>
                            <p class="text-[11px] text-slate-400">Assigned to Production: Lab Formulation, Casting &amp; Blank Punching/Slicing.</p>
                        </div>
                        <Link :href="route('production-orders.index')" class="text-xs font-semibold text-brand-600 hover:text-brand-700">All jobs</Link>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <Link
                            v-for="job in productionQueue"
                            :key="job.id"
                            :href="route('production-jobs.show', job.id)"
                            class="flex items-center justify-between py-3 hover:bg-slate-50"
                        >
                            <div>
                                <p class="font-semibold text-slate-900">{{ job.job_card_number }} · {{ job.operation_code.replace(/_/g, ' ') }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ job.production_order?.sales_order_item?.button_style_code }} · Machine: {{ job.machine?.name ?? 'Not assigned' }}
                                </p>
                            </div>
                            <StatusBadge :status="job.status" />
                        </Link>
                        <p v-if="!productionQueue.length" class="py-6 text-center text-xs text-slate-400">No pending jobs in Material Prep queue.</p>
                    </div>
                </section>
            </div>

            <!-- Buyer Sample Development & Lab Trials (Production Floor Tracking) -->
            <section class="mt-6 erp-panel p-5">
                <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="flex h-2.5 w-2.5 rounded-full bg-indigo-500 animate-pulse"></span>
                            <h2 class="text-sm font-bold text-slate-800">Buyer Sample Development &amp; Lab Trials</h2>
                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700">
                                {{ recentSamples.length }} samples
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Update button manufacturing progress: Lab Recipe &rarr; Casting &rarr; Machining &rarr; Polishing &rarr; Sample Ready.
                        </p>
                    </div>
                    <Link :href="route('samples.index')" class="text-xs font-semibold text-brand-600 hover:text-brand-700">
                        View all samples &rarr;
                    </Link>
                </div>

                <div class="divide-y divide-slate-100">
                    <div
                        v-for="sample in recentSamples"
                        :key="sample.id"
                        class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between hover:bg-slate-50/70 rounded-lg px-2 transition-colors"
                    >
                        <div class="flex items-start gap-3">
                            <img
                                v-if="sample.image_url"
                                :src="sample.image_url"
                                :alt="sample.sample_number"
                                class="h-12 w-12 rounded-lg border border-slate-200 object-cover shrink-0 cursor-pointer hover:opacity-90"
                                @click="previewImageModal = sample.image_url"
                            />
                            <div v-else class="flex h-12 w-12 items-center justify-center rounded-lg border border-dashed border-slate-200 text-[10px] text-slate-400 shrink-0">
                                No img
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <Link :href="route('samples.show', sample.id)" class="font-bold text-slate-900 hover:text-brand-600">
                                        {{ sample.sample_number }}
                                    </Link>
                                    <span class="font-mono text-xs text-slate-600 font-semibold bg-slate-100 px-1.5 py-0.5 rounded">{{ sample.style_code }}</span>
                                    <span class="text-xs text-slate-500">· {{ sample.ligne }}L {{ sample.finish }}</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Buyer: <strong class="text-slate-700">{{ sample.customer?.company_name }}</strong> · Due: {{ sample.due_date ?? '—' }} · Req: {{ sample.requested_quantity_pieces }} pcs
                                </p>
                                <div v-if="sample.process_notes" class="mt-1 flex items-center gap-1.5 text-xs text-slate-600 bg-slate-100/90 rounded px-2 py-0.5 max-w-xl">
                                    <span class="font-semibold text-slate-700 shrink-0">Floor Note:</span>
                                    <span class="italic text-slate-600 truncate">{{ sample.process_notes }}</span>
                                </div>
                                <p v-if="sample.stage_updated_by" class="mt-0.5 text-[10px] text-slate-400">
                                    Stage updated by {{ sample.stage_updated_by.name }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                            <StatusBadge :status="sample.status" />
                            <button
                                type="button"
                                class="btn-primary px-3 py-1.5 text-xs font-semibold text-white shadow-xs inline-flex items-center gap-1 hover:brightness-105"
                                @click="openSampleProcessModal(sample, 'production')"
                            >
                                <FlaskConical class="h-3.5 w-3.5" />
                                Update Stage
                            </button>
                            <Link
                                :href="route('samples.show', sample.id)"
                                class="btn-secondary px-2.5 py-1.5 text-xs font-medium text-slate-700"
                            >
                                Details &rarr;
                            </Link>
                        </div>
                    </div>

                    <p v-if="!recentSamples.length" class="py-8 text-center text-xs text-slate-400">
                        No buyer sample requests awaiting production floor action.
                    </p>
                </div>
            </section>
        </template>

        <!-- ========================================================================================= -->
        <!-- DESIGNER DASHBOARD VIEW (Design & Machining - 4 Processes) -->
        <!-- ========================================================================================= -->
        <template v-else-if="roleType === 'designer'">
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <StatCard label="Jobs In Progress" :value="number(stats.jobs_in_progress)" tone="warning" :icon="Factory" />
                <StatCard label="Design Jobs Queued" :value="number(stats.design_jobs_pending)" hint="Turning, drilling, laser" tone="warning" :icon="Clock" />
                <StatCard label="Completed Design Jobs" :value="number(stats.design_jobs_completed)" tone="success" :icon="CheckCircle2" />
                <StatCard label="Active Orders" :value="number(stats.production_orders)" :icon="Boxes" />
            </div>

            <div class="mt-6 grid gap-4 lg:grid-cols-3">
                <!-- Design & Machining Queue -->
                <section class="erp-panel p-5 lg:col-span-2">
                    <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Design &amp; Machining Floor Queue (4 Processes)</h2>
                            <p class="text-[11px] text-slate-400">Assigned exclusively to Designer: Turning, Drilling, Laser Engraving &amp; Polishing.</p>
                        </div>
                        <Link :href="route('production-orders.index')" class="text-xs font-semibold text-brand-600 hover:text-brand-700">All orders</Link>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <div
                            v-for="job in productionQueue"
                            :key="job.id"
                            class="flex items-center justify-between py-3"
                        >
                            <div>
                                <p class="font-bold text-slate-900">{{ job.job_card_number }} · {{ job.operation_code.replace(/_/g, ' ') }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ job.production_order?.sales_order_item?.button_style_code }} · Machine: {{ job.machine?.name ?? 'Not assigned' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <StatusBadge :status="job.status" />
                                <Link :href="route('production-jobs.show', job.id)" class="btn-primary px-3 py-1 text-xs font-semibold text-white">
                                    Work on Job &rarr;
                                </Link>
                            </div>
                        </div>
                        <p v-if="!productionQueue.length" class="py-8 text-center text-xs text-slate-400">No pending design/machining jobs in queue.</p>
                    </div>
                </section>

                <!-- Designer Guide / Info -->
                <section class="erp-card p-5">
                    <h2 class="text-sm font-bold text-slate-800">Assigned Responsibilities</h2>
                    <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                        As the <strong>Designer User</strong>, you have exclusive authorization to operate and complete all 4 processes in the <strong>Design &amp; Machining</strong> stage:
                    </p>
                    <ul class="mt-4 space-y-2.5 text-xs text-slate-600">
                        <li class="flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-violet-100 text-violet-700 font-bold text-[10px]">1</span>
                            Turning &amp; Rim Shaping
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-violet-100 text-violet-700 font-bold text-[10px]">2</span>
                            Hole Drilling (2-hole / 4-hole)
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-violet-100 text-violet-700 font-bold text-[10px]">3</span>
                            Laser Engraving (Logo / Brand)
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-violet-100 text-violet-700 font-bold text-[10px]">4</span>
                            Barrel Polishing &amp; Luster Finish
                        </li>
                    </ul>
                    <div class="mt-5 pt-4 border-t border-slate-100">
                        <Link :href="route('products.index')" class="text-xs font-semibold text-brand-600 hover:text-brand-800">
                            Browse Button Style Catalogs &rarr;
                        </Link>
                    </div>
                </section>
            </div>
        </template>

        <!-- ========================================================================================= -->
        <!-- QC DASHBOARD VIEW (Quality & Packing - 2 Processes) -->
        <!-- ========================================================================================= -->
        <template v-else-if="roleType === 'qc'">
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <StatCard label="Queued for QC/Packing" :value="number(stats.qc_jobs_pending)" tone="warning" :icon="ShieldCheck" />
                <StatCard label="Inspections Recorded" :value="number(stats.qc_inspections_total)" tone="success" :icon="CheckCircle2" />
                <StatCard label="Packing Orders" :value="number(stats.packing_completed_orders)" :icon="PackageCheck" />
                <StatCard label="Finished Goods Stock" :value="number(stats.finished_goods_pieces)" :icon="Warehouse" />
            </div>

            <div class="mt-6 grid gap-4 lg:grid-cols-3">
                <!-- QC & Packing Queue -->
                <section class="erp-panel p-5 lg:col-span-2">
                    <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Quality &amp; Packing Queue (2 Processes)</h2>
                            <p class="text-[11px] text-slate-400">Assigned exclusively to QC Inspector: Final QC Inspection &amp; Polybag/Carton Packing.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <Link :href="route('qc-inspections.create')" class="text-xs font-semibold text-brand-600 hover:text-brand-700">+ New QC</Link>
                            <span class="text-slate-300">·</span>
                            <Link :href="route('packing.create')" class="text-xs font-semibold text-brand-600 hover:text-brand-700">+ New Packing</Link>
                            <span class="text-slate-300">·</span>
                            <Link :href="route('challans.create')" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 font-bold">+ Make Challan</Link>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <div
                            v-for="job in productionQueue"
                            :key="job.id"
                            class="flex items-center justify-between py-3"
                        >
                            <div>
                                <p class="font-bold text-slate-900">{{ job.job_card_number }} · {{ job.operation_code.replace(/_/g, ' ') }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ job.production_order?.sales_order_item?.button_style_code }} · Machine: {{ job.machine?.name ?? 'QC Station' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <StatusBadge :status="job.status" />
                                <Link :href="route('production-jobs.show', job.id)" class="btn-primary px-3 py-1 text-xs font-semibold text-white">
                                    Process &rarr;
                                </Link>
                            </div>
                        </div>
                        <p v-if="!productionQueue.length" class="py-8 text-center text-xs text-slate-400">No pending QC or packing jobs in queue.</p>
                    </div>
                </section>

                <!-- QC Guide / Info -->
                <section class="erp-card p-5">
                    <h2 class="text-sm font-bold text-slate-800">Assigned Responsibilities</h2>
                    <p class="mt-1 text-xs text-slate-500 leading-relaxed">
                        As the <strong>QC Inspector User</strong>, you have exclusive authorization to operate and complete all processes in the <strong>Quality &amp; Packing</strong> stage:
                    </p>
                    <ul class="mt-4 space-y-2.5 text-xs text-slate-600">
                        <li class="flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-fuchsia-100 text-fuchsia-700 font-bold text-[10px]">1</span>
                            Final QC Inspection &amp; Defect Classification
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-fuchsia-100 text-fuchsia-700 font-bold text-[10px]">2</span>
                            Polybag &amp; Carton Packing &rarr; FG Lot Generation
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">3</span>
                            Make Delivery Challans &amp; Dispatch to Buyers
                        </li>
                    </ul>
                    <div class="mt-5 space-y-2 pt-4 border-t border-slate-100">
                        <Link :href="route('qc-inspections.index')" class="block text-xs font-semibold text-brand-600 hover:text-brand-800">
                            View All QC Inspection Logs &rarr;
                        </Link>
                        <Link :href="route('challans.index')" class="block text-xs font-semibold text-brand-600 hover:text-brand-800">
                            View &amp; Create Delivery Challans &rarr;
                        </Link>
                        <Link :href="route('finished-goods.index')" class="block text-xs font-semibold text-brand-600 hover:text-brand-800">
                            Check Finished Goods &amp; Extra Stock &rarr;
                        </Link>
                    </div>
                </section>
            </div>
        </template>

        <!-- ========================================================================================= -->
        <!-- STORE KEEPER DASHBOARD VIEW (Chemicals, Spare Parts, Machines & IT Fixed Assets)            -->
        <!-- ========================================================================================= -->
        <template v-else-if="roleType === 'store'">
            <!-- Top 8 Store & Plant Executive KPI Cards -->
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-4">
                <!-- 1. Raw Materials Stock -->
                <StatCard
                    label="Raw Materials Stock"
                    :value="number(stats.store_total_materials)"
                    :hint="stats.store_low_stock_count > 0 ? `${stats.store_low_stock_count} low stock alerts` : 'All at safe level'"
                    :tone="stats.store_low_stock_count > 0 ? 'warning' : 'default'"
                    :icon="Boxes"
                />

                <!-- 2. Chemical Store Value -->
                <StatCard
                    label="Chemical Store Value"
                    :value="money(stats.store_stock_value)"
                    hint="Resin, Pigments, Catalysts"
                    tone="success"
                    :icon="DollarSign"
                />

                <!-- 3. Spare Parts Items -->
                <StatCard
                    label="Spare Parts &amp; Items"
                    :value="number(stats.store_total_spare_parts)"
                    :hint="stats.store_low_stock_parts_count > 0 ? `${stats.store_low_stock_parts_count} need restock` : '6 sections stocked'"
                    :tone="stats.store_low_stock_parts_count > 0 ? 'warning' : 'default'"
                    :icon="Wrench"
                />

                <!-- 4. Spare Parts Valuation -->
                <StatCard
                    label="Spare Parts Valuation"
                    :value="moneyBdt(stats.store_parts_stock_value)"
                    hint="Belts, Bearings &amp; Button Parts"
                    tone="success"
                    :icon="DollarSign"
                />

                <!-- 5. Factory Machines Health -->
                <StatCard
                    label="Operational Machines"
                    :value="`${number(stats.machines_operational)} / ${number(stats.machines_total)}`"
                    :hint="`${(stats.machines_maintenance || 0) + (stats.machines_breakdown || 0)} under servicing / idle`"
                    :tone="((stats.machines_maintenance || 0) + (stats.machines_breakdown || 0)) > 0 ? 'warning' : 'success'"
                    :icon="Factory"
                />

                <!-- 6. Machines Needing Attention -->
                <StatCard
                    label="Machines Needing Attention"
                    :value="number((stats.machines_maintenance || 0) + (stats.machines_breakdown || 0))"
                    :hint="stats.machines_breakdown > 0 ? `${stats.machines_breakdown} breakdown urgent` : 'Routine overhaul / repair'"
                    :tone="(stats.machines_breakdown || 0) > 0 ? 'danger' : ((stats.machines_maintenance || 0) > 0 ? 'warning' : 'default')"
                    :icon="AlertTriangle"
                />

                <!-- 7. IT & Office Devices in Store -->
                <StatCard
                    label="IT Devices in Store"
                    :value="`${number(stats.assets_in_store)} Ready`"
                    :hint="`${number(stats.assets_in_use)} deployed in office`"
                    tone="default"
                    :icon="Laptop"
                />

                <!-- 8. IT Store Valuation -->
                <StatCard
                    label="IT &amp; Fixed Assets Value"
                    :value="moneyBdt(stats.assets_valuation)"
                    :hint="`${number(stats.assets_under_repair)} under repair`"
                    tone="success"
                    :icon="ShieldCheck"
                />
            </div>

            <!-- Five Portals Quick Control Center -->
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Factory Store Operational Portals</h2>
                        <p class="text-xs text-slate-500">Fast access to Raw Materials, Spare Parts, Factory Machinery, IT Devices &amp; Finished Goods.</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 font-mono text-xs font-bold text-emerald-800 border border-emerald-200">
                        Central Store Ecosystem
                    </span>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    <!-- Chemicals Portal -->
                    <Link
                        :href="route('monthly-statements.index')"
                        class="group flex flex-col justify-between rounded-xl border border-amber-200 bg-gradient-to-b from-amber-50/50 to-white p-3.5 transition-all hover:border-amber-300 hover:shadow-sm"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-100 text-amber-800">
                                <FlaskConical class="h-5 w-5" />
                            </div>
                            <span class="text-[10px] font-bold text-amber-700 bg-amber-100/60 px-1.5 py-0.5 rounded">Store &amp; Statement</span>
                        </div>
                        <div class="mt-3">
                            <h3 class="text-xs font-bold text-slate-900 group-hover:text-amber-800 transition-colors">Chemicals &amp; Resin</h3>
                            <p class="text-[11px] text-slate-500">Auto recipe deductions &amp; reports</p>
                        </div>
                    </Link>

                    <!-- Spare Parts Portal -->
                    <Link
                        :href="route('monthly-parts-statements.index')"
                        class="group flex flex-col justify-between rounded-xl border border-emerald-200 bg-gradient-to-b from-emerald-50/50 to-white p-3.5 transition-all hover:border-emerald-300 hover:shadow-sm"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
                                <Wrench class="h-5 w-5" />
                            </div>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100/60 px-1.5 py-0.5 rounded">6 Sections</span>
                        </div>
                        <div class="mt-3">
                            <h3 class="text-xs font-bold text-slate-900 group-hover:text-emerald-800 transition-colors">Spare Parts Store</h3>
                            <p class="text-[11px] text-slate-500">Stock in, machine issue &amp; balance</p>
                        </div>
                    </Link>

                    <!-- Factory Machines Portal -->
                    <Link
                        :href="route('machines.index')"
                        class="group flex flex-col justify-between rounded-xl border border-sky-200 bg-gradient-to-b from-sky-50/50 to-white p-3.5 transition-all hover:border-sky-300 hover:shadow-sm"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-100 text-sky-800">
                                <Factory class="h-5 w-5" />
                            </div>
                            <span class="text-[10px] font-bold text-sky-700 bg-sky-100/60 px-1.5 py-0.5 rounded">Live Health</span>
                        </div>
                        <div class="mt-3">
                            <h3 class="text-xs font-bold text-slate-900 group-hover:text-sky-800 transition-colors">Factory Machines</h3>
                            <p class="text-[11px] text-slate-500">Operational, idle &amp; service logs</p>
                        </div>
                    </Link>

                    <!-- IT Devices Portal -->
                    <Link
                        :href="route('assets.index')"
                        class="group flex flex-col justify-between rounded-xl border border-indigo-200 bg-gradient-to-b from-indigo-50/50 to-white p-3.5 transition-all hover:border-indigo-300 hover:shadow-sm"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-100 text-indigo-800">
                                <Laptop class="h-5 w-5" />
                            </div>
                            <span class="text-[10px] font-bold text-indigo-700 bg-indigo-100/60 px-1.5 py-0.5 rounded">Fixed Assets</span>
                        </div>
                        <div class="mt-3">
                            <h3 class="text-xs font-bold text-slate-900 group-hover:text-indigo-800 transition-colors">IT &amp; Office Devices</h3>
                            <p class="text-[11px] text-slate-500">PC, Printer, CCTV &amp; assignments</p>
                        </div>
                    </Link>

                    <!-- Finished Goods & Challans -->
                    <Link
                        :href="route('finished-goods.index')"
                        class="group flex flex-col justify-between rounded-xl border border-slate-200 bg-gradient-to-b from-slate-50/50 to-white p-3.5 transition-all hover:border-slate-300 hover:shadow-sm"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-800">
                                <Warehouse class="h-5 w-5" />
                            </div>
                            <span class="text-[10px] font-bold text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded">Dispatch</span>
                        </div>
                        <div class="mt-3">
                            <h3 class="text-xs font-bold text-slate-900 group-hover:text-slate-800 transition-colors">Finished Goods</h3>
                            <p class="text-[11px] text-slate-500">Cartons &amp; delivery challans</p>
                        </div>
                    </Link>
                </div>
            </section>

            <!-- Main Attention & Operations Grid (2 Columns) -->
            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <!-- COLUMN 1: CRITICAL LOW STOCK ALERTS HUB (Tabbed: Chemicals vs Spare Parts) -->
                <section class="erp-panel p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2">
                                <div class="rounded-lg bg-amber-100 p-1.5 text-amber-700">
                                    <AlertTriangle class="h-4 w-4" />
                                </div>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-900">Critical Low Stock Alerts</h2>
                                    <p class="text-[11px] text-slate-500">Items currently at or below minimum safety stock.</p>
                                </div>
                            </div>

                            <!-- Tabs Switcher -->
                            <div class="flex items-center rounded-lg bg-slate-100 p-0.5 text-xs font-semibold">
                                <button
                                    type="button"
                                    class="rounded-md px-2.5 py-1 transition-all"
                                    :class="storeStockTab === 'chemicals' ? 'bg-white font-bold text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    @click="storeStockTab = 'chemicals'"
                                >
                                    Chemicals ({{ storeLowStockList?.length || 0 }})
                                </button>
                                <button
                                    type="button"
                                    class="rounded-md px-2.5 py-1 transition-all"
                                    :class="storeStockTab === 'parts' ? 'bg-white font-bold text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    @click="storeStockTab = 'parts'"
                                >
                                    Spare Parts ({{ storeLowStockPartsList?.length || 0 }})
                                </button>
                            </div>
                        </div>

                        <!-- Chemicals Low Stock Table -->
                        <div v-if="storeStockTab === 'chemicals'" class="mt-3 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-xs">
                                <thead class="text-left font-semibold uppercase tracking-wider text-slate-400">
                                    <tr>
                                        <th class="pb-2">Material</th>
                                        <th class="pb-2">Category</th>
                                        <th class="pb-2 text-right">Current Stock</th>
                                        <th class="pb-2 text-right">Reorder Level</th>
                                        <th class="pb-2 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <tr v-for="mat in storeLowStockList" :key="mat.id" class="hover:bg-slate-50/80">
                                        <td class="py-2.5 font-medium text-slate-900">
                                            <span class="font-mono text-[11px] font-bold text-slate-700">[{{ mat.code }}]</span>
                                            {{ mat.name }}
                                        </td>
                                        <td class="py-2.5 text-slate-500">
                                            {{ mat.category?.name ?? '—' }}
                                        </td>
                                        <td class="py-2.5 text-right font-mono font-bold text-rose-600">
                                            {{ number(mat.current_stock) }} {{ mat.uom }}
                                        </td>
                                        <td class="py-2.5 text-right font-mono text-slate-500">
                                            {{ number(mat.reorder_level) }} {{ mat.uom }}
                                        </td>
                                        <td class="py-2.5 text-right">
                                            <Link
                                                :href="route('materials.index', { search: mat.code })"
                                                class="rounded-md bg-emerald-50 px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors"
                                            >
                                                Restock &rarr;
                                            </Link>
                                        </td>
                                    </tr>
                                    <tr v-if="!storeLowStockList?.length">
                                        <td colspan="5" class="py-6 text-center text-xs text-slate-400">
                                            All raw materials are currently at a healthy stock level.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Spare Parts Low Stock Table -->
                        <div v-else class="mt-3 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-xs">
                                <thead class="text-left font-semibold uppercase tracking-wider text-slate-400">
                                    <tr>
                                        <th class="pb-2">Spare Part Item</th>
                                        <th class="pb-2">Section</th>
                                        <th class="pb-2 text-right">Current Stock</th>
                                        <th class="pb-2 text-right">Reorder Level</th>
                                        <th class="pb-2 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <tr v-for="part in storeLowStockPartsList" :key="part.id" class="hover:bg-slate-50/80">
                                        <td class="py-2.5 font-medium text-slate-900">
                                            <span class="font-mono text-[11px] font-bold text-slate-700">[{{ part.code }}]</span>
                                            {{ part.name }}
                                        </td>
                                        <td class="py-2.5 text-slate-500">
                                            {{ part.section }}
                                        </td>
                                        <td class="py-2.5 text-right font-mono font-bold text-rose-600">
                                            {{ number(part.current_stock) }} {{ part.uom }}
                                        </td>
                                        <td class="py-2.5 text-right font-mono text-slate-500">
                                            {{ number(part.reorder_level) }} {{ part.uom }}
                                        </td>
                                        <td class="py-2.5 text-right">
                                            <Link
                                                :href="route('monthly-parts-statements.index', { search: part.code })"
                                                class="rounded-md bg-emerald-50 px-2 py-1 font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors"
                                            >
                                                Stock In &rarr;
                                            </Link>
                                        </td>
                                    </tr>
                                    <tr v-if="!storeLowStockPartsList?.length">
                                        <td colspan="5" class="py-6 text-center text-xs text-slate-400">
                                            All spare parts are currently above minimum safety threshold.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <Link
                            :href="storeStockTab === 'chemicals' ? route('materials.index', { stock_status: 'low' }) : route('monthly-parts-statements.index')"
                            class="font-semibold text-amber-700 hover:text-amber-800"
                        >
                            Open full inventory &rarr;
                        </Link>
                        <span class="text-slate-400 text-[11px]">Factory automated alert triggers</span>
                    </div>
                </section>

                <!-- COLUMN 2: FACTORY MACHINES & IT DEVICES UNDER ATTENTION (With Real Photos) -->
                <section class="erp-panel p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2">
                                <div class="rounded-lg bg-indigo-100 p-1.5 text-indigo-700">
                                    <Factory class="h-4 w-4" />
                                </div>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-900">Machines &amp; Plant Equipment in Service</h2>
                                    <p class="text-[11px] text-slate-500">Machines stopped, idle, or currently under technician overhaul.</p>
                                </div>
                            </div>
                            <Link :href="route('machines.index')" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                All Machines &rarr;
                            </Link>
                        </div>

                        <!-- Machines List with Images -->
                        <div class="mt-3 space-y-2.5">
                            <div
                                v-for="m in machinesUnderAttention"
                                :key="m.id"
                                class="flex items-center justify-between rounded-xl border border-slate-200 p-2.5 hover:border-slate-300 transition-all bg-slate-50/50"
                            >
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <!-- Machine Photo Thumbnail or Stage Icon -->
                                    <div
                                        class="relative h-11 w-11 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-white flex items-center justify-center cursor-pointer group"
                                        @click="m.image_path ? (previewImageModal = `/storage/${m.image_path}`) : null"
                                    >
                                        <img
                                            v-if="m.image_path"
                                            :src="`/storage/${m.image_path}`"
                                            :alt="m.name"
                                            class="h-full w-full object-cover transition-transform group-hover:scale-105"
                                        />
                                        <div v-else class="flex flex-col items-center justify-center text-slate-400">
                                            <Cog v-if="m.stage === 'DESIGN'" class="h-5 w-5 text-indigo-500" />
                                            <Boxes v-else-if="m.stage === 'PM'" class="h-5 w-5 text-emerald-500" />
                                            <ShieldAlert v-else class="h-5 w-5 text-purple-500" />
                                        </div>
                                        <div v-if="m.image_path" class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                            <Eye class="h-3 w-3" />
                                        </div>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="rounded bg-white px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-800 border border-slate-200">
                                                {{ m.code }}
                                            </span>
                                            <span
                                                class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                                :class="{
                                                    'bg-amber-100 text-amber-800': m.status === 'idle',
                                                    'bg-indigo-100 text-indigo-800': m.status === 'maintenance',
                                                    'bg-rose-100 text-rose-800': m.status === 'breakdown',
                                                    'bg-emerald-100 text-emerald-800': m.status === 'operational',
                                                }"
                                            >
                                                {{ m.status }}
                                            </span>
                                        </div>
                                        <p class="font-bold text-slate-800 text-xs truncate mt-0.5" :title="m.name">{{ m.name }}</p>
                                        <p class="text-[10px] text-slate-500 truncate">
                                            {{ m.line_location || 'Line 1' }} • {{ m.brand || 'Unit' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="text-right shrink-0 ml-2">
                                    <Link
                                        :href="route('machines.index', { search: m.code })"
                                        class="rounded-lg bg-white border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 transition-colors"
                                    >
                                        Manage &rarr;
                                    </Link>
                                </div>
                            </div>

                            <p v-if="!machinesUnderAttention?.length" class="py-6 text-center text-xs text-slate-400">
                                All factory machines are currently in active operational status!
                            </p>
                        </div>

                        <!-- Sub-strip: IT Devices Under Repair -->
                        <div v-if="assetsUnderRepairList && assetsUnderRepairList.length > 0" class="mt-4 pt-3 border-t border-slate-100">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <Laptop class="h-3.5 w-3.5 text-indigo-600" />
                                    <span>IT Hardware at Repair Center ({{ assetsUnderRepairList.length }})</span>
                                </span>
                                <Link :href="route('assets.index', { status: 'under_repair' })" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800">
                                    View &rarr;
                                </Link>
                            </div>

                            <div class="space-y-1.5">
                                <div
                                    v-for="ast in assetsUnderRepairList"
                                    :key="ast.id"
                                    class="flex items-center justify-between text-xs p-1.5 rounded-lg bg-rose-50/60 border border-rose-100"
                                >
                                    <div class="flex items-center gap-2 min-w-0">
                                        <div
                                            class="h-7 w-7 rounded overflow-hidden bg-white border border-slate-200 shrink-0 flex items-center justify-center cursor-pointer"
                                            @click="ast.image_path ? (previewImageModal = `/storage/${ast.image_path}`) : null"
                                        >
                                            <img v-if="ast.image_path" :src="`/storage/${ast.image_path}`" class="h-full w-full object-cover" />
                                            <Laptop v-else class="h-3.5 w-3.5 text-slate-400" />
                                        </div>
                                        <div class="truncate">
                                            <span class="font-bold text-slate-800 font-mono text-[10px]">[{{ ast.asset_tag }}]</span>
                                            <span class="font-medium text-slate-700 ml-1">{{ ast.name }}</span>
                                        </div>
                                    </div>
                                    <span class="text-[10px] text-rose-700 font-semibold uppercase shrink-0">In Repair</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <Link :href="route('assets.index')" class="font-semibold text-indigo-600 hover:text-indigo-800">
                            Go to IT &amp; Office Devices Store &rarr;
                        </Link>
                        <span class="text-slate-400 text-[11px]">Factory plant maintenance logs</span>
                    </div>
                </section>
            </div>

            <!-- UNIFIED RECENT STORE ACTIVITY & MOVEMENTS STREAM -->
            <section class="mt-6 erp-panel p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="rounded-lg bg-emerald-100 p-1.5 text-emerald-700">
                            <History class="h-4 w-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Recent Store Activities &amp; Ledger Audit</h2>
                            <p class="text-[11px] text-slate-500">Live feed across Chemicals, Machine Spare Parts, and IT Device Movements.</p>
                        </div>
                    </div>

                    <!-- Activity Tabs Switcher -->
                    <div class="flex items-center rounded-lg bg-slate-100 p-0.5 text-xs font-semibold">
                        <button
                            type="button"
                            class="rounded-md px-3 py-1 transition-all"
                            :class="storeActivityTab === 'chemicals' ? 'bg-white font-bold text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            @click="storeActivityTab = 'chemicals'"
                        >
                            Chemical Auto-Deductions
                        </button>
                        <button
                            type="button"
                            class="rounded-md px-3 py-1 transition-all"
                            :class="storeActivityTab === 'parts' ? 'bg-white font-bold text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            @click="storeActivityTab = 'parts'"
                        >
                            Machine Spare Parts Issues
                        </button>
                        <button
                            type="button"
                            class="rounded-md px-3 py-1 transition-all"
                            :class="storeActivityTab === 'assets' ? 'bg-white font-bold text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            @click="storeActivityTab = 'assets'"
                        >
                            IT Device Movements
                        </button>
                    </div>
                </div>

                <!-- Feed 1: Chemical Movements & Recipe Auto-Deductions -->
                <div v-if="storeActivityTab === 'chemicals'" class="mt-3 divide-y divide-slate-100">
                    <div
                        v-for="log in recentStockLedgers"
                        :key="log.id"
                        class="flex items-center justify-between py-2.5 text-xs hover:bg-slate-50/60 px-2 rounded-lg transition-colors"
                    >
                        <div class="flex items-center gap-2.5">
                            <span
                                v-if="log.reference_type === 'chemical_batch'"
                                class="flex h-7 w-7 items-center justify-center rounded-lg bg-purple-100 text-purple-700 shrink-0"
                                title="Auto-Deducted for Production Chemical Recipe"
                            >
                                <FlaskConical class="h-3.5 w-3.5" />
                            </span>
                            <span
                                v-else-if="Number(log.quantity_in) > 0"
                                class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 shrink-0"
                                title="Stock In Receipt"
                            >
                                <PackagePlus class="h-3.5 w-3.5" />
                            </span>
                            <span
                                v-else
                                class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700 shrink-0"
                                title="Manual Issue"
                            >
                                <PackageMinus class="h-3.5 w-3.5" />
                            </span>

                            <div>
                                <p class="font-semibold text-slate-800">
                                    [{{ log.material?.code }}] {{ log.material?.name }}
                                </p>
                                <p class="text-[11px] text-slate-400">
                                    {{ log.notes ?? 'Stock adjustment' }} • By {{ log.created_by?.name || 'Automated Floor Job' }}
                                </p>
                            </div>
                        </div>

                        <div class="text-right">
                            <p v-if="Number(log.quantity_in) > 0" class="font-mono font-bold text-emerald-600">
                                +{{ number(log.quantity_in) }} {{ log.material?.uom }}
                            </p>
                            <p v-else class="font-mono font-bold text-rose-600">
                                -{{ number(log.quantity_out) }} {{ log.material?.uom }}
                            </p>
                            <p class="text-[10px] text-slate-400">
                                Balance: {{ number(log.balance_after) }} {{ log.material?.uom }}
                            </p>
                        </div>
                    </div>

                    <p v-if="!recentStockLedgers?.length" class="py-6 text-center text-xs text-slate-400">
                        No chemical movements recorded yet.
                    </p>
                </div>

                <!-- Feed 2: Spare Parts Issued to Machines -->
                <div v-else-if="storeActivityTab === 'parts'" class="mt-3 divide-y divide-slate-100">
                    <div
                        v-for="pl in recentPartsLedgers"
                        :key="pl.id"
                        class="flex items-center justify-between py-2.5 text-xs hover:bg-slate-50/60 px-2 rounded-lg transition-colors"
                    >
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 shrink-0">
                                <Wrench class="h-3.5 w-3.5" />
                            </span>
                            <div>
                                <p class="font-semibold text-slate-800">
                                    [{{ pl.spare_part?.code }}] {{ pl.spare_part?.name }}
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    For Machine: <strong class="text-indigo-700">{{ pl.machine?.name || 'General Overhaul' }}</strong> • {{ pl.purpose || 'Maintenance' }}
                                </p>
                            </div>
                        </div>

                        <div class="text-right">
                            <p class="font-mono font-bold text-rose-600">
                                -{{ number(pl.quantity_out) }} {{ pl.spare_part?.uom }}
                            </p>
                            <p class="text-[10px] text-slate-400">
                                {{ new Date(pl.created_at).toLocaleDateString() }}
                            </p>
                        </div>
                    </div>

                    <p v-if="!recentPartsLedgers?.length" class="py-6 text-center text-xs text-slate-400">
                        No spare parts issuances recorded yet.
                    </p>
                </div>

                <!-- Feed 3: IT Device Movements (Assignments, Returns, Repairs) -->
                <div v-else class="mt-3 divide-y divide-slate-100">
                    <div
                        v-for="al in recentAssetLogs"
                        :key="al.id"
                        class="flex items-center justify-between py-2.5 text-xs hover:bg-slate-50/60 px-2 rounded-lg transition-colors"
                    >
                        <div class="flex items-center gap-2.5">
                            <span
                                class="flex h-7 w-7 items-center justify-center rounded-lg shrink-0"
                                :class="{
                                    'bg-emerald-100 text-emerald-700': al.action_type === 'purchase_in',
                                    'bg-indigo-100 text-indigo-700': al.action_type === 'issue',
                                    'bg-blue-100 text-blue-700': al.action_type === 'return',
                                    'bg-rose-100 text-rose-700': al.action_type === 'repair_send',
                                    'bg-purple-100 text-purple-700': al.action_type === 'repair_return',
                                }"
                            >
                                <Laptop v-if="al.action_type === 'issue'" class="h-3.5 w-3.5" />
                                <PackagePlus v-else-if="al.action_type === 'purchase_in'" class="h-3.5 w-3.5" />
                                <Warehouse v-else-if="al.action_type === 'return'" class="h-3.5 w-3.5" />
                                <Wrench v-else class="h-3.5 w-3.5" />
                            </span>

                            <div>
                                <p class="font-semibold text-slate-800">
                                    [{{ al.it_asset?.asset_tag }}] {{ al.it_asset?.name }}
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    <span class="font-bold uppercase text-[10px] text-slate-700">[{{ al.action_type.replace('_', ' ') }}]</span>
                                    {{ al.assigned_to ? `Assigned to ${al.assigned_to} (${al.department})` : (al.notes || 'Status updated') }}
                                </p>
                            </div>
                        </div>

                        <div class="text-right">
                            <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[10px] text-slate-700 border border-slate-200">
                                {{ al.action_date }}
                            </span>
                        </div>
                    </div>

                    <p v-if="!recentAssetLogs?.length" class="py-6 text-center text-xs text-slate-400">
                        No IT device movements recorded yet.
                    </p>
                </div>
            </section>
        </template>

        <!-- ========================================================================================= -->
        <!-- ADMIN DASHBOARD VIEW (Full Control) -->
        <!-- ========================================================================================= -->
        <template v-else>
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                <StatCard label="Active Users" :value="number(stats.total_users)" hint="Team accounts" :icon="Users" />
                <StatCard label="Active Buyers" :value="number(stats.customers)" :icon="Users" />
                <StatCard label="Open Orders" :value="number(stats.open_orders)" :icon="ShoppingCart" />
                <StatCard label="Floor Jobs Active" :value="number(stats.jobs_in_progress)" tone="warning" :icon="Factory" />
                <StatCard label="Finished Goods" :value="number(stats.finished_goods_pieces)" tone="success" :icon="PackageCheck" />
            </div>

            <!-- Admin Quick Navigation to Team Management -->
            <section class="mt-6 rounded-xl border border-brand-200 bg-brand-50/50 p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Administrator Control: User Management</h2>
                        <p class="text-xs text-slate-600">Create Marketing, Production (Material Prep), Designer (Machining) &amp; QC (Quality/Packing) accounts.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <Link :href="route('users.index')" class="btn-secondary px-3.5 py-2 text-xs font-semibold text-slate-700">
                            Manage All Users
                        </Link>
                        <Link :href="route('users.create')" class="btn-primary px-3.5 py-2 text-xs font-semibold text-white">
                            + Create New User
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Factory Floor Order Progress Tracker (Admin overview) -->
            <section class="mt-6 erp-panel">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Factory Floor Order Progress &amp; Process Tracker</h2>
                        <p class="text-[11px] text-slate-400">Live operational status across all orders.</p>
                    </div>
                    <Link :href="route('sales-orders.index')" class="text-xs font-semibold text-brand-600 hover:text-brand-700">All orders</Link>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Order &amp; Buyer</th>
                                <th class="px-4 py-3">Current Process / Stage</th>
                                <th class="px-4 py-3 text-right">Ordered (Pcs)</th>
                                <th class="px-4 py-3 text-right">Completed</th>
                                <th class="px-4 py-3 text-right font-bold text-rose-600">Remaining</th>
                                <th class="px-4 py-3" style="width: 140px">Progress</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="order in orderTracking" :key="order.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-900">{{ order.order_number }}</p>
                                    <p class="text-xs text-slate-500">{{ order.customer }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold bg-indigo-50 text-indigo-700">
                                        {{ order.current_process }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-medium text-slate-800">{{ number(order.ordered_pieces) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono font-semibold text-emerald-600">{{ number(order.completed_pieces) }}</td>
                                <td class="px-4 py-3.5 text-right font-mono font-bold text-rose-600">{{ number(order.remaining_pieces) }}</td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-brand-500" :style="{ width: `${order.progress_percent}%` }" />
                                        </div>
                                        <span class="font-mono text-xs text-slate-500">{{ order.progress_percent }}%</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <Link :href="route('sales-orders.show', order.id)" class="text-xs font-semibold text-brand-600 hover:text-brand-800">Open &rarr;</Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>

        <!-- Dashboard Full Image Preview Lightbox (Global) -->
        <div v-if="previewImageModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4" @click="previewImageModal = null">
            <div class="relative max-h-[90vh] max-w-3xl overflow-hidden rounded-2xl bg-black" @click.stop>
                <button
                    type="button"
                    class="absolute top-3 right-3 rounded-full bg-black/60 p-2 text-white hover:bg-black transition-colors"
                    @click="previewImageModal = null"
                >
                    <X class="h-5 w-5" />
                </button>
                <img :src="previewImageModal" class="max-h-[85vh] w-auto object-contain rounded-2xl" />
            </div>
        </div>

        <!-- Sample Process Stage Update Modal (Production Floor & Commercial) -->
        <div v-if="showSampleProcessModal && activeSample" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" @click="showSampleProcessModal = false">
            <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl" @click.stop>
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg"
                            :class="modalMode === 'production' ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700'"
                        >
                            <Factory v-if="modalMode === 'production'" class="h-4 w-4" />
                            <Briefcase v-else class="h-4 w-4" />
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900">
                                    {{ modalMode === 'production' ? 'Update Manufacturing Stage (1 to 6)' : 'Record Buyer Decision (Stage 7)' }}
                                </h3>
                                <span
                                    class="rounded px-1.5 py-0.5 text-[10px] font-bold"
                                    :class="modalMode === 'production' ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700'"
                                >
                                    {{ modalMode === 'production' ? 'Production Only' : 'Marketing Only' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 font-mono">
                                {{ activeSample.sample_number }} · {{ activeSample.customer?.company_name }}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition-colors"
                        @click="showSampleProcessModal = false"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitSampleProcess" class="mt-4 space-y-4">
                    <!-- Style & spec summary -->
                    <div class="flex items-center gap-3 rounded-lg bg-slate-50 p-3 border border-slate-100 text-xs">
                        <img
                            v-if="activeSample.image_url"
                            :src="activeSample.image_url"
                            :alt="activeSample.sample_number"
                            class="h-11 w-11 rounded-md border border-slate-200 object-cover shrink-0"
                        />
                        <div class="space-y-0.5">
                            <p class="font-bold text-slate-800">Style: {{ activeSample.style_code }} ({{ activeSample.ligne }}L · {{ activeSample.finish }})</p>
                            <p class="text-slate-500">Requested: {{ activeSample.requested_quantity_pieces }} pcs · Target: ${{ activeSample.target_price_per_gg }}/GG</p>
                        </div>
                    </div>

                    <!-- Stage Select -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            {{ modalMode === 'production' ? 'Select Factory Manufacturing Stage' : 'Select Buyer Commercial Decision' }}
                            <span class="text-rose-500">*</span>
                        </label>

                        <!-- Production Options -->
                        <select
                            v-if="modalMode === 'production'"
                            v-model="sampleProcessForm.status"
                            class="block w-full rounded-lg border-slate-300 text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500 font-medium py-2"
                        >
                            <option value="pending">1. Request Initiated (Awaiting Lab Formulation)</option>
                            <option value="lab_in_progress">2. Lab Formulation &amp; Recipe Trials</option>
                            <option value="in_casting">3. Sheet / Rod Liquid Resin Casting</option>
                            <option value="in_machining">4. Blank Turning, Drilling &amp; Faceting</option>
                            <option value="in_polishing">5. Barrel Lustering &amp; Polishing</option>
                            <option value="sample_ready">6. Sample Ready for Buyer Presentation</option>
                        </select>

                        <!-- Marketing Options -->
                        <select
                            v-else
                            v-model="sampleProcessForm.status"
                            class="block w-full rounded-lg border-slate-300 text-xs sm:text-sm focus:border-emerald-500 focus:ring-emerald-500 font-medium py-2"
                        >
                            <option value="approved">Approved by Buyer</option>
                            <option value="rejected">Rejected by Buyer</option>
                            <option value="converted">Converted to Bulk Sales Order</option>
                        </select>

                        <p class="mt-1 text-[11px] text-slate-500">
                            {{
                                modalMode === 'production'
                                    ? 'Stages 1 to 6 are controlled strictly by the Production team. Marketing will track this live.'
                                    : 'Buyer approval, rejection and order conversion are recorded strictly by Marketing.'
                            }}
                        </p>
                    </div>

                    <!-- Stage Progress Notes / Floor Remarks -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            {{ modalMode === 'production' ? 'Floor Progress Notes / Lab Observations' : 'Buyer Feedback / Commercial Remarks' }}
                        </label>
                        <textarea
                            v-model="sampleProcessForm.process_notes"
                            rows="3"
                            class="block w-full rounded-lg border-slate-300 text-xs sm:text-sm focus:border-brand-500 focus:ring-brand-500"
                            :placeholder="
                                modalMode === 'production'
                                    ? 'e.g. Chemical recipe trial #1 cured successfully. Blanks turned on Machine B-02. Sent to polishing drum.'
                                    : 'e.g. Buyer approved shade with 100% match. Target bulk PO: 5,000 GG expected next week.'
                            "
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                        <button
                            type="button"
                            class="btn-secondary px-3.5 py-2 text-xs font-semibold text-slate-700"
                            @click="showSampleProcessModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="sampleProcessForm.processing"
                            class="btn-primary px-4 py-2 text-xs font-semibold text-white shadow-xs inline-flex items-center gap-1.5"
                            :class="modalMode === 'marketing' ? 'bg-emerald-600 hover:bg-emerald-700' : ''"
                        >
                            <span v-if="sampleProcessForm.processing">Saving...</span>
                            <span v-else>{{ modalMode === 'production' ? 'Save Factory Stage' : 'Record Buyer Decision' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </ErpLayout>
</template>
