<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import { ArrowLeft, Save, Banknote, CheckSquare, Square } from 'lucide-vue-next';

interface Supplier {
    id: number;
    company_name: string;
    code: string;
}

interface BankAccount {
    id: number;
    name?: string;
    bank_name: string;
    account_name?: string;
    account_number: string;
    currency_code: string;
}

interface Currency {
    code: string;
    name: string;
    symbol: string;
    is_base: boolean;
}

interface OpenBill {
    id: number;
    bill_number: string;
    supplier_id: number;
    due_date: string;
    total_amount: number;
    outstanding_amount: number;
    currency: string;
}

const props = defineProps<{
    suppliers: Supplier[];
    bankAccounts: BankAccount[];
    currencies: Currency[];
    openBills: OpenBill[];
    baseCurrency: string;
    defaultDate: string;
    preselectedSupplierId?: number | null;
}>();

const form = useForm({
    supplier_id: props.preselectedSupplierId ?? (props.suppliers[0]?.id ?? ''),
    payment_date: props.defaultDate,
    amount: 0,
    currency: props.baseCurrency,
    method: 'bank_transfer',
    bank_account_id: props.bankAccounts[0]?.id ?? '',
    reference_number: '',
    notes: '',
    bill_ids: [] as number[],
});

const supplierOpenBills = computed(() => {
    if (!form.supplier_id) return [];
    return props.openBills.filter((b) => b.supplier_id === Number(form.supplier_id));
});

const totalSupplierOutstanding = computed(() => {
    return supplierOpenBills.value.reduce((sum, b) => sum + Number(b.outstanding_amount), 0);
});

const toggleSelectAllBills = () => {
    if (form.bill_ids.length === supplierOpenBills.value.length) {
        form.bill_ids = [];
    } else {
        form.bill_ids = supplierOpenBills.value.map((b) => b.id);
        if (Number(form.amount) <= 0) {
            form.amount = totalSupplierOutstanding.value;
        }
    }
};

const toggleBill = (id: number) => {
    const idx = form.bill_ids.indexOf(id);
    if (idx >= 0) {
        form.bill_ids.splice(idx, 1);
    } else {
        form.bill_ids.push(id);
    }
};

const payFullOutstanding = () => {
    form.amount = totalSupplierOutstanding.value;
    form.bill_ids = supplierOpenBills.value.map((b) => b.id);
};

const submit = () => {
    form.post(route('supplier-payments.store'));
};
</script>

<template>
    <Head title="Record Supplier Payment" />

    <ErpLayout title="Record Payment">
        <PageHeader
            title="Record Supplier Payment (AP Disbursement)"
            subtitle="Record payments made to vendors/suppliers and allocate against outstanding bills."
        >
            <template #actions>
                <Link
                    :href="route('supplier-payments.index')"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Back to Payments
                </Link>
            </template>
        </PageHeader>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Payment Details Card -->
                <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs space-y-4">
                    <h3 class="text-sm font-semibold text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
                        <Banknote class="h-4 w-4 text-emerald-600" />
                        Disbursement Information
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">
                                Supplier / Vendor <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.supplier_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                                required
                            >
                                <option value="" disabled>Select supplier</option>
                                <option v-for="s in suppliers" :key="s.id" :value="s.id">
                                    {{ s.company_name }} ({{ s.code }})
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">
                                Payment Date <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="form.payment_date"
                                type="date"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                                required
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">
                                Amount Paid <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    v-model.number="form.amount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono font-bold text-slate-900 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                                    required
                                />
                                <span class="absolute right-3 top-2 text-xs font-semibold text-slate-400">
                                    {{ form.currency }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">
                                Currency <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.currency"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                                required
                            >
                                <option v-for="c in currencies" :key="c.code" :value="c.code">
                                    {{ c.code }} - {{ c.name }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">
                                Payment Method <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="form.method"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                                required
                            >
                                <option value="bank_transfer">Bank Transfer (EFT/RTGS)</option>
                                <option value="cheque">Cheque</option>
                                <option value="cash">Cash in Hand</option>
                                <option value="mobile_banking">Mobile Banking (bKash/Nagad)</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div v-if="form.method !== 'cash'">
                            <label class="block text-xs font-medium text-slate-700 mb-1">
                                Paid From Bank Account
                            </label>
                            <select
                                v-model="form.bank_account_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            >
                                <option value="">-- General Company Bank --</option>
                                <option v-for="ba in bankAccounts" :key="ba.id" :value="ba.id">
                                    {{ ba.bank_name ? `${ba.bank_name} - ` : '' }}{{ ba.name || ba.account_name }} ({{ ba.account_number }})
                                </option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">
                                Cheque / Transaction Reference #
                            </label>
                            <input
                                v-model="form.reference_number"
                                type="text"
                                placeholder="Cheque #, Bank deposit slip #, or transaction ID"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-700 mb-1">
                                Notes / Remarks
                            </label>
                            <input
                                v-model="form.notes"
                                type="text"
                                placeholder="Additional details or instructions..."
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            />
                        </div>
                    </div>
                </div>

                <!-- Supplier Summary Box -->
                <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs space-y-4">
                    <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        Supplier Balance Snapshot
                    </h3>

                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200/80 space-y-3">
                        <div>
                            <span class="text-xs text-slate-500 block">Total Unpaid AP:</span>
                            <span class="text-2xl font-bold font-mono text-slate-900 block mt-1">
                                {{ totalSupplierOutstanding.toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ form.currency }}
                            </span>
                        </div>

                        <div class="flex justify-between text-xs text-slate-600 pt-2 border-t border-slate-200">
                            <span>Open Bills:</span>
                            <span class="font-bold text-slate-900">{{ supplierOpenBills.length }}</span>
                        </div>

                        <button
                            type="button"
                            v-if="totalSupplierOutstanding > 0"
                            @click="payFullOutstanding"
                            class="w-full mt-2 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition"
                        >
                            Pay Full Outstanding
                        </button>
                    </div>
                </div>
            </div>

            <!-- Open Bills Allocation Table -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">
                            Allocate Against Open Bills (Optional)
                        </h3>
                        <p class="text-xs text-slate-500">
                            Select specific bills to settle with this payment. If none selected, the payment will settle oldest bills automatically.
                        </p>
                    </div>

                    <button
                        type="button"
                        v-if="supplierOpenBills.length > 0"
                        @click="toggleSelectAllBills"
                        class="text-xs font-semibold text-emerald-700 hover:underline"
                    >
                        {{ form.bill_ids.length === supplierOpenBills.length ? 'Deselect All' : 'Select All' }}
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50/75 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="px-3 py-2.5 w-10"></th>
                                <th class="px-3 py-2.5">Bill Number</th>
                                <th class="px-3 py-2.5">Due Date</th>
                                <th class="px-3 py-2.5 text-right">Bill Total</th>
                                <th class="px-3 py-2.5 text-right">Outstanding</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="bill in supplierOpenBills"
                                :key="bill.id"
                                class="hover:bg-slate-50/50 cursor-pointer"
                                @click="toggleBill(bill.id)"
                            >
                                <td class="px-3 py-2 text-center" @click.stop>
                                    <input
                                        type="checkbox"
                                        :value="bill.id"
                                        v-model="form.bill_ids"
                                        class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                    />
                                </td>
                                <td class="px-3 py-2 font-medium text-slate-900 font-mono">{{ bill.bill_number }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ bill.due_date }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ Number(bill.total_amount).toFixed(2) }} {{ bill.currency }}</td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-amber-600">
                                    {{ Number(bill.outstanding_amount).toFixed(2) }} {{ bill.currency }}
                                </td>
                            </tr>
                            <tr v-if="supplierOpenBills.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                                    No open bills found for this supplier.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Submit -->
            <div class="flex items-center justify-end gap-3">
                <Link
                    :href="route('supplier-payments.index')"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    Cancel
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50 transition"
                >
                    <Save class="h-4 w-4" />
                    {{ form.processing ? 'Posting Payment...' : 'Record & Post Payment' }}
                </button>
            </div>
        </form>
    </ErpLayout>
</template>
