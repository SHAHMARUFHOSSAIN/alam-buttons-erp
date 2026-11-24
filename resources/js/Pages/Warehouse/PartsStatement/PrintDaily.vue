<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';

interface DailyLog {
    id: number;
    transaction_type: string;
    reference_type: string | null;
    quantity_in: string | number;
    quantity_out: string | number;
    balance_after: string | number;
    unit_cost: string | number;
    purpose: string | null;
    issued_to: string | null;
    notes: string | null;
    created_at: string;
    spare_part?: { id: number; code: string; name: string; uom: string; section: string };
    machine?: { id: number; code: string; name: string };
    createdBy?: { id: number; name: string };
}

interface DailyData {
    date: string;
    formatted_date: string;
    total_used_qty: number;
    total_used_cost: number;
    total_in_qty: number;
    total_in_cost: number;
    total_logs_count: number;
    distinct_parts_used: number;
    machines_serviced_count: number;
    used_parts_breakdown: Record<string, number>;
    machines_breakdown: Record<string, number>;
    logs: DailyLog[];
}

const props = defineProps<{
    date: string;
    formattedDate: string;
    dailyData: DailyData;
}>();

const print = () => window.print();
const goBack = () => window.history.back();

const money = (val: number | string) => {
    const num = Number(val || 0);
    return num === 0 ? '—' : '৳ ' + Math.round(num).toLocaleString('en-US');
};
</script>

<template>
    <Head :title="`Daily Spare Parts Issuance Sheet - ${formattedDate}`" />

    <div class="min-h-screen bg-white text-slate-900 font-sans p-2 sm:p-6 print:p-0">
        <!-- Floating Toolbar -->
        <div class="mb-4 flex items-center justify-between bg-slate-100 p-3 rounded-lg border border-slate-300 print:hidden">
            <button
                type="button"
                class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700 hover:text-slate-900"
                @click="goBack"
            >
                <ArrowLeft class="h-4 w-4" />
                <span>Back</span>
            </button>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-md bg-indigo-700 px-4 py-2 text-xs font-bold text-white shadow hover:bg-indigo-800"
                    @click="print"
                >
                    <Printer class="h-4 w-4" />
                    <span>Print Daily Sheet</span>
                </button>
            </div>
        </div>

        <!-- Official Header -->
        <div class="text-center mb-4 border-b-2 border-black pb-2">
            <h1 class="text-xl font-black uppercase tracking-wider text-slate-900">
                ALAM BUTTONS LTD.
            </h1>
            <h2 class="text-xs font-bold uppercase tracking-wide text-slate-800">
                Daily Store &amp; Maintenance Spare Parts Issuance Sheet
            </h2>
            <h3 class="text-xs font-semibold text-slate-600">
                Date: {{ formattedDate }}
            </h3>
        </div>

        <!-- KPI Summary Table -->
        <div class="grid grid-cols-4 gap-2 mb-4 text-center text-xs">
            <div class="border border-black p-2 bg-slate-50">
                <span class="block text-[10px] text-slate-600 font-semibold">TOTAL PARTS ISSUED</span>
                <span class="block text-base font-bold font-mono">{{ dailyData.total_used_qty }} Pis</span>
            </div>
            <div class="border border-black p-2 bg-slate-50">
                <span class="block text-[10px] text-slate-600 font-semibold">TOTAL ISSUANCE COST</span>
                <span class="block text-base font-bold font-mono">{{ money(dailyData.total_used_cost) }}</span>
            </div>
            <div class="border border-black p-2 bg-slate-50">
                <span class="block text-[10px] text-slate-600 font-semibold">MACHINES SERVICED</span>
                <span class="block text-base font-bold font-mono">{{ dailyData.machines_serviced_count }}</span>
            </div>
            <div class="border border-black p-2 bg-slate-50">
                <span class="block text-[10px] text-slate-600 font-semibold">TRANSACTIONS LOGGED</span>
                <span class="block text-base font-bold font-mono">{{ dailyData.total_logs_count }}</span>
            </div>
        </div>

        <!-- Detailed Transaction Table -->
        <table class="w-full border-collapse border border-black text-[10px] leading-tight font-sans">
            <thead>
                <tr class="bg-slate-200 text-black font-bold border-b border-black">
                    <th class="border border-black px-1.5 py-1 text-center w-8">#</th>
                    <th class="border border-black px-2 py-1 text-center w-16">Time</th>
                    <th class="border border-black px-2 py-1 text-center w-16">Type</th>
                    <th class="border border-black px-2 py-1 text-left">Spare Part / Specification</th>
                    <th class="border border-black px-2 py-1 text-left">Section</th>
                    <th class="border border-black px-2 py-1 text-right">Quantity</th>
                    <th class="border border-black px-2 py-1 text-right">Unit Rate</th>
                    <th class="border border-black px-2 py-1 text-right">Total (৳)</th>
                    <th class="border border-black px-2 py-1 text-left">Machine / Department</th>
                    <th class="border border-black px-2 py-1 text-left">Issued To</th>
                    <th class="border border-black px-2 py-1 text-left">Sign</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(log, idx) in dailyData.logs" :key="log.id" class="border-b border-black">
                    <td class="border border-black px-1.5 py-1 text-center font-mono">{{ idx + 1 }}</td>
                    <td class="border border-black px-2 py-1 text-center font-mono">
                        {{ new Date(log.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}
                    </td>
                    <td class="border border-black px-2 py-1 text-center font-bold">
                        {{ log.transaction_type === 'issue' ? 'ISSUE' : 'RECEIPT' }}
                    </td>
                    <td class="border border-black px-2 py-1 font-semibold">
                        {{ log.spare_part?.name ?? '—' }}
                    </td>
                    <td class="border border-black px-2 py-1">
                        {{ log.spare_part?.section?.replace(' Items', '') ?? '—' }}
                    </td>
                    <td class="border border-black px-2 py-1 text-right font-mono font-bold">
                        {{ log.transaction_type === 'issue' ? '-' + log.quantity_out : '+' + log.quantity_in }} {{ log.spare_part?.uom ?? 'Pis' }}
                    </td>
                    <td class="border border-black px-2 py-1 text-right font-mono">
                        {{ Number(log.unit_cost) > 0 ? Number(log.unit_cost).toFixed(2) : '—' }}
                    </td>
                    <td class="border border-black px-2 py-1 text-right font-mono font-bold">
                        {{ money((Number(log.quantity_out) || Number(log.quantity_in)) * Number(log.unit_cost)) }}
                    </td>
                    <td class="border border-black px-2 py-1">
                        {{ log.machine?.name ?? log.purpose ?? 'Maintenance' }}
                    </td>
                    <td class="border border-black px-2 py-1 font-medium">
                        {{ log.issued_to ?? '—' }}
                    </td>
                    <td class="border border-black px-2 py-1"></td>
                </tr>

                <tr v-if="dailyData.logs.length === 0">
                    <td colspan="11" class="border border-black py-6 text-center text-slate-500">
                        No transactions recorded on this date.
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Signatures -->
        <div class="mt-12 pt-4 flex items-center justify-between text-xs font-bold text-center">
            <div class="w-48 border-t border-black pt-1">
                Issued By: Store Officer
            </div>
            <div class="w-48 border-t border-black pt-1">
                Received By: Maintenance Tech.
            </div>
            <div class="w-48 border-t border-black pt-1">
                Verified By: Maintenance Engr.
            </div>
        </div>
    </div>
</template>

<style scoped>
@media print {
    @page {
        size: landscape;
        margin: 8mm;
    }
}
</style>
