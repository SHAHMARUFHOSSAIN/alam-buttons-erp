<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download, Users } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{
    report: { rows: any[]; totals: Record<string, number> } | null;
    customers: Array<{ id: number; name: string }>;
    suppliers: Array<{ id: number; name: string }>;
    selected: { party_type: string; party_id: number };
    range: { from: string; to: string };
    baseCurrency: string;
}>();

const CUSTOMER = 'App\\Models\\Customer';
const SUPPLIER = 'App\\Models\\Supplier';

const partyType = ref(props.selected.party_type || CUSTOMER);
const partyId = ref<number | null>(props.selected.party_id || null);
const from = ref(props.range.from);
const to = ref(props.range.to);

const parties = computed(() => (partyType.value === SUPPLIER ? props.suppliers : props.customers));

const partyName = computed(() => {
    const list = partyType.value === SUPPLIER ? props.suppliers : props.customers;
    return list.find((p) => p.id === partyId.value)?.name ?? '—';
});

const onTypeChange = () => { partyId.value = null; };

const apply = () => {
    if (!partyId.value) return;
    router.get(route('accounts.reports.party-ledger'), {
        party_type: partyType.value,
        party_id: partyId.value,
        from: from.value,
        to: to.value,
    }, { preserveState: true, preserveScroll: true });
};

const print = () => window.print();
const money = (value: number) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);
</script>

<template>
    <Head title="Party Ledger" />
    <ErpLayout title="Party Ledger">
        <PageHeader eyebrow="Accounts · Reports" title="Party Ledger" :subtitle="report ? `${partyName} — ${range.from} to ${range.to} · ${baseCurrency}` : 'Select a customer or supplier to see their statement.'">
            <template #actions>
                <button v-if="report" class="btn-secondary px-3.5 py-2 text-sm" @click="print"><Download class="h-4 w-4" /> Print</button>
            </template>
        </PageHeader>

        <div class="erp-toolbar">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <select v-model="partyType" class="erp-input h-9 px-3 text-sm" @change="onTypeChange">
                    <option :value="CUSTOMER">Customer</option>
                    <option :value="SUPPLIER">Supplier</option>
                </select>
                <select v-model.number="partyId" class="erp-input h-9 min-w-[220px] px-3 text-sm">
                    <option :value="null">Select party…</option>
                    <option v-for="party in parties" :key="party.id" :value="party.id">{{ party.name }}</option>
                </select>
                <input v-model="from" type="date" class="erp-input h-9 px-3 text-sm" />
                <input v-model="to" type="date" class="erp-input h-9 px-3 text-sm" />
                <button class="btn-primary px-3 py-2 text-sm" @click="apply">Apply</button>
            </div>
            <div v-if="report" class="flex gap-4 text-xs">
                <div class="text-right"><p class="uppercase tracking-wide text-slate-400">Debit</p><p class="font-bold text-slate-700">{{ money(report.totals.debit) }}</p></div>
                <div class="text-right"><p class="uppercase tracking-wide text-slate-400">Credit</p><p class="font-bold text-slate-700">{{ money(report.totals.credit) }}</p></div>
                <div class="text-right"><p class="uppercase tracking-wide text-slate-400">Balance</p><p class="font-bold text-brand-600">{{ money(report.totals.closing) }}</p></div>
            </div>
        </div>

        <div v-if="report" class="erp-panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Voucher</th>
                            <th class="px-4 py-3">Account</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3 text-right">Debit</th>
                            <th class="px-4 py-3 text-right">Credit</th>
                            <th class="px-4 py-3 text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in report.rows" :key="row.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 text-slate-600">{{ row.date }}</td>
                            <td class="px-4 py-2.5 font-semibold text-brand-600">{{ row.voucher_number }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500">{{ row.account }}</td>
                            <td class="px-4 py-2.5 max-w-[320px] truncate text-slate-600">{{ row.description }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ row.debit ? money(row.debit) : '' }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ row.credit ? money(row.credit) : '' }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold tabular-nums" :class="row.balance >= 0 ? 'text-slate-800' : 'text-rose-600'">{{ money(row.balance) }}</td>
                        </tr>
                        <tr v-if="!report.rows.length"><td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">No transactions with this party in the period.</td></tr>
                    </tbody>
                    <tfoot v-if="report.rows.length" class="bg-slate-50 text-sm font-bold text-slate-800">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-right text-xs uppercase tracking-wide text-slate-500">Totals</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ money(report.totals.debit) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ money(report.totals.credit) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-brand-600">{{ money(report.totals.closing) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div v-else class="erp-panel mt-4 flex flex-col items-center justify-center gap-2 px-6 py-16 text-center">
            <Users class="h-10 w-10 text-slate-300" />
            <p class="text-sm font-medium text-slate-600">Choose a party above</p>
            <p class="max-w-sm text-xs text-slate-400">Party statements include every posted voucher line tagged to the selected customer or supplier.</p>
        </div>
    </ErpLayout>
</template>
