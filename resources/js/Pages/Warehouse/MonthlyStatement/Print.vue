<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted } from 'vue';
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
    new_unit_price: number | string;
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
    total_prvs_stock_price: number | string;
    total_store_in_price: number | string;
    total_stock_price: number | string;
    total_used_price: number | string;
    total_balance_price: number | string;
    notes: string | null;
    items: StatementItem[];
}

const props = defineProps<{
    statement: StatementDetail;
    groupedItems: Record<string, StatementItem[]>;
}>();

const print = () => window.print();
const goBack = () => window.history.back();

const num = (val: number | string) => {
    const n = Number(val || 0);
    return n === 0 ? '0' : (n % 1 === 0 ? String(n) : n.toFixed(1));
};

const price = (val: number | string) => {
    const n = Number(val || 0);
    return n === 0 ? '0' : String(Math.round(n));
};
</script>

<template>
    <Head :title="`Monthly Store Statement - ${statement.month_year}`" />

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
                    class="inline-flex items-center gap-1.5 rounded-md bg-rose-700 px-4 py-2 text-xs font-bold text-white shadow hover:bg-rose-800"
                    @click="print"
                >
                    <Printer class="h-4 w-4" />
                    <span>Print Statement</span>
                </button>
            </div>
        </div>

        <!-- Official Header -->
        <div class="text-center mb-3">
            <h1 class="text-xl sm:text-2xl font-black tracking-wider text-rose-700 uppercase">
                ALAM BUTTONS LTD.
            </h1>
            <h2 class="text-xs sm:text-sm font-bold text-slate-800 uppercase tracking-wide">
                {{ statement.title }}
            </h2>
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wide">
                Month Of {{ statement.month_year }}
            </h3>
        </div>

        <!-- Statement Sheet Table -->
        <div class="overflow-x-auto">
            <table class="w-full border-collapse border border-black text-[10px] leading-tight">
                <thead>
                    <tr class="bg-slate-50 font-bold text-center border-b border-black">
                        <th class="border border-black px-1 py-1 w-6">SL</th>
                        <th class="border border-black px-2 py-1 text-left min-w-[140px]">Name Of Items</th>
                        <th class="border border-black px-1 py-1 w-12 text-right">Unit Price</th>
                        <th class="border border-black px-1 py-1 w-12 text-right">Prvs. Stock</th>
                        <th class="border border-black px-1 py-1 w-16 text-right">Prvs Stock Price</th>
                        <th class="border border-black px-1 py-1 w-12 text-right">New Unit Price</th>
                        <th class="border border-black px-1 py-1 w-12 text-right">Store In</th>
                        <th class="border border-black px-1 py-1 w-16 text-right">Store In Price</th>
                        <th class="border border-black px-1 py-1 w-12 text-right">Total Stock</th>
                        <th class="border border-black px-1 py-1 w-16 text-right">Total Stock Price</th>
                        <th class="border border-black px-1 py-1 w-12 text-right">Used</th>
                        <th class="border border-black px-1 py-1 w-16 text-right">Used Price</th>
                        <th class="border border-black px-1 py-1 w-12 text-right">New Balance</th>
                        <th class="border border-black px-1 py-1 w-16 text-right">Balance Price</th>
                        <th class="border border-black px-2 py-1 text-left min-w-[130px]">Remarks / Loan Notes</th>
                    </tr>
                </thead>

                <tbody>
                    <template v-for="(items, section) in groupedItems" :key="section">
                        <!-- Category Header Bar -->
                        <tr class="bg-rose-50/50 font-bold border-b border-black">
                            <td class="border border-black px-1 py-0.5 text-center font-bold"></td>
                            <td colspan="14" class="border border-black px-2 py-0.5 text-rose-800 font-extrabold uppercase">
                                {{ section }}
                            </td>
                        </tr>

                        <!-- Item Rows -->
                        <tr
                            v-for="item in items"
                            :key="item.id"
                            class="border-b border-slate-300"
                        >
                            <td class="border border-black px-1 py-0.5 text-center font-semibold">
                                {{ item.sl_no }}
                            </td>
                            <td class="border border-black px-2 py-0.5 text-left font-medium text-slate-900">
                                {{ item.item_name }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right">
                                {{ price(item.unit_price) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-semibold">
                                {{ num(item.prvs_stock) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-semibold">
                                {{ price(item.prvs_stock_price) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right">
                                {{ price(item.new_unit_price) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-semibold">
                                {{ num(item.store_in) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-semibold">
                                {{ price(item.store_in_price) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-bold">
                                {{ num(item.total_stock) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-bold">
                                {{ price(item.total_stock_price) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-semibold">
                                {{ num(item.used) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-semibold">
                                {{ price(item.used_price) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-bold">
                                {{ num(item.new_balance) }}
                            </td>
                            <td class="border border-black px-1 py-0.5 text-right font-bold">
                                {{ price(item.balance_price) }}
                            </td>
                            <td class="border border-black px-1.5 py-0.5 text-left font-sans text-[9px]">
                                <span v-if="item.remarks" class="bg-yellow-200 px-1 py-0.2 rounded font-bold text-slate-900">
                                    {{ item.remarks }}
                                </span>
                            </td>
                        </tr>
                    </template>

                    <!-- Grand Totals Row Matching PDF Yellow Bar -->
                    <tr class="bg-yellow-300 font-black text-black border-2 border-black">
                        <td colspan="4" class="border border-black px-2 py-1 text-center font-black uppercase">
                            Total=
                        </td>
                        <td class="border border-black px-1 py-1 text-right font-black">
                            {{ price(statement.total_prvs_stock_price) }}
                        </td>
                        <td class="border border-black px-1 py-1 text-right"></td>
                        <td class="border border-black px-1 py-1 text-right"></td>
                        <td class="border border-black px-1 py-1 text-right font-black">
                            {{ price(statement.total_store_in_price) }}
                        </td>
                        <td class="border border-black px-1 py-1 text-right"></td>
                        <td class="border border-black px-1 py-1 text-right font-black">
                            {{ price(statement.total_stock_price) }}
                        </td>
                        <td class="border border-black px-1 py-1 text-right"></td>
                        <td class="border border-black px-1 py-1 text-right font-black">
                            {{ price(statement.total_used_price) }}
                        </td>
                        <td class="border border-black px-1 py-1 text-right"></td>
                        <td class="border border-black px-1 py-1 text-right font-black">
                            {{ price(statement.total_balance_price) }}
                        </td>
                        <td class="border border-black px-1 py-1"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Official Signatures Block -->
        <div class="mt-12 grid grid-cols-3 gap-6 text-center text-xs font-bold pt-8 print:mt-16">
            <div class="border-t border-black pt-1">
                Prepared By: Store Incharge
            </div>
            <div class="border-t border-black pt-1">
                Checked By: Accounts Officer
            </div>
            <div class="border-t border-black pt-1">
                Approved By: Managing Director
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
