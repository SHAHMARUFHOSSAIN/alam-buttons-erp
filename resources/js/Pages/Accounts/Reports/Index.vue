<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, BarChart3, BookOpen, FileSpreadsheet, Landmark, ListTree, Scale, TrendingUp, Users } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{
    snapshot: {
        trial_balance: any;
        profit_loss: any;
        balance_sheet: any;
    };
    range: { from: string; to: string; as_of: string };
    accounts: any[];
    customers: any[];
    suppliers: any[];
}>();

const money = (value: number) =>
    new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);

const reports = [
    { title: 'Trial Balance', desc: 'Opening, movement and closing for every account.', route: 'accounts.reports.trial-balance', icon: Scale, tone: 'text-sky-600 bg-sky-50' },
    { title: 'General Ledger', desc: 'Line-by-line movement with running balance.', route: 'accounts.reports.ledger', icon: BookOpen, tone: 'text-violet-600 bg-violet-50' },
    { title: 'Profit & Loss', desc: 'Income vs expense and net profit for a period.', route: 'accounts.reports.profit-loss', icon: TrendingUp, tone: 'text-emerald-600 bg-emerald-50' },
    { title: 'Balance Sheet', desc: 'Assets, liabilities and equity as of a date.', route: 'accounts.reports.balance-sheet', icon: Landmark, tone: 'text-amber-600 bg-amber-50' },
    { title: 'Journal Register', desc: 'Chronological list of all posted vouchers.', route: 'accounts.reports.journal-register', icon: FileSpreadsheet, tone: 'text-rose-600 bg-rose-50' },
    { title: 'Party Ledger', desc: 'Customer and supplier account statements.', route: 'accounts.reports.party-ledger', icon: Users, tone: 'text-cyan-600 bg-cyan-50' },
];
</script>

<template>
    <Head title="Financial Reports" />
    <ErpLayout title="Financial Reports">
        <PageHeader
            eyebrow="Accounts · Reports"
            title="Financial Reports"
            :subtitle="`Statements are consolidated in the base currency. Period ${range.from} → ${range.to}.`"
        >
            <template #actions>
                <Link :href="route('accounts.chart')" class="btn-secondary px-3.5 py-2 text-sm"><ListTree class="h-4 w-4" /> Chart of Accounts</Link>
                <Link :href="route('journal.create')" class="btn-primary px-3.5 py-2 text-sm">New Voucher</Link>
            </template>
        </PageHeader>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="erp-card p-4">
                <p class="text-[10px] uppercase tracking-wide text-slate-400">Trial balance (debit = credit)</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ money(snapshot.trial_balance.debit) }}</p>
                <p class="text-[11px]" :class="Math.abs(snapshot.trial_balance.debit - snapshot.trial_balance.credit) < 0.01 ? 'text-emerald-600' : 'text-rose-600'">
                    {{ Math.abs(snapshot.trial_balance.debit - snapshot.trial_balance.credit) < 0.01 ? 'Balanced' : `Difference ${money(snapshot.trial_balance.debit - snapshot.trial_balance.credit)}` }}
                </p>
            </div>
            <div class="erp-card p-4">
                <p class="text-[10px] uppercase tracking-wide text-slate-400">Net profit (this period)</p>
                <p class="mt-1 text-xl font-bold" :class="snapshot.profit_loss.net_profit >= 0 ? 'text-emerald-600' : 'text-rose-600'">{{ money(snapshot.profit_loss.net_profit) }}</p>
                <p class="text-[11px] text-slate-400">Income {{ money(snapshot.profit_loss.income) }} · Expense {{ money(snapshot.profit_loss.expense) }}</p>
            </div>
            <div class="erp-card p-4">
                <p class="text-[10px] uppercase tracking-wide text-slate-400">Balance sheet</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ money(snapshot.balance_sheet.assets) }}</p>
                <p class="text-[11px]" :class="Math.abs(snapshot.balance_sheet.difference) < 0.01 ? 'text-emerald-600' : 'text-rose-600'">
                    {{ Math.abs(snapshot.balance_sheet.difference) < 0.01 ? 'Assets = Liabilities + Equity' : `Out by ${money(snapshot.balance_sheet.difference)}` }}
                </p>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <Link v-for="report in reports" :key="report.title" :href="route(report.route)" class="erp-card group flex items-start gap-3 p-5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" :class="report.tone"><component :is="report.icon" class="h-5 w-5" /></span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center justify-between">
                        <span class="text-sm font-semibold text-slate-800">{{ report.title }}</span>
                        <ArrowUpRight class="h-4 w-4 text-slate-300 transition group-hover:text-brand-500" />
                    </span>
                    <span class="mt-1 block text-xs leading-5 text-slate-500">{{ report.desc }}</span>
                </span>
            </Link>
        </div>

        <div class="mt-5 erp-panel p-5">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-800"><BarChart3 class="h-4 w-4 text-brand-500" /> Quick party statement</h2>
            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <p class="mb-1 text-[11px] font-semibold uppercase text-slate-400">Customers</p>
                    <div class="max-h-40 space-y-1 overflow-y-auto">
                        <Link v-for="customer in customers" :key="customer.id" :href="route('accounts.reports.party-ledger', { party_type: 'App\\Models\\Customer', party_id: customer.id })" class="block truncate rounded-lg px-2 py-1 text-xs text-slate-600 hover:bg-slate-50 hover:text-brand-600">{{ customer.name }}</Link>
                    </div>
                </div>
                <div>
                    <p class="mb-1 text-[11px] font-semibold uppercase text-slate-400">Suppliers</p>
                    <div class="max-h-40 space-y-1 overflow-y-auto">
                        <Link v-for="supplier in suppliers" :key="supplier.id" :href="route('accounts.reports.party-ledger', { party_type: 'App\\Models\\Supplier', party_id: supplier.id })" class="block truncate rounded-lg px-2 py-1 text-xs text-slate-600 hover:bg-slate-50 hover:text-brand-600">{{ supplier.name }}</Link>
                    </div>
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
