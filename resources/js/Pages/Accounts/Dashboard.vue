<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    Banknote,
    BookOpen,
    Building2,
    Coins,
    CreditCard,
    FileText,
    Landmark,
    Plus,
    Receipt,
    Scale,
    ShoppingCart,
    TrendingDown,
    TrendingUp,
    Wallet,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{
    baseCurrency: string;
    currencyRates: Array<{ code: string; name: string; rate: number; is_base: boolean }>;
    stats: Record<string, number>;
    trend: Array<{ label: string; income: number; expense: number; profit: number }>;
    aging: Array<{ bucket: string; amount: number; count: number }>;
    recentEntries: any[];
    topDebtors: any[];
    cashBankAccounts: any[];
    overdue: { count: number; amount: number };
}>();

const money = (value: number, currency = props.baseCurrency) =>
    `${currency} ${new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0)}`;

const compact = (value: number) =>
    new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 }).format(value || 0);

const day = (value: string | null | undefined) => (value ? String(value).slice(0, 10) : '—');
const maxTrend = computed(() => Math.max(1, ...props.trend.flatMap((t) => [t.income, t.expense])));
const barHeight = (value: number) => `${Math.max(4, Math.round((value / maxTrend.value) * 100))}%`;

const totalAging = computed(() => props.aging.reduce((sum, a) => sum + a.amount, 0));
const agingShare = (amount: number) => (totalAging.value > 0 ? Math.round((amount / totalAging.value) * 100) : 0);

const trendTotal = computed(() => {
    const income = props.trend.reduce((s, t) => s + t.income, 0);
    const expense = props.trend.reduce((s, t) => s + t.expense, 0);
    return { income, expense, profit: income - expense };
});
</script>

<template>
    <Head title="Accounts Portal" />
    <ErpLayout title="Accounts Portal">
        <PageHeader
            eyebrow="Accounts & Finance"
            title="Financial Control Center"
            subtitle="Live double-entry position across cash, receivables, payables and profit — all in the base currency."
        >
            <template #actions>
                <Link :href="route('journal.create')" class="btn-primary px-3.5 py-2 text-sm">
                    <Scale class="h-4 w-4" /> Debit / Credit Voucher
                </Link>
                <Link :href="route('accounts.reports.index')" class="btn-secondary px-3.5 py-2 text-sm">
                    <BookOpen class="h-4 w-4" /> Reports Hub
                </Link>
            </template>
        </PageHeader>

        <!-- Quick Accounts Action Bar -->
        <div class="mb-5 flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200/80 bg-white p-3 shadow-xs">
            <span class="text-xs font-semibold text-slate-500 mr-1 flex items-center gap-1">
                ⚡ Quick Actions:
            </span>
            <Link
                :href="route('journal.create')"
                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition"
            >
                <Scale class="h-3.5 w-3.5" />
                Smart Voucher Entry
            </Link>
            <Link
                :href="route('supplier-bills.create')"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition"
            >
                <ShoppingCart class="h-3.5 w-3.5 text-slate-600" />
                New Supplier Bill
            </Link>
            <Link
                :href="route('supplier-payments.create')"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition"
            >
                <CreditCard class="h-3.5 w-3.5 text-slate-600" />
                Supplier Payment
            </Link>
            <Link
                :href="route('payments.create')"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition"
            >
                <Banknote class="h-3.5 w-3.5 text-slate-600" />
                Customer Receipt
            </Link>
            <Link
                :href="route('journal.index')"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition"
            >
                <BookOpen class="h-3.5 w-3.5 text-slate-600" />
                Journal Register
            </Link>
            <Link
                :href="route('accounts.reports.index')"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition"
            >
                <BookOpen class="h-3.5 w-3.5 text-slate-600" />
                Reports Hub
            </Link>
        </div>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard label="Cash & Bank" :value="money(stats.cash_bank)" :hint="`Cash ${compact(stats.cash)} · Bank ${compact(stats.bank)}`" tone="success" :icon="Wallet" />
            <StatCard label="Accounts Receivable" :value="money(stats.receivable)" :hint="`Customer advance ${compact(stats.customer_advance)}`" tone="warning" :icon="Receipt" />
            <StatCard label="Accounts Payable" :value="money(stats.payable)" hint="Supplier dues on credit" tone="danger" :icon="Building2" />
            <StatCard label="Inventory Value" :value="money(stats.inventory)" hint="Raw + WIP + finished goods" tone="default" :icon="Coins" />
        </div>

        <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatCard label="Revenue (MTD)" :value="money(stats.revenue_month)" :trend="`YTD ${compact(stats.revenue_year)}`" tone="success" :icon="TrendingUp" />
            <StatCard label="Expense (MTD)" :value="money(stats.expense_month)" :trend="`YTD ${compact(stats.expense_year)}`" tone="danger" :icon="TrendingDown" />
            <StatCard label="Net Profit (MTD)" :value="money(stats.profit_month)" :hint="`YTD ${money(stats.profit_year)}`" :tone="stats.profit_month >= 0 ? 'success' : 'danger'" :icon="Banknote" />
            <StatCard label="Balance Sheet" :value="money(stats.total_assets)" hint="Total assets as of today" tone="default" :icon="Landmark" />
        </div>

        <div class="mt-5 grid grid-cols-1 gap-4 xl:grid-cols-[1.45fr_1fr]">
            <section class="erp-panel p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Revenue vs Expense</h2>
                        <p class="text-xs text-slate-400">Last 6 months · {{ baseCurrency }}</p>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] text-slate-500">
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500" /> Income</span>
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-rose-500" /> Expense</span>
                    </div>
                </div>

                <div class="mt-5 flex h-52 items-end gap-3">
                    <div v-for="month in trend" :key="month.label" class="flex flex-1 flex-col items-center gap-2">
                        <div class="flex h-40 w-full items-end justify-center gap-1">
                            <div class="w-1/3 rounded-t-md bg-gradient-to-t from-emerald-500 to-emerald-300 transition-all duration-500" :style="{ height: barHeight(month.income) }" :title="money(month.income)"></div>
                            <div class="w-1/3 rounded-t-md bg-gradient-to-t from-rose-500 to-rose-300 transition-all duration-500" :style="{ height: barHeight(month.expense) }" :title="money(month.expense)"></div>
                        </div>
                        <p class="text-[11px] font-medium text-slate-500">{{ month.label }}</p>
                        <p class="text-[10px] font-semibold" :class="month.profit >= 0 ? 'text-emerald-600' : 'text-rose-600'">{{ compact(month.profit) }}</p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-3 gap-3 border-t border-slate-100 pt-4 text-center">
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-400">6M Income</p><p class="text-sm font-bold text-emerald-600">{{ money(trendTotal.income) }}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-400">6M Expense</p><p class="text-sm font-bold text-rose-600">{{ money(trendTotal.expense) }}</p></div>
                    <div><p class="text-[10px] uppercase tracking-wide text-slate-400">6M Profit</p><p class="text-sm font-bold" :class="trendTotal.profit >= 0 ? 'text-slate-800' : 'text-rose-600'">{{ money(trendTotal.profit) }}</p></div>
                </div>
            </section>

            <section class="erp-panel p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Receivable aging</h2>
                        <p class="text-xs text-slate-400">{{ overdue.count }} overdue invoice(s) · {{ money(overdue.amount) }}</p>
                    </div>
                    <Link :href="route('invoices.index')" class="erp-action-link">Invoices <ArrowUpRight class="h-3 w-3" /></Link>
                </div>

                <div class="mt-4 space-y-3">
                    <div v-for="bucket in aging" :key="bucket.bucket">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-600">{{ bucket.bucket }} <span class="text-slate-400">({{ bucket.count }})</span></span>
                            <span class="font-semibold text-slate-700">{{ money(bucket.amount) }}</span>
                        </div>
                        <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-rose-500" :style="{ width: `${agingShare(bucket.amount)}%` }"></div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                    <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400"><Scale class="h-3 w-3" /> Trial balance</p>
                    <p class="mt-1 text-xs" :class="Math.abs(stats.trial_difference) < 0.01 ? 'text-emerald-600' : 'text-rose-600'">
                        {{ Math.abs(stats.trial_difference) < 0.01 ? 'Books are balanced' : `Out of balance by ${money(stats.trial_difference)}` }}
                    </p>
                </div>
            </section>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
            <section class="erp-panel xl:col-span-2">
                <div class="erp-panel-header">
                    <h2 class="text-sm font-semibold text-slate-800">Recent vouchers</h2>
                    <Link :href="route('journal.index')" class="erp-action-link">Open register <ArrowUpRight class="h-3 w-3" /></Link>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Voucher</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3">Narration</th>
                                <th class="px-4 py-3 text-right">Amount</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="entry in recentEntries" :key="entry.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3"><Link :href="route('journal.show', entry.id)" class="font-semibold text-brand-600 hover:text-brand-700">{{ entry.voucher_number }}</Link></td>
                                <td class="px-4 py-3 text-slate-500">{{ day(entry.entry_date) }}</td>
                                <td class="px-4 py-3 max-w-[260px] truncate text-slate-600">{{ entry.description }}</td>
                                <td class="px-4 py-3 text-right font-medium text-slate-700">{{ money(entry.base_total_debit) }}</td>
                                <td class="px-4 py-3"><StatusBadge :status="entry.status" /></td>
                            </tr>
                            <tr v-if="!recentEntries.length"><td colspan="5" class="px-4 py-10 text-center text-sm text-slate-400">No vouchers yet. Create your first voucher.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="space-y-4">
                <section class="erp-panel p-5">
                    <h2 class="text-sm font-semibold text-slate-800">Cash & bank accounts</h2>
                    <div class="mt-3 space-y-2">
                        <div v-for="account in cashBankAccounts" :key="account.id" class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50/50 px-3 py-2">
                            <div>
                                <p class="text-xs font-semibold text-slate-700">{{ account.name }}</p>
                                <p class="text-[10px] text-slate-400">{{ account.bank_name ?? account.account?.name }} · {{ account.currency_code }}</p>
                            </div>
                            <span class="text-sm font-bold text-slate-800">{{ compact(account.balance) }}</span>
                        </div>
                        <p v-if="!cashBankAccounts.length" class="text-xs text-slate-400">No bank/cash accounts configured.</p>
                    </div>
                </section>

                <section class="erp-panel p-5">
                    <h2 class="text-sm font-semibold text-slate-800">Top debtors</h2>
                    <div class="mt-3 space-y-2">
                        <Link v-for="customer in topDebtors" :key="customer.id" :href="route('accounts.reports.party-ledger', { party_type: 'App\\Models\\Customer', party_id: customer.id })" class="flex items-center justify-between rounded-lg px-2 py-1.5 text-xs transition hover:bg-slate-50">
                            <span class="truncate text-slate-600">{{ customer.company_name }}</span>
                            <span class="font-semibold text-rose-600">{{ compact(customer.outstanding_total) }}</span>
                        </Link>
                        <p v-if="!topDebtors.length" class="text-xs text-slate-400">No outstanding receivables.</p>
                    </div>
                </section>

                <section class="erp-panel p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-800">Exchange rates</h2>
                        <Link :href="route('accounts.currencies')" class="erp-action-link">Manage</Link>
                    </div>
                    <div class="mt-3 space-y-2 text-xs">
                        <div v-for="currency in currencyRates" :key="currency.code" class="flex items-center justify-between">
                            <span class="text-slate-600">{{ currency.code }} <span v-if="currency.is_base" class="erp-chip ml-1">Base</span></span>
                            <span class="font-semibold text-slate-800">1 = {{ Number(currency.rate).toFixed(4) }} {{ baseCurrency }}</span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </ErpLayout>
</template>
