<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, Printer, Building2, Receipt } from 'lucide-vue-next';

interface ExpenseItem {
    id: number;
    voucher_number: string;
    expense_date: string;
    category: string;
    title: string;
    amount: number | string;
    payment_method: string;
    reference_no: string | null;
    vendor_recipient: string | null;
    created_by?: { id: number; name: string };
    approved_by?: { id: number; name: string };
}

interface CategorySummary {
    category: string;
    label: string;
    amount: number;
    count: number;
    percentage: number;
}

const props = defineProps<{
    expenses: ExpenseItem[];
    summary: {
        start_date: string;
        end_date: string;
        total_amount: number;
        total_count: number;
        by_category: CategorySummary[];
    };
}>();

const print = () => window.print();
const goBack = () => window.history.back();

const money = (val: number | string | null | undefined) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(val ?? 0));
</script>

<template>
    <Head :title="`Factory OpEx Statement (${summary.start_date} to ${summary.end_date})`" />

    <div class="min-h-screen bg-slate-100 py-6 print:bg-white print:py-0">
        <div class="mx-auto max-w-5xl bg-white p-8 shadow sm:rounded-xl print:max-w-none print:p-0 print:shadow-none">
            <!-- Action Toolbar (Hidden on print) -->
            <div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4 print:hidden">
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50"
                    @click="goBack"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>Back to Expenses</span>
                </button>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500">Official Monthly OpEx Statement</span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-rose-700 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-rose-800"
                        @click="print"
                    >
                        <Printer class="h-4 w-4" />
                        <span>Print Statement</span>
                    </button>
                </div>
            </div>

            <!-- Letterhead -->
            <header class="flex items-start justify-between border-b-2 border-slate-900 pb-4">
                <div>
                    <h1 class="text-2xl font-black uppercase tracking-wide text-slate-900">ALAM BUTTONS LTD.</h1>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-700">
                        Finance &amp; Accounts Division · Factory Operating Expenses (OpEx)
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        BSCIC Industrial Area, Sagarika Road, Pahartali, Chattogram, Bangladesh
                    </p>
                    <p class="text-[11px] text-slate-400">
                        Email: accounts@alambuttons.com · Tel: +880-31-751234
                    </p>
                </div>
                <div class="text-right">
                    <span class="inline-block rounded border border-slate-900 bg-slate-900 px-3 py-1 text-xs font-bold uppercase tracking-widest text-white">
                        OpEx Statement
                    </span>
                    <p class="mt-2 text-xs text-slate-500">
                        Period: <span class="font-bold text-slate-900">{{ summary.start_date }}</span> to <span class="font-bold text-slate-900">{{ summary.end_date }}</span>
                    </p>
                    <p class="text-[11px] text-slate-400">Printed: {{ new Date().toLocaleString() }}</p>
                </div>
            </header>

            <!-- Categorical Summary Section -->
            <div class="mt-5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-2">
                    Departmental Overhead Expense Summary
                </h3>
                <table class="w-full border-collapse border border-slate-300 text-xs">
                    <thead>
                        <tr class="bg-slate-100 text-[11px] font-bold uppercase text-slate-700">
                            <th class="border border-slate-300 px-3 py-1.5 text-center w-8">#</th>
                            <th class="border border-slate-300 px-3 py-1.5 text-left">Expense Category</th>
                            <th class="border border-slate-300 px-3 py-1.5 text-center w-24">Vouchers</th>
                            <th class="border border-slate-300 px-3 py-1.5 text-right w-24">Percentage</th>
                            <th class="border border-slate-300 px-3 py-1.5 text-right w-36">Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(cat, idx) in summary.by_category" :key="cat.category">
                            <td class="border border-slate-300 px-3 py-1.5 text-center">{{ idx + 1 }}</td>
                            <td class="border border-slate-300 px-3 py-1.5 font-medium text-slate-800">{{ cat.label }}</td>
                            <td class="border border-slate-300 px-3 py-1.5 text-center font-mono">{{ cat.count }}</td>
                            <td class="border border-slate-300 px-3 py-1.5 text-right font-mono">{{ cat.percentage }}%</td>
                            <td class="border border-slate-300 px-3 py-1.5 text-right font-mono font-bold text-slate-900">
                                {{ money(cat.amount) }}
                            </td>
                        </tr>
                        <tr class="bg-slate-100 font-bold">
                            <td colspan="2" class="border border-slate-300 px-3 py-2 text-right uppercase">
                                Total Factory Operating Overhead:
                            </td>
                            <td class="border border-slate-300 px-3 py-2 text-center font-mono">{{ summary.total_count }}</td>
                            <td class="border border-slate-300 px-3 py-2 text-right font-mono">100.0%</td>
                            <td class="border border-slate-300 px-3 py-2 text-right font-mono text-rose-700 text-sm">
                                {{ money(summary.total_amount) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Itemized Vouchers Table -->
            <div class="mt-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-2">
                    Itemized Factory Expense Voucher Register
                </h3>
                <table class="w-full border-collapse border border-slate-300 text-xs">
                    <thead>
                        <tr class="bg-slate-100 text-[11px] font-bold uppercase text-slate-700">
                            <th class="border border-slate-300 px-2 py-1.5 text-center w-8">#</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left w-28">Voucher #</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left w-20">Date</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left w-28">Category</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left">Title / Recipient</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left w-28">Method / Ref</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-right w-24">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(exp, idx) in expenses" :key="exp.id">
                            <td class="border border-slate-300 px-2 py-1.5 text-center">{{ idx + 1 }}</td>
                            <td class="border border-slate-300 px-2 py-1.5 font-mono font-medium text-slate-900">{{ exp.voucher_number }}</td>
                            <td class="border border-slate-300 px-2 py-1.5 font-mono text-slate-600">{{ exp.expense_date }}</td>
                            <td class="border border-slate-300 px-2 py-1.5 capitalize text-slate-700">{{ exp.category.replace(/_/g, ' ') }}</td>
                            <td class="border border-slate-300 px-2 py-1.5">
                                <span class="font-bold text-slate-900">{{ exp.title }}</span>
                                <span v-if="exp.vendor_recipient" class="block text-[10px] text-slate-500">
                                    Payee: {{ exp.vendor_recipient }}
                                </span>
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 capitalize text-slate-600">
                                {{ exp.payment_method.replace(/_/g, ' ') }}
                                <span v-if="exp.reference_no" class="block text-[10px] text-slate-400 font-mono">{{ exp.reference_no }}</span>
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-bold text-slate-900">
                                {{ money(exp.amount) }}
                            </td>
                        </tr>
                        <tr v-if="!expenses.length">
                            <td colspan="7" class="border border-slate-300 px-4 py-6 text-center text-slate-400">
                                No expense vouchers found for this period.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- 3-Party Formal Signatures -->
            <div class="mt-16 grid grid-cols-3 gap-6 pt-6 text-center text-xs">
                <div>
                    <div class="mx-auto w-40 border-b border-slate-400 pb-1 font-mono text-slate-500">
                        {{ expenses[0]?.created_by?.name || 'Accounts Officer' }}
                    </div>
                    <p class="mt-1 font-bold text-slate-800">Prepared By</p>
                    <p class="text-[10px] text-slate-400">Accounts &amp; Finance</p>
                </div>
                <div>
                    <div class="mx-auto w-40 border-b border-slate-400 pb-1 font-mono text-slate-400">
                        ________________
                    </div>
                    <p class="mt-1 font-bold text-slate-800">Verified &amp; Audited By</p>
                    <p class="text-[10px] text-slate-400">Chief Accountant</p>
                </div>
                <div>
                    <div class="mx-auto w-40 border-b border-slate-400 pb-1 font-mono text-slate-400">
                        ________________
                    </div>
                    <p class="mt-1 font-bold text-slate-800">Approved By</p>
                    <p class="text-[10px] text-slate-400">Managing Director / CEO</p>
                </div>
            </div>
        </div>
    </div>
</template>
