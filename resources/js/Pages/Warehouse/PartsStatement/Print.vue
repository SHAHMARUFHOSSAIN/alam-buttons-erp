<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';

interface StatementItem {
    id: number;
    sl_no: number;
    section: string;
    item_name: string;
    uom: string;
    unit_price: number | string;
    prvs_stock: number | string;
    prvs_stock_price: number | string;
    store_in: number | string;
    store_in_price: number | string;
    total_stock: number | string;
    total_stock_price: number | string;
    used: number | string;
    used_price: number | string;
    new_balance: number | string;
    balance_price: number | string;
    remarks: string | null;
}

interface StatementDetail {
    id: number | null;
    month_year: string;
    title: string;
    total_prvs_stock: number | string;
    total_store_in: number | string;
    total_stock: number | string;
    total_used: number | string;
    total_balance: number | string;
    total_prvs_stock_price: number | string;
    total_store_in_price: number | string;
    total_stock_price: number | string;
    total_used_price: number | string;
    total_balance_price: number | string;
    presented_by: string;
    notes: string | null;
    items?: StatementItem[];
}

const props = defineProps<{
    statement: StatementDetail;
    groupedItems: Record<string, StatementItem[]>;
    showValuation?: boolean;
}>();

const print = () => window.print();
const goBack = () => window.history.back();

const num = (val: number | string) => {
    const n = Number(val || 0);
    return n === 0 ? '0 Pis' : `${n} Pis`;
};

const price = (val: number | string) => {
    const n = Number(val || 0);
    return n === 0 ? '0' : String(Math.round(n));
};

const calculateSubtotals = (items: StatementItem[]) => {
    let prvs = 0;
    let prvsPrice = 0;
    let inQty = 0;
    let inPrice = 0;
    let stock = 0;
    let stockPrice = 0;
    let used = 0;
    let usedPrice = 0;
    let bal = 0;
    let balPrice = 0;

    for (const it of items) {
        prvs += Number(it.prvs_stock || 0);
        prvsPrice += Number(it.prvs_stock_price || 0);
        inQty += Number(it.store_in || 0);
        inPrice += Number(it.store_in_price || 0);
        stock += Number(it.total_stock || 0);
        stockPrice += Number(it.total_stock_price || 0);
        used += Number(it.used || 0);
        usedPrice += Number(it.used_price || 0);
        bal += Number(it.new_balance || 0);
        balPrice += Number(it.balance_price || 0);
    }

    return { prvs, prvsPrice, inQty, inPrice, stock, stockPrice, used, usedPrice, bal, balPrice };
};
</script>

<template>
    <Head :title="`Monthly Statement Of Store (Parts & Ohters) - ${statement?.month_year}`" />

    <div class="min-h-screen bg-white text-slate-900 font-sans p-2 sm:p-6 print:p-0">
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
                    class="inline-flex items-center gap-1.5 rounded-md bg-emerald-700 px-4 py-2 text-xs font-bold text-white shadow hover:bg-emerald-800"
                    @click="print"
                >
                    <Printer class="h-4 w-4" />
                    <span>Print Statement</span>
                </button>
            </div>
        </div>

        <!-- Official Header Matching PDF Cyan Box -->
        <div class="mb-2 text-center border-2 border-black bg-[#00B0F0] text-black py-2 px-4">
            <h1 class="text-base sm:text-lg font-black uppercase tracking-wider">
                ALAM BUTTONS LTD.
            </h1>
            <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wide">
                {{ statement?.title ?? 'Monthly Statement Of Store (Parts & Ohters)' }}
            </h2>
            <h3 class="text-xs font-bold uppercase tracking-wide">
                Month Of {{ statement?.month_year }}
            </h3>
        </div>

        <!-- Main Statement Table -->
        <div class="overflow-x-auto">
            <table class="w-full border-collapse border border-black text-[10px] leading-tight font-sans">
                <!-- Header Row Matching PDF Light Green Header -->
                <thead>
                    <tr class="bg-[#92D050] text-black font-bold border-b border-black">
                        <th class="border border-black px-1 py-1 text-center w-8">SL</th>
                        <th class="border border-black px-2 py-1 text-left min-w-[200px]">Name Of Items</th>
                        <th v-if="showValuation" class="border border-black px-1.5 py-1 text-right">Unit Price</th>
                        <th class="border border-black px-2 py-1 text-center" :colspan="showValuation ? 2 : 1">Prvs. Stock</th>
                        <th class="border border-black px-2 py-1 text-center" :colspan="showValuation ? 2 : 1">Store In</th>
                        <th class="border border-black px-2 py-1 text-center" :colspan="showValuation ? 2 : 1">Total Stock</th>
                        <th class="border border-black px-2 py-1 text-center" :colspan="showValuation ? 2 : 1">Used</th>
                        <th class="border border-black px-2 py-1 text-center" :colspan="showValuation ? 2 : 1">New Balance</th>
                    </tr>
                </thead>

                <tbody>
                    <template v-for="(items, sectionName) in groupedItems" :key="sectionName">
                        <!-- Section Header Matching PDF Red Text -->
                        <tr class="bg-white">
                            <td class="border border-black px-1 py-0.5"></td>
                            <td :colspan="showValuation ? 11 : 6" class="border border-black px-2 py-0.5 font-bold text-red-600 text-[11px]">
                                {{ sectionName }}
                            </td>
                        </tr>

                        <!-- Section Items -->
                        <tr v-for="item in items" :key="item.id" class="hover:bg-slate-50">
                            <td class="border border-black px-1 py-0.5 text-center font-mono">
                                {{ item.sl_no }}
                            </td>
                            <td class="border border-black px-2 py-0.5 font-medium">
                                {{ item.item_name }}
                            </td>

                            <td v-if="showValuation" class="border border-black px-1.5 py-0.5 text-right font-mono">
                                {{ Number(item.unit_price) > 0 ? Number(item.unit_price).toFixed(2) : '' }}
                            </td>

                            <td class="border border-black px-2 py-0.5 text-right font-mono">
                                {{ num(item.prvs_stock) }}
                            </td>
                            <td v-if="showValuation" class="border border-black px-1.5 py-0.5 text-right font-mono text-[9px]">
                                {{ price(item.prvs_stock_price) }}
                            </td>

                            <td class="border border-black px-2 py-0.5 text-right font-mono">
                                {{ Number(item.store_in) > 0 ? num(item.store_in) : '' }}
                            </td>
                            <td v-if="showValuation" class="border border-black px-1.5 py-0.5 text-right font-mono text-[9px]">
                                {{ Number(item.store_in_price) > 0 ? price(item.store_in_price) : '' }}
                            </td>

                            <td class="border border-black px-2 py-0.5 text-right font-mono font-semibold">
                                {{ num(item.total_stock) }}
                            </td>
                            <td v-if="showValuation" class="border border-black px-1.5 py-0.5 text-right font-mono text-[9px]">
                                {{ price(item.total_stock_price) }}
                            </td>

                            <td class="border border-black px-2 py-0.5 text-right font-mono">
                                {{ Number(item.used) > 0 ? num(item.used) : '' }}
                            </td>
                            <td v-if="showValuation" class="border border-black px-1.5 py-0.5 text-right font-mono text-[9px]">
                                {{ Number(item.used_price) > 0 ? price(item.used_price) : '' }}
                            </td>

                            <td class="border border-black px-2 py-0.5 text-right font-mono font-bold">
                                {{ num(item.new_balance) }}
                            </td>
                            <td v-if="showValuation" class="border border-black px-1.5 py-0.5 text-right font-mono font-bold text-[9px]">
                                {{ price(item.balance_price) }}
                            </td>
                        </tr>

                        <!-- Section Subtotal Row Matching PDF Cyan / Yellow Row -->
                        <tr class="bg-[#ffff99] font-bold text-black border-2 border-black">
                            <td class="border border-black px-1 py-1 text-center font-bold">Total =</td>
                            <td class="border border-black px-2 py-1 font-bold">
                                Subtotal for {{ sectionName }}
                            </td>
                            <td v-if="showValuation" class="border border-black px-1 py-1 text-right"></td>
                            <td class="border border-black px-2 py-1 text-right font-bold font-mono">
                                {{ calculateSubtotals(items).prvs }} Pis
                            </td>
                            <td v-if="showValuation" class="border border-black px-1 py-1 text-right font-mono">
                                {{ price(calculateSubtotals(items).prvsPrice) }}
                            </td>
                            <td class="border border-black px-2 py-1 text-right font-bold font-mono">
                                {{ calculateSubtotals(items).inQty }} Pis
                            </td>
                            <td v-if="showValuation" class="border border-black px-1 py-1 text-right font-mono">
                                {{ price(calculateSubtotals(items).inPrice) }}
                            </td>
                            <td class="border border-black px-2 py-1 text-right font-bold font-mono">
                                {{ calculateSubtotals(items).stock }} Pis
                            </td>
                            <td v-if="showValuation" class="border border-black px-1 py-1 text-right font-mono">
                                {{ price(calculateSubtotals(items).stockPrice) }}
                            </td>
                            <td class="border border-black px-2 py-1 text-right font-bold font-mono">
                                {{ calculateSubtotals(items).used }} Pis
                            </td>
                            <td v-if="showValuation" class="border border-black px-1 py-1 text-right font-mono">
                                {{ price(calculateSubtotals(items).usedPrice) }}
                            </td>
                            <td class="border border-black px-2 py-1 text-right font-black font-mono">
                                {{ calculateSubtotals(items).bal }} Pis
                            </td>
                            <td v-if="showValuation" class="border border-black px-1 py-1 text-right font-black font-mono">
                                {{ price(calculateSubtotals(items).balPrice) }}
                            </td>
                        </tr>
                    </template>

                    <!-- Grand Totals Row -->
                    <tr class="bg-[#00B0F0] font-black text-black border-2 border-black text-[11px]">
                        <td class="border border-black px-1 py-1.5 text-center font-black">GRAND</td>
                        <td class="border border-black px-2 py-1.5 font-black uppercase">
                            Grand Total All Sections
                        </td>
                        <td v-if="showValuation" class="border border-black px-1 py-1.5 text-right font-black"></td>
                        <td class="border border-black px-2 py-1.5 text-right font-black font-mono">
                            {{ statement?.total_prvs_stock ?? 0 }} Pis
                        </td>
                        <td v-if="showValuation" class="border border-black px-1 py-1.5 text-right font-black font-mono">
                            {{ price(statement?.total_prvs_stock_price ?? 0) }}
                        </td>
                        <td class="border border-black px-2 py-1.5 text-right font-black font-mono">
                            {{ statement?.total_store_in ?? 0 }} Pis
                        </td>
                        <td v-if="showValuation" class="border border-black px-1 py-1.5 text-right font-black font-mono">
                            {{ price(statement?.total_store_in_price ?? 0) }}
                        </td>
                        <td class="border border-black px-2 py-1.5 text-right font-black font-mono">
                            {{ statement?.total_stock ?? 0 }} Pis
                        </td>
                        <td v-if="showValuation" class="border border-black px-1 py-1.5 text-right font-black font-mono">
                            {{ price(statement?.total_stock_price ?? 0) }}
                        </td>
                        <td class="border border-black px-2 py-1.5 text-right font-black font-mono">
                            {{ statement?.total_used ?? 0 }} Pis
                        </td>
                        <td v-if="showValuation" class="border border-black px-1 py-1.5 text-right font-black font-mono">
                            {{ price(statement?.total_used_price ?? 0) }}
                        </td>
                        <td class="border border-black px-2 py-1.5 text-right font-black font-mono">
                            {{ statement?.total_balance ?? 0 }} Pis
                        </td>
                        <td v-if="showValuation" class="border border-black px-1 py-1.5 text-right font-black font-mono">
                            {{ price(statement?.total_balance_price ?? 0) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Official Signatures Block Matching PDF Signature -->
        <div class="mt-8 pt-4 flex items-end justify-between text-xs font-bold text-center">
            <div class="w-48 text-left">
                <p class="font-bold text-slate-800">Presented By</p>
                <div class="mt-8 border-t border-black pt-1">
                    <p class="font-bold text-sm">{{ statement?.presented_by ?? 'MD. Khalilur Rahaman' }}</p>
                    <p class="text-[11px] font-normal text-slate-600">(Store In-Charge Officer)</p>
                </div>
            </div>

            <div class="w-48">
                <div class="mt-8 border-t border-black pt-1">
                    Checked By: Maintenance Engr.
                </div>
            </div>

            <div class="w-48">
                <div class="mt-8 border-t border-black pt-1">
                    Checked By: Accounts Officer
                </div>
            </div>

            <div class="w-48">
                <div class="mt-8 border-t border-black pt-1">
                    Approved By: Managing Director
                </div>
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
