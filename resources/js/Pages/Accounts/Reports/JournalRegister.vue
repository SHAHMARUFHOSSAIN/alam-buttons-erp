<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, FileSpreadsheet } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{
    report: { entries: any[]; totals: Record<string, number> };
    range: { from: string; to: string };
    type: string;
    types: string[];
    baseCurrency: string;
}>();

const from = ref(props.range.from);
const to = ref(props.range.to);
const type = ref(props.type ?? '');

const apply = () => router.get(route('accounts.reports.journal-register'), { from: from.value, to: to.value, type: type.value || undefined }, { preserveState: true, preserveScroll: true });
const print = () => window.print();
const money = (value: number) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);
const label = (value: string) => value.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
const day = (value: string | null | undefined) => (value ? String(value).slice(0, 10) : '—');
</script>

<template>
    <Head title="Journal Register" />
    <ErpLayout title="Journal Register">
        <PageHeader eyebrow="Accounts · Reports" title="Journal Register" :subtitle="`${report.totals.count} posted voucher(s) from ${range.from} to ${range.to} · ${baseCurrency}`">
            <template #actions>
                <button class="btn-secondary px-3.5 py-2 text-sm" @click="print"><Download class="h-4 w-4" /> Print</button>
            </template>
        </PageHeader>

        <div class="erp-toolbar">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <input v-model="from" type="date" class="erp-input h-9 px-3 text-sm" />
                <input v-model="to" type="date" class="erp-input h-9 px-3 text-sm" />
                <select v-model="type" class="erp-input h-9 px-3 text-sm">
                    <option value="">All types</option>
                    <option v-for="entryType in types" :key="entryType" :value="entryType">{{ label(entryType) }}</option>
                </select>
                <button class="btn-primary px-3 py-2 text-sm" @click="apply">Apply</button>
            </div>
            <div class="flex gap-4 text-xs">
                <div class="text-right"><p class="uppercase tracking-wide text-slate-400">Debit</p><p class="font-bold text-slate-700">{{ money(report.totals.debit) }}</p></div>
                <div class="text-right"><p class="uppercase tracking-wide text-slate-400">Credit</p><p class="font-bold text-slate-700">{{ money(report.totals.credit) }}</p></div>
            </div>
        </div>

        <div class="space-y-3">
            <section v-for="entry in report.entries" :key="entry.id" class="erp-panel overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/70 px-4 py-2.5">
                    <div class="flex items-center gap-3">
                        <Link :href="route('journal.show', entry.id)" class="text-sm font-bold text-brand-600 hover:text-brand-700">{{ entry.voucher_number }}</Link>
                        <span class="text-xs text-slate-500">{{ day(entry.entry_date) }}</span>
                        <StatusBadge :status="entry.type" />
                    </div>
                    <div class="flex items-center gap-3 text-xs text-slate-500">
                        <span class="max-w-[420px] truncate">{{ entry.description }}</span>
                        <span class="font-semibold text-slate-700">{{ money(entry.base_total_debit) }}</span>
                    </div>
                </div>
                <table class="min-w-full text-sm">
                    <tbody class="divide-y divide-slate-50">
                        <tr v-for="line in entry.lines" :key="line.id">
                            <td class="w-[110px] px-4 py-1.5 font-mono text-xs text-slate-400">{{ line.account?.code }}</td>
                            <td class="px-2 py-1.5 text-slate-600">{{ line.account?.name }}</td>
                            <td class="px-3 py-1.5 max-w-[340px] truncate text-xs text-slate-400">{{ line.description }}</td>
                            <td class="w-[140px] px-4 py-1.5 text-right tabular-nums text-slate-700">{{ line.base_debit ? money(line.base_debit) : '' }}</td>
                            <td class="w-[140px] px-4 py-1.5 text-right tabular-nums text-slate-700">{{ line.base_credit ? money(line.base_credit) : '' }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <div v-if="!report.entries.length" class="erp-panel flex flex-col items-center justify-center gap-2 px-6 py-16 text-center">
                <FileSpreadsheet class="h-10 w-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-600">No posted vouchers in this period</p>
                <p class="text-xs text-slate-400">Adjust the date range or voucher type above.</p>
            </div>
        </div>
    </ErpLayout>
</template>
