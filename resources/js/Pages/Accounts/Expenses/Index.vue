<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Receipt,
    Plus,
    Printer,
    Search,
    Zap,
    Fuel,
    Users,
    Building2,
    Truck,
    Coffee,
    Wrench,
    DollarSign,
    Calendar,
    Filter,
    Edit3,
    Trash2,
    X,
    CheckCircle2,
    Eye,
    EyeOff,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatCard from '@/Components/Ui/StatCard.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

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
    status: string;
    notes: string | null;
    is_locked: boolean;
    created_by?: { id: number; name: string };
    approved_by?: { id: number; name: string };
}

interface CategoryMeta {
    key: string;
    label: string;
    group: string;
    color: string;
}

const props = defineProps<{
    expenses: {
        data: ExpenseItem[];
        links: any[];
        total: number;
        from: number;
        to: number;
    };
    metrics: {
        total_amount: number;
        energy_amount: number;
        labor_amount: number;
        facility_amount: number;
        admin_logistics_amount: number;
    };
    categoryBreakdown: Array<{
        key: string;
        label: string;
        group: string;
        color: string;
        amount: number;
        percentage: number;
    }>;
    categories: Record<string, CategoryMeta>;
    filters: {
        start_date: string;
        end_date: string;
        category?: string;
        payment_method?: string;
        search?: string;
    };
}>();

const page = usePage<{ auth: { user: any } }>();
const user = computed(() => page.props.auth?.user);
const roles = computed<string[]>(() => (user.value?.roles ?? []).map((r: any) => r.name));
const canDelete = computed(() => roles.value.some((r) => ['Admin', 'Managing Director', 'Chief Accountant'].includes(r)));

// Filter reactive state
const filterForm = ref({
    start_date: props.filters.start_date || '',
    end_date: props.filters.end_date || '',
    category: props.filters.category || '',
    payment_method: props.filters.payment_method || '',
    search: props.filters.search || '',
});

const applyFilters = () => {
    router.get(route('expenses.index'), filterForm.value, {
        preserveState: true,
        replace: true,
    });
};

const resetFilters = () => {
    filterForm.value = {
        start_date: '',
        end_date: '',
        category: '',
        payment_method: '',
        search: '',
    };
    applyFilters();
};

// Modal State (Create / Edit)
const isModalOpen = ref(false);
const editingExpense = ref<ExpenseItem | null>(null);

const voucherForm = useForm({
    expense_date: new Date().toISOString().split('T')[0],
    category: 'electricity',
    title: '',
    amount: '' as any,
    payment_method: 'cash',
    reference_no: '',
    vendor_recipient: '',
    status: 'paid',
    notes: '',
});

const openCreateModal = () => {
    editingExpense.value = null;
    voucherForm.reset();
    voucherForm.expense_date = new Date().toISOString().split('T')[0];
    voucherForm.category = 'electricity';
    voucherForm.payment_method = 'cash';
    voucherForm.status = 'paid';
    isModalOpen.value = true;
};

const openEditModal = (expense: ExpenseItem) => {
    editingExpense.value = expense;
    voucherForm.expense_date = expense.expense_date;
    voucherForm.category = expense.category;
    voucherForm.title = expense.title;
    voucherForm.amount = expense.amount;
    voucherForm.payment_method = expense.payment_method;
    voucherForm.reference_no = expense.reference_no || '';
    voucherForm.vendor_recipient = expense.vendor_recipient || '';
    voucherForm.status = expense.status;
    voucherForm.notes = expense.notes || '';
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    editingExpense.value = null;
};

const submitVoucher = () => {
    if (editingExpense.value) {
        voucherForm.put(route('expenses.update', editingExpense.value.id), {
            onSuccess: () => closeModal(),
        });
    } else {
        voucherForm.post(route('expenses.store'), {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteVoucher = (expense: ExpenseItem) => {
    if (confirm(`Are you sure you want to delete expense voucher ${expense.voucher_number}?`)) {
        router.delete(route('expenses.destroy', expense.id));
    }
};

const money = (val: number | string | null | undefined) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(val ?? 0));

const getCategoryColor = (catKey: string) => {
    const color = props.categories[catKey]?.color || 'slate';
    const map: Record<string, string> = {
        amber: 'bg-amber-100 text-amber-800 border-amber-200',
        orange: 'bg-orange-100 text-orange-800 border-orange-200',
        yellow: 'bg-yellow-100 text-yellow-800 border-yellow-200',
        blue: 'bg-blue-100 text-blue-800 border-blue-200',
        indigo: 'bg-indigo-100 text-indigo-800 border-indigo-200',
        purple: 'bg-purple-100 text-purple-800 border-purple-200',
        rose: 'bg-rose-100 text-rose-800 border-rose-200',
        cyan: 'bg-cyan-100 text-cyan-800 border-cyan-200',
        emerald: 'bg-emerald-100 text-emerald-800 border-emerald-200',
        slate: 'bg-slate-100 text-slate-800 border-slate-200',
    };
    return map[color] || map.slate;
};
</script>

<template>
    <Head title="Factory Operating Expenses (OpEx)" />
    <ErpLayout title="Factory Expenses">
        <PageHeader
            eyebrow="Accounts &amp; Finance"
            title="Factory Operating Expenses (OpEx)"
            subtitle="Electricity (DESCO), generator diesel, factory labor &amp; overtime, rent and facility operational expense ledger."
        >
            <template #actions>
                <a
                    :href="route('expenses.print', { start_date: filterForm.start_date, end_date: filterForm.end_date })"
                    target="_blank"
                    class="btn-secondary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50"
                >
                    <Printer class="h-4 w-4" />
                    <span>Print Monthly Statement</span>
                </a>
                <button
                    type="button"
                    class="btn-primary inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white shadow-sm"
                    @click="openCreateModal"
                >
                    <Plus class="h-4 w-4" />
                    <span>Log Expense Voucher</span>
                </button>
            </template>
        </PageHeader>

        <!-- KPI Metric Cards -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <StatCard
                label="Total Factory OpEx"
                :value="money(metrics.total_amount)"
                hint="Total non-material overheads"
                tone="default"
                :icon="Receipt"
            />
            <StatCard
                label="Power &amp; Energy"
                :value="money(metrics.energy_amount)"
                hint="Electricity, Diesel &amp; Gas"
                tone="warning"
                :icon="Zap"
            />
            <StatCard
                label="Labor &amp; Overtime"
                :value="money(metrics.labor_amount)"
                hint="Daily wages &amp; worker OT"
                tone="default"
                :icon="Users"
            />
            <StatCard
                label="Facility &amp; Rent"
                :value="money(metrics.facility_amount)"
                hint="Shed rent &amp; repairs"
                tone="default"
                :icon="Building2"
            />
            <StatCard
                label="Admin &amp; Logistics"
                :value="money(metrics.admin_logistics_amount)"
                hint="Transport, Canteen &amp; Office"
                tone="default"
                :icon="Truck"
            />
        </div>

        <!-- Expense Category Breakdown Bar -->
        <section v-if="categoryBreakdown.length > 0" class="mt-4 erp-card p-4 border border-slate-200">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                        Overhead Expense Distribution (Current Period)
                    </h3>
                    <p class="text-[11px] text-slate-500">Breakdown of factory operating costs by department category</p>
                </div>
                <span class="text-xs font-bold text-slate-700 font-mono">
                    {{ expenses.total }} Vouchers · {{ money(metrics.total_amount) }}
                </span>
            </div>

            <div class="flex h-3 w-full overflow-hidden rounded-full bg-slate-100">
                <div
                    v-for="cat in categoryBreakdown"
                    :key="cat.key"
                    :style="{ width: `${cat.percentage}%` }"
                    :class="{
                        'bg-amber-500': cat.color === 'amber',
                        'bg-orange-500': cat.color === 'orange',
                        'bg-yellow-500': cat.color === 'yellow',
                        'bg-blue-500': cat.color === 'blue',
                        'bg-indigo-500': cat.color === 'indigo',
                        'bg-purple-500': cat.color === 'purple',
                        'bg-rose-500': cat.color === 'rose',
                        'bg-cyan-500': cat.color === 'cyan',
                        'bg-emerald-500': cat.color === 'emerald',
                        'bg-slate-400': cat.color === 'slate',
                    }"
                    :title="`${cat.label}: ${money(cat.amount)} (${cat.percentage}%)`"
                />
            </div>

            <!-- Chips -->
            <div class="mt-3 flex flex-wrap gap-2 text-xs">
                <div
                    v-for="cat in categoryBreakdown.slice(0, 7)"
                    :key="cat.key"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-slate-700 shadow-2xs"
                >
                    <span
                        class="h-2 w-2 rounded-full"
                        :class="{
                            'bg-amber-500': cat.color === 'amber',
                            'bg-orange-500': cat.color === 'orange',
                            'bg-yellow-500': cat.color === 'yellow',
                            'bg-blue-500': cat.color === 'blue',
                            'bg-indigo-500': cat.color === 'indigo',
                            'bg-purple-500': cat.color === 'purple',
                            'bg-rose-500': cat.color === 'rose',
                            'bg-cyan-500': cat.color === 'cyan',
                            'bg-emerald-500': cat.color === 'emerald',
                            'bg-slate-400': cat.color === 'slate',
                        }"
                    />
                    <span class="font-medium text-slate-800">{{ cat.label }}:</span>
                    <span class="font-bold font-mono">{{ money(cat.amount) }}</span>
                    <span class="text-[10px] text-slate-400">({{ cat.percentage }}%)</span>
                </div>
            </div>
        </section>

        <!-- Filter Toolbar -->
        <section class="mt-4 erp-card p-4 border border-slate-200 bg-slate-50/60">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">From Date</label>
                    <input
                        v-model="filterForm.start_date"
                        type="date"
                        class="block w-full erp-input text-xs"
                        @change="applyFilters"
                    />
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">To Date</label>
                    <input
                        v-model="filterForm.end_date"
                        type="date"
                        class="block w-full erp-input text-xs"
                        @change="applyFilters"
                    />
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Category</label>
                    <select
                        v-model="filterForm.category"
                        class="block w-full erp-input text-xs"
                        @change="applyFilters"
                    >
                        <option value="">All Categories</option>
                        <option v-for="(cat, key) in categories" :key="key" :value="key">
                            {{ cat.label }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Payment Method</label>
                    <select
                        v-model="filterForm.payment_method"
                        class="block w-full erp-input text-xs"
                        @change="applyFilters"
                    >
                        <option value="">All Payment Methods</option>
                        <option value="cash">Cash Voucher</option>
                        <option value="bank_transfer">Bank Transfer / BEFTN</option>
                        <option value="cheque">Cheque</option>
                        <option value="mobile_banking">Mobile Banking (bKash/Nagad)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Search</label>
                    <div class="relative">
                        <input
                            v-model="filterForm.search"
                            type="text"
                            placeholder="Voucher #, Payee, Ref..."
                            class="block w-full erp-input text-xs pl-7"
                            @keyup.enter="applyFilters"
                        />
                        <Search class="absolute left-2 top-2.5 h-3.5 w-3.5 text-slate-400" />
                    </div>
                </div>
            </div>
            <div class="mt-2.5 flex justify-end">
                <button
                    type="button"
                    class="text-[11px] font-semibold text-slate-500 hover:text-slate-800"
                    @click="resetFilters"
                >
                    Reset Filters
                </button>
            </div>
        </section>

        <!-- Expenses Table -->
        <section class="mt-4 erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Voucher #</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Title &amp; Recipient</th>
                            <th class="px-4 py-3">Payment / Ref</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="exp in expenses.data" :key="exp.id" class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ exp.voucher_number }}
                                <span v-if="exp.is_locked" class="ml-1 text-[10px] text-amber-600 font-sans font-bold">[Locked]</span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600 whitespace-nowrap">
                                {{ exp.expense_date }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold border"
                                    :class="getCategoryColor(exp.category)"
                                >
                                    {{ categories[exp.category]?.label || exp.category }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-bold text-slate-900">{{ exp.title }}</p>
                                <p v-if="exp.vendor_recipient" class="text-xs text-slate-500">
                                    Payee / Vendor: <span class="font-medium text-slate-700">{{ exp.vendor_recipient }}</span>
                                </p>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                                <span class="capitalize font-medium text-slate-800">{{ exp.payment_method.replace(/_/g, ' ') }}</span>
                                <span v-if="exp.reference_no" class="block text-[11px] text-slate-400 font-mono">
                                    Ref: {{ exp.reference_no }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap text-sm">
                                {{ money(exp.amount) }}
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span
                                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold"
                                    :class="exp.status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700'"
                                >
                                    {{ exp.status.toUpperCase() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <button
                                    v-if="!exp.is_locked"
                                    type="button"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                                    @click="openEditModal(exp)"
                                >
                                    <Edit3 class="h-3.5 w-3.5" />
                                    <span>Edit</span>
                                </button>
                                <button
                                    v-if="canDelete && !exp.is_locked"
                                    type="button"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 hover:text-rose-800 ml-1"
                                    @click="deleteVoucher(exp)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                    <span>Delete</span>
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!expenses.data.length">
                            <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-400">
                                No expense vouchers found for the selected dates and criteria. Click "Log Expense Voucher" to record new operational costs.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="border-t border-slate-100 p-4">
                <Pagination :links="expenses.links" />
            </div>
        </section>

        <!-- Log / Edit Expense Voucher Modal -->
        <div
            v-if="isModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
        >
            <div class="relative w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">
                            {{ editingExpense ? `Edit Expense Voucher: ${editingExpense.voucher_number}` : 'Log New Factory Operating Expense' }}
                        </h3>
                        <p class="text-xs text-slate-500">Record factory utility bills, diesel fuel, worker wages or facility expenses.</p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        @click="closeModal"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitVoucher" class="mt-4 space-y-4 text-xs">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Expense Date *</label>
                            <input
                                v-model="voucherForm.expense_date"
                                type="date"
                                required
                                class="block w-full erp-input text-xs"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Category *</label>
                            <select
                                v-model="voucherForm.category"
                                required
                                class="block w-full erp-input text-xs"
                            >
                                <option v-for="(cat, key) in categories" :key="key" :value="key">
                                    {{ cat.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Expense Title / Description *</label>
                        <input
                            v-model="voucherForm.title"
                            type="text"
                            required
                            placeholder="e.g. DESCO Factory Meter Bill (Oct 2026)"
                            class="block w-full erp-input text-xs"
                        />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Amount ($ / ৳) *</label>
                            <input
                                v-model.number="voucherForm.amount"
                                type="number"
                                step="0.01"
                                min="0.01"
                                required
                                placeholder="0.00"
                                class="block w-full erp-input text-xs font-mono font-bold"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Payment Method *</label>
                            <select
                                v-model="voucherForm.payment_method"
                                required
                                class="block w-full erp-input text-xs"
                            >
                                <option value="cash">Cash Voucher</option>
                                <option value="bank_transfer">Bank Transfer / BEFTN</option>
                                <option value="cheque">Cheque</option>
                                <option value="mobile_banking">Mobile Banking (bKash/Nagad)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Vendor / Payee Recipient</label>
                            <input
                                v-model="voucherForm.vendor_recipient"
                                type="text"
                                placeholder="e.g. DESCO / Padma Filling / Worker Cash"
                                class="block w-full erp-input text-xs"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Bill / Cheque / Voucher Ref #</label>
                            <input
                                v-model="voucherForm.reference_no"
                                type="text"
                                placeholder="e.g. Bill # 981240 / Chq # 02145"
                                class="block w-full erp-input text-xs font-mono"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Notes / Additional Remarks</label>
                        <textarea
                            v-model="voucherForm.notes"
                            rows="2"
                            placeholder="Optional notes or details about this voucher..."
                            class="block w-full erp-input text-xs"
                        />
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                        <button
                            type="button"
                            class="btn-secondary px-4 py-2 text-xs font-semibold text-slate-700"
                            @click="closeModal"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="voucherForm.processing"
                            class="btn-primary px-5 py-2 text-xs font-bold text-white shadow-sm disabled:opacity-50"
                        >
                            {{ editingExpense ? 'Save Voucher Changes' : 'Submit Expense Voucher' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </ErpLayout>
</template>
