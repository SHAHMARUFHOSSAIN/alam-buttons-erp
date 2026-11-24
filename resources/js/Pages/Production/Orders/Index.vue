<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    ArrowUpRight,
    CalendarClock,
    CheckCircle2,
    CircleDot,
    Factory,
    Gauge,
    Layers,
    Search,
    Sparkles,
    Timer,
    TrendingUp,
    X,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

const props = defineProps<{
    orders: any;
    filters: { status: string; search: string; sort: string };
    statuses: string[];
    counts: Record<string, number>;
    summary: any;
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const sort = ref(props.filters.sort ?? 'latest');

const submit = () =>
    router.get(
        route('production-orders.index'),
        { status: status.value, search: search.value, sort: sort.value },
        { preserveState: true, replace: true },
    );

const selectStatus = (value: string) => {
    status.value = value;
    submit();
};

const reset = () => {
    search.value = '';
    status.value = '';
    sort.value = 'latest';
    submit();
};

const number = (value: number | string | null | undefined) => new Intl.NumberFormat('en-US').format(Number(value ?? 0));
const pct = (part: number | string, total: number | string) => {
    const t = Number(total ?? 0);
    return t > 0 ? Math.min(100, Math.round((Number(part ?? 0) / t) * 100)) : 0;
};
const label = (value: string | null | undefined) =>
    (value ?? '')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());

const summary = computed(() => props.summary ?? {});
const allCount = computed(() => Object.values(props.counts ?? {}).reduce((sum, value) => sum + Number(value ?? 0), 0));
const hasFilters = computed(() => !!search.value || !!status.value || sort.value !== 'latest');

const tabs = computed(() => [
    { value: '', label: 'All orders', count: allCount.value },
    ...props.statuses.map((item) => ({ value: item, label: label(item), count: Number(props.counts?.[item] ?? 0) })),
]);

const stageMeta = [
    { key: 'pm', label: 'PM', title: 'Material preparation', color: 'bg-cyan-500' },
    { key: 'design', label: 'DSG', title: 'Design & machining', color: 'bg-violet-500' },
    { key: 'qc', label: 'QC', title: 'Quality & packing', color: 'bg-fuchsia-500' },
];

const stageState = (order: any, key: string) => {
    const total = Number(order[`${key}_jobs_count`] ?? 0);
    const done = Number(order[`${key}_completed_count`] ?? 0);

    if (total === 0) return 'idle';
    if (done >= total || order.status === 'completed') return 'done';
    if (Number(order.running_jobs_count ?? 0) > 0) return 'active';

    const orderStage = { pm: 'in_casting', design: 'in_machining', qc: 'in_qc' }[key];
    return order.status === orderStage ? 'active' : 'pending';
};

const stageTone = (state: string) => {
    if (state === 'done') return 'bg-emerald-500';
    if (state === 'active') return 'bg-brand-500';
    if (state === 'pending') return 'bg-slate-300';
    return 'bg-slate-200';
};

const daysLeft = (date: string | null | undefined) => {
    if (!date) return null;
    const target = new Date(`${date}T00:00:00`);
    if (Number.isNaN(target.getTime())) return null;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return Math.round((target.getTime() - today.getTime()) / 86_400_000);
};

const scheduleTone = (order: any) => {
    if (order.status === 'completed') return 'success';
    const days = daysLeft(order.target_completion_date);
    if (days === null) return 'muted';
    if (days < 0) return 'danger';
    if (days <= 3) return 'warning';
    return 'ok';
};

const scheduleText = (order: any) => {
    if (order.status === 'completed') return 'Delivered';
    const days = daysLeft(order.target_completion_date);
    if (days === null) return 'No target';
    if (days < 0) return `${Math.abs(days)}d overdue`;
    if (days === 0) return 'Due today';
    return `${days}d left`;
};

const scheduleClass = (order: any) => {
    const tone = scheduleTone(order);
    if (tone === 'danger') return 'bg-rose-50 text-rose-600 ring-rose-200';
    if (tone === 'warning') return 'bg-amber-50 text-amber-700 ring-amber-200';
    if (tone === 'success') return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
    if (tone === 'muted') return 'bg-slate-50 text-slate-500 ring-slate-200';
    return 'bg-sky-50 text-sky-700 ring-sky-200';
};

const orderProgress = (order: any) => {
    if (order.status === 'completed') return 100;
    const good = Number(order.good_output_total ?? 0);
    if (good > 0) return pct(good, order.planned_production_pieces);
    const totalJobs = Number(order.jobs_count ?? 0);
    const completed = Number(order.completed_jobs_count ?? 0);
    return totalJobs > 0 ? Math.round((completed / totalJobs) * 100) : 0;
};
const overallProgress = computed(() => pct(summary.value.total_good_output, summary.value.total_planned_pieces));
const defectRate = computed(() => {
    const good = Number(summary.value.total_good_output ?? 0);
    const defect = Number(summary.value.total_defect_output ?? 0);
    const total = good + defect;
    return total > 0 ? ((defect / total) * 100).toFixed(1) : '0.0';
});
</script>

<template>
    <Head title="Production Orders" />
    <ErpLayout title="Production Orders">
        <PageHeader
            eyebrow="Production Control Tower"
            title="Production Orders"
            subtitle="Track every order from material preparation through machining, quality and packing — in one live view."
        >
            <template #actions>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[11px] font-semibold text-emerald-700">
                    <span class="relative flex h-1.5 w-1.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-500 opacity-70" />
                        <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500" />
                    </span>
                    Live tracking
                </span>
                <Link :href="route('sales-orders.index')" class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700">
                    Sales Orders <ArrowUpRight class="h-4 w-4" />
                </Link>
            </template>
        </PageHeader>

        <section class="relative overflow-hidden rounded-2xl bg-ink-gradient-radial p-5 text-white shadow-lift ring-1 ring-inset ring-white/10 sm:p-6">
            <div class="pointer-events-none absolute inset-0 bg-grid-light bg-[size:32px_32px] opacity-[0.05]" />
            <div class="pointer-events-none absolute inset-0 erp-noise opacity-60" />
            <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 animate-float rounded-full bg-brand-500/25 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-20 left-1/3 h-52 w-52 rounded-full bg-violet-500/20 blur-3xl" />

            <div class="relative flex flex-col gap-6 xl:flex-row xl:items-center xl:justify-between">
                <div class="max-w-xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.06] px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-brand-200">
                            <Sparkles class="h-3 w-3" /> Shop floor intelligence
                        </span>
                        <span class="text-[11px] font-medium text-slate-400">{{ number(summary.total_orders) }} orders tracked</span>
                    </div>
                    <h2 class="mt-3 text-xl font-bold tracking-tight sm:text-2xl">Every batch, every stage, fully traceable.</h2>
                    <p class="mt-1.5 text-sm leading-6 text-slate-300">
                        <span class="font-semibold text-white">{{ number(summary.active_orders) }}</span> orders are live on the floor with
                        <span class="font-semibold text-white">{{ overallProgress }}%</span> of planned output already produced.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 xl:w-[520px]">
                    <div class="rounded-xl border border-white/10 bg-white/[0.04] p-3 backdrop-blur">
                        <div class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">
                            <Layers class="h-3 w-3 text-brand-300" /> Planned
                        </div>
                        <p class="mt-1.5 text-lg font-bold tabular-nums">{{ number(summary.total_planned_pieces) }}</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.04] p-3 backdrop-blur">
                        <div class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">
                            <TrendingUp class="h-3 w-3 text-emerald-300" /> Good output
                        </div>
                        <p class="mt-1.5 text-lg font-bold tabular-nums text-emerald-300">{{ number(summary.total_good_output) }}</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.04] p-3 backdrop-blur">
                        <div class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">
                            <Gauge class="h-3 w-3 text-rose-300" /> Defect rate
                        </div>
                        <p class="mt-1.5 text-lg font-bold tabular-nums">{{ defectRate }}%</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.04] p-3 backdrop-blur">
                        <div class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">
                            <AlertTriangle class="h-3 w-3 text-amber-300" /> At risk
                        </div>
                        <p class="mt-1.5 text-lg font-bold tabular-nums" :class="summary.at_risk_orders > 0 ? 'text-amber-300' : 'text-white'">
                            {{ number(summary.at_risk_orders) }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="relative mt-5 flex flex-wrap gap-1.5">
                <button
                    v-for="tab in tabs"
                    :key="tab.value"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold transition duration-200 ease-premium"
                    :class="
                        status === tab.value
                            ? 'border-white/20 bg-white text-ink-900 shadow-sm'
                            : 'border-white/10 bg-white/[0.04] text-slate-300 hover:border-white/20 hover:bg-white/[0.08] hover:text-white'
                    "
                    @click="selectStatus(tab.value)"
                >
                    {{ tab.label }}
                    <span
                        class="rounded-full px-1.5 py-0.5 text-[10px] tabular-nums"
                        :class="status === tab.value ? 'bg-ink-900/10 text-ink-900' : 'bg-white/10 text-slate-300'"
                    >
                        {{ tab.count }}
                    </span>
                </button>
            </div>
        </section>

        <div class="erp-toolbar mt-4">
            <div class="relative w-full max-w-sm">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input
                    v-model="search"
                    type="text"
                    placeholder="Search order, buyer, style or colour…"
                    class="w-full erp-input pl-9 text-sm"
                    @keyup.enter="submit"
                />
            </div>
            <select v-model="sort" class="erp-input text-sm" @change="submit">
                <option value="latest">Newest first</option>
                <option value="due_soon">Due soonest</option>
                <option value="target_desc">Largest target</option>
                <option value="oldest">Oldest first</option>
            </select>
            <button class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700" @click="submit">Apply</button>
            <button v-if="hasFilters" class="btn-ghost px-2.5 py-2 text-xs" @click="reset">
                <X class="h-3.5 w-3.5" /> Clear
            </button>
            <div class="ml-auto hidden items-center gap-2 text-[11px] font-medium text-slate-400 sm:flex">
                <CalendarClock class="h-3.5 w-3.5" />
                {{ number(summary.due_this_week) }} due this week
            </div>
        </div>

        <div class="erp-panel">
            <div v-if="orders.data.length" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Production Order</th>
                            <th class="hidden px-4 py-3 md:table-cell">Style</th>
                            <th class="px-4 py-3">Output Progress</th>
                            <th class="hidden px-4 py-3 lg:table-cell">Stage Tracking</th>
                            <th class="px-4 py-3">Schedule</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="order in orders.data" :key="order.id" class="group">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-50 to-violet-50 text-brand-600 ring-1 ring-inset ring-brand-100/80">
                                        <Factory class="h-4 w-4" />
                                        <span
                                            class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full ring-2 ring-white"
                                            :class="order.status === 'completed' ? 'bg-emerald-500' : order.status === 'cancelled' ? 'bg-slate-300' : 'bg-brand-500'"
                                        />
                                    </span>
                                    <div class="min-w-0">
                                        <Link
                                            :href="route('production-orders.show', order.id)"
                                            class="truncate font-semibold text-slate-800 transition hover:text-brand-600"
                                        >
                                            {{ order.production_order_number }}
                                        </Link>
                                        <p class="truncate text-xs text-slate-500">
                                            {{ order.sales_order?.order_number ?? '—' }} ·
                                            {{ order.sales_order?.customer?.company_name ?? '—' }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden px-4 py-4 md:table-cell">
                                <p class="font-medium text-slate-700">{{ order.sales_order_item?.button_style_code ?? '—' }}</p>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <span class="erp-chip">{{ order.sales_order_item?.color_code ?? '—' }}</span>
                                    <span class="erp-chip">{{ order.sales_order_item?.ligne }}L</span>
                                    <span class="erp-chip">{{ number(order.sales_order_item?.quantity_gg) }} GG</span>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="w-44 max-w-full">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="font-medium text-slate-500">{{ Number(order.good_output_total) > 0 ? 'Good vs plan' : 'Floor progress' }}</span>
                                        <span class="font-bold tabular-nums text-slate-700">{{ orderProgress(order) }}%</span>
                                    </div>
                                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-brand-500 via-violet-500 to-fuchsia-500 transition-all duration-700"
                                            :style="{ width: orderProgress(order) + '%' }"
                                        />
                                    </div>
                                    <div class="mt-1.5 flex items-center justify-between text-[10px]">
                                        <span v-if="Number(order.good_output_total) > 0" class="font-semibold text-emerald-600">{{ number(order.good_output_total) }} good</span>
                                        <span v-else class="font-semibold text-slate-500">{{ order.completed_jobs_count }}/{{ order.jobs_count }} processes done</span>
                                        <span v-if="Number(order.defect_total) > 0" class="font-semibold text-rose-500">{{ number(order.defect_total) }} defect</span>
                                        <span v-else-if="!Number(order.good_output_total)" class="text-slate-400">QC/Packing pending</span>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden px-4 py-4 lg:table-cell">
                                <div class="flex items-center gap-3">
                                    <div class="flex flex-1 items-center gap-1">
                                        <div
                                            v-for="stage in stageMeta"
                                            :key="stage.key"
                                            class="group/stage relative flex-1"
                                            :title="`${stage.title}: ${order[stage.key + '_completed_count']}/${order[stage.key + '_jobs_count']} jobs`"
                                        >
                                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                                <div class="h-full rounded-full transition-all duration-500" :class="stageTone(stageState(order, stage.key))" :style="{ width: stageState(order, stage.key) === 'idle' ? '0%' : '100%' }" />
                                            </div>
                                            <p
                                                class="mt-1 text-[10px] font-semibold uppercase tracking-wide"
                                                :class="
                                                    stageState(order, stage.key) === 'done'
                                                        ? 'text-emerald-600'
                                                        : stageState(order, stage.key) === 'active'
                                                          ? 'text-brand-600'
                                                          : 'text-slate-400'
                                                "
                                            >
                                                {{ stage.label }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-xs font-bold tabular-nums text-slate-700">{{ order.completed_jobs_count }}/{{ order.jobs_count }}</p>
                                        <p class="text-[10px] text-slate-400">jobs</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <p class="text-xs font-medium text-slate-600">{{ order.target_completion_date ?? '—' }}</p>
                                <span class="mt-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset" :class="scheduleClass(order)">
                                    <Timer class="h-2.5 w-2.5" /> {{ scheduleText(order) }}
                                </span>
                                <p class="mt-1 truncate text-[10px] text-slate-400">{{ order.sales_order?.delivery_due_date ?? 'No delivery date' }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <StatusBadge :status="order.status" />
                                <p v-if="Number(order.running_jobs_count) > 0" class="mt-1 flex items-center gap-1 text-[10px] font-medium text-brand-600">
                                    <CircleDot class="h-2.5 w-2.5 animate-pulse" /> {{ order.running_jobs_count }} running
                                </p>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <Link
                                    :href="route('production-orders.show', order.id)"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-400 transition duration-200 group-hover:border-brand-200 group-hover:bg-brand-50 group-hover:text-brand-600"
                                >
                                    <ArrowRight class="h-4 w-4" />
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="flex flex-col items-center justify-center px-6 py-16 text-center">
                <div class="relative mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-50 to-violet-50 text-brand-500 shadow-card ring-1 ring-inset ring-brand-100">
                    <CheckCircle2 class="h-6 w-6" />
                </div>
                <p class="text-sm font-semibold text-slate-700">No production orders match your filters</p>
                <p class="mt-1 max-w-sm text-sm leading-6 text-slate-500">Try clearing the search or status filter to see the full shop floor.</p>
                <button v-if="hasFilters" class="btn-secondary mt-4 px-3.5 py-2 text-sm font-medium text-slate-700" @click="reset">Clear filters</button>
            </div>

            <Pagination :links="orders.links" :from="orders.from" :to="orders.to" :total="orders.total" />
        </div>
    </ErpLayout>
</template>
