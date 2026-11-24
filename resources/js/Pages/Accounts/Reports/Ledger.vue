<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { BookOpen, Download } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{
    report: { account: any; opening: number; rows: any[]; totals: Record<string, number> } | null;
    accounts: Array<{ id: number; code: string; name: string }>;
    selectedAccount: number;
    range: { from: string; to: string };
    baseCurrency: string;
}>();

const accountId = ref<number | null>(props.selectedAccount || null);
const from = ref(props.range.from);
const to = ref(props.range.to);

const apply = () => router.get(route('accounts.reports.ledger'), { account_id: accountId.value, from: from.value, to: to.value }, { preserveState: true, preserveScroll: true });
const print = () => window.print();

const money = (value: number) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);
</script>

<template>
    <Head title="General Ledger" />
    <ErpLayout title="General Ledger">
        <PageHeader eyebrow="Accounts · Reports" title="General Ledger" :subtitle="report ? `${report.account.code} · ${report.account.name} — ${range.from} to ${range.to} (${baseCurrency})` : 'Select an account to view its ledger.'">
            <template #actions>
                <button v-if="report" class="btn-secondary px-3.5 py-2 text-sm" @click="print"><Download class="h-4 w-4" /> Print</button>
            </template>
        </PageHeader>

        <div class="erp-toolbar">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <select v-model.number="accountId" class="erp-input h-9 min-w-[240px] px-3 text-sm">
                    <option :value="null">Select account…</option>
                    <option v-for="account in accounts" :key="account.id" :value="account.id">{{ account.code }} · {{ account.name }}</option>
                </select>
                <input v-model="from" type="date" class="erp-input h-9 px-3 text-sm" />
                <input v-model="to" type="date" class="erp-input h-9 px-3 text-sm" />
                <button class="btn-primary px-3 py-2 text-sm" @click="apply">Apply</button>
            </div>
            <div v-if="report" class="grid grid-cols-3 gap-4 text-right text-xs">
                <div><p class="uppercase tracking-wide text-slate-400">Opening</p><p class="font-bold text-slate-700">{{ money(report.opening) }}</p></div>
                <div><p class="uppercase tracking-wide text-slate-400">Movement</p><p class="font-bold text-slate-700">{{ money(report.totals.debit) }} / {{ money(report.totals.credit) }}</p></div>
                <div><p class="uppercase tracking-wide text-slate-400">Closing</p><p class="font-bold text-brand-600">{{ money(report.totals.closing) }}</p></div>
            </div>
        </div>

        <div v-if="report" class="erp-panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Voucher</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3 text-right">Debit</th>
                            <th class="px-4 py-3 text-right">Credit</th>
                            <th class="px-4 py-3 text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="bg-slate-50/60 text-xs">
                            <td colspan="4" class="px-4 py-2 font-semibold uppercase tracking-wide text-slate-400">Opening balance</td>
                            <td class="px-4 py-2"></td>
                            <td class="px-4 py-2"></td>
                            <td class="px-4 py-2 text-right font-bold tabular-nums text-slate-700">{{ money(report.opening) }}</td>
                        </tr>
                        <tr v-for="row in report.rows" :key="row.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 text-slate-600">{{ row.date }}</td>
                            <td class="px-4 py-2.5"><Link :href="route('journal.show', row.entry_id)" class="font-semibold text-brand-600 hover:text-brand-700">{{ row.voucher_number }}</Link></td>
                            <td class="px-4 py-2.5"><StatusBadge :status="row.entry_type" /></td>
                            <td class="px-4 py-2.5 max-w-[320px] truncate text-slate-600">{{ row.description }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ row.debit ? money(row.debit) : '' }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ row.credit ? money(row.credit) : '' }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold tabular-nums" :class="row.balance >= 0 ? 'text-slate-800' : 'text-rose-600'">{{ money(row.balance) }}</td>
                        </tr>
                        <tr v-if="!report.rows.length"><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">No movement in this period.</td></tr>
                    </tbody>
                    <tfoot class="bg-slate-50 text-sm font-bold text-slate-800">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-right text-xs uppercase tracking-wide text-slate-500">Period totals</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ money(report.totals.debit) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ money(report.totals.credit) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-brand-600">{{ money(report.totals.closing) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div v-else class="erp-panel mt-4 flex flex-col items-center justify-center gap-2 px-6 py-16 text-center">
            <BookOpen class="h-10 w-10 text-slate-300" />
            <p class="text-sm font-medium text-slate-600">Choose an account above</p>
            <p class="max-w-sm text-xs text-slate-400">The ledger shows every posted debit and credit with a running balance in {{ baseCurrency }}.</p>
        </div>
    </ErpLayout>
</template>
