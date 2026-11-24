<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';

interface DailyLog {
    id: number;
    transaction_type: string;
    reference_type: string | null;
    reference_id: number | null;
    quantity_in: string | number;
    quantity_out: string | number;
    balance_after: string | number;
    unit_cost: string | number;
    notes: string | null;
    created_at: string;
    material?: { code: string; name: string; uom: string };
    createdBy?: { name: string };
}

interface DailyData {
    date: string;
    formatted_date: string;
    total_used_qty: number;
    total_used_cost: number;
    total_in_qty: number;
    total_in_cost: number;
    recipe_batches_count: number;
    total_logs_count: number;
    distinct_items_used: number;
    logs: DailyLog[];
}

const props = defineProps<{
    date: string;
    formattedDate: string;
    dailyData: DailyData;
}>();

const print = () => window.print();
const goBack = () => window.history.back();

const money = (val: number | string) => '৳ ' + Math.round(Number(val || 0)).toLocaleString('en-US');
const num = (val: number | string) => Number(Number(val || 0).toFixed(3)).toLocaleString('en-US');
</script>

<template>
    <Head :title="`Daily Chemical Log - ${formattedDate}`" />

    <div class="min-h-screen bg-white text-slate-900 font-sans p-4 sm:p-8 print:p-0">
        <!-- Floating Print Toolbar -->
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
                    class="inline-flex items-center gap-1.5 rounded-md bg-rose-700 px-4 py-2 text-xs font-bold text-white shadow hover:bg-rose-800"
                    @click="print"
                >
                    <Printer class="h-4 w-4" />
                    <span>Print Daily Log</span>
                </button>
            </div>
        </div>

        <!-- Official Header -->
        <div class="text-center mb-4">
            <h1 class="text-xl sm:text-2xl font-black tracking-wider text-rose-700 uppercase">
                ALAM BUTTONS LTD.
            </h1>
            <h2 class="text-xs sm:text-sm font-bold text-slate-800 uppercase tracking-wide">
                Daily Store Chemical Consumption &amp; Uses Log
            </h2>
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wide">
                Date: {{ formattedDate }}
            </h3>
        </div>

        <!-- Summary KPIs -->
        <div class="grid grid-cols-4 gap-2 mb-4 border border-black p-2 text-center text-xs">
            <div>
                <span class="block text-[10px] uppercase font-bold text-slate-600">Total Chemical Used</span>
                <span class="font-bold text-sm font-mono">{{ num(dailyData.total_used_qty) }} kg/drums</span>
            </div>
            <div>
                <span class="block text-[10px] uppercase font-bold text-slate-600">Total Consumption Cost</span>
                <span class="font-bold text-sm font-mono">{{ money(dailyData.total_used_cost) }}</span>
            </div>
            <div>
                <span class="block text-[10px] uppercase font-bold text-slate-600">Recipe Batches Mixed</span>
                <span class="font-bold text-sm font-mono">{{ dailyData.recipe_batches_count }} Batches</span>
            </div>
            <div>
                <span class="block text-[10px] uppercase font-bold text-slate-600">New Stock In Received</span>
                <span class="font-bold text-sm font-mono">{{ num(dailyData.total_in_qty) }} kg</span>
            </div>
        </div>

        <!-- Itemized Table -->
        <table class="w-full border-collapse border border-black text-[10px] leading-tight mb-8">
            <thead>
                <tr class="bg-slate-100 font-bold border-b border-black text-center">
                    <th class="border border-black px-1.5 py-1 w-8">Time</th>
                    <th class="border border-black px-2 py-1 text-left">Material Code &amp; Name</th>
                    <th class="border border-black px-2 py-1 text-center">Movement Type</th>
                    <th class="border border-black px-1.5 py-1 text-right">Used / Issued</th>
                    <th class="border border-black px-1.5 py-1 text-right">Stock In</th>
                    <th class="border border-black px-1.5 py-1 text-right">Unit Rate</th>
                    <th class="border border-black px-1.5 py-1 text-right">Total Cost</th>
                    <th class="border border-black px-1.5 py-1 text-right">Balance After</th>
                    <th class="border border-black px-2 py-1 text-left">Job / Reference / Notes</th>
                    <th class="border border-black px-1.5 py-1 text-left">Issued / Mixed By</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="log in dailyData.logs" :key="log.id" class="border-b border-slate-300">
                    <td class="border border-black px-1.5 py-1 text-center font-mono">
                        {{ new Date(log.created_at).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) }}
                    </td>
                    <td class="border border-black px-2 py-1 text-left font-semibold">
                        [{{ log.material?.code }}] {{ log.material?.name }}
                    </td>
                    <td class="border border-black px-2 py-1 text-center">
                        <span v-if="log.reference_type === 'chemical_batch'" class="font-bold text-purple-800">
                            Recipe Batch
                        </span>
                        <span v-else-if="Number(log.quantity_in) > 0" class="font-bold text-emerald-800">
                            Stock In
                        </span>
                        <span v-else class="font-bold text-amber-800">
                            Manual Issue
                        </span>
                    </td>
                    <td class="border border-black px-1.5 py-1 text-right font-mono font-bold text-rose-700">
                        {{ Number(log.quantity_out) > 0 ? num(log.quantity_out) + ' ' + (log.material?.uom ?? '') : '—' }}
                    </td>
                    <td class="border border-black px-1.5 py-1 text-right font-mono font-bold text-emerald-700">
                        {{ Number(log.quantity_in) > 0 ? num(log.quantity_in) + ' ' + (log.material?.uom ?? '') : '—' }}
                    </td>
                    <td class="border border-black px-1.5 py-1 text-right font-mono">
                        {{ money(log.unit_cost) }}
                    </td>
                    <td class="border border-black px-1.5 py-1 text-right font-mono font-bold">
                        {{ money(Number(log.quantity_out || log.quantity_in) * Number(log.unit_cost)) }}
                    </td>
                    <td class="border border-black px-1.5 py-1 text-right font-mono font-semibold">
                        {{ num(log.balance_after) }} {{ log.material?.uom }}
                    </td>
                    <td class="border border-black px-2 py-1 text-left font-sans text-[9px]">
                        {{ log.notes || '—' }}
                    </td>
                    <td class="border border-black px-1.5 py-1 text-left">
                        {{ log.createdBy?.name ?? 'System' }}
                    </td>
                </tr>

                <tr v-if="!dailyData.logs.length">
                    <td colspan="10" class="border border-black px-4 py-8 text-center text-slate-400">
                        No chemical movements or consumption recorded on {{ formattedDate }}.
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Signatures -->
        <div class="mt-12 grid grid-cols-3 gap-6 text-center text-xs font-bold pt-6 print:mt-16">
            <div class="border-t border-black pt-1">
                Store Incharge
            </div>
            <div class="border-t border-black pt-1">
                Production Floor Supervisor
            </div>
            <div class="border-t border-black pt-1">
                Accounts Officer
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
