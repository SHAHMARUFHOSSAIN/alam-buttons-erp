<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import { Plus, Trash2, ArrowLeft, Save, ShoppingCart, Calculator } from 'lucide-vue-next';

interface Supplier {
    id: number;
    company_name: string;
    code: string;
    payment_terms?: string;
}

interface Material {
    id: number;
    code: string;
    name: string;
    uom?: string;
    unit_of_measure?: string;
    standard_cost: number;
}

interface Account {
    id: number;
    code: string;
    name: string;
    type: string;
    subtype?: string;
}

interface Currency {
    code: string;
    name: string;
    symbol: string;
    is_base: boolean;
}

const props = defineProps<{
    suppliers: Supplier[];
    materials: Material[];
    accounts: Account[];
    currencies: Currency[];
    categories: Record<string, string>;
    baseCurrency: string;
    defaultDate: string;
    defaultDueDate: string;
}>();

const form = useForm({
    supplier_id: props.suppliers[0]?.id ?? '',
    bill_date: props.defaultDate,
    due_date: props.defaultDueDate,
    supplier_invoice_no: '',
    category: 'raw_material',
    currency: props.baseCurrency,
    tax_amount: 0,
    discount_amount: 0,
    notes: '',
    items: [
        {
            material_id: '' as string | number,
            account_id: '' as string | number,
            description: '',
            quantity: 1,
            unit: 'kg',
            unit_price: 0,
            line_total: 0,
        },
    ],
});

const onSupplierChange = () => {
    const sup = props.suppliers.find((s) => s.id === Number(form.supplier_id));
    if (!sup) return;

    // Check payment terms
    if (sup.payment_terms) {
        const match = sup.payment_terms.match(/\d+/);
        if (match) {
            const days = parseInt(match[0], 10);
            const date = new Date(form.bill_date || Date.now());
            date.setDate(date.getDate() + days);
            form.due_date = date.toISOString().split('T')[0];
        }
    }
};

const onMaterialSelect = (index: number) => {
    const item = form.items[index];
    if (!item.material_id) return;

    const mat = props.materials.find((m) => m.id === Number(item.material_id));
    if (mat) {
        if (!item.description) {
            item.description = `${mat.name} (${mat.code})`;
        }
        item.unit = mat.uom || mat.unit_of_measure || 'kg';
        item.unit_price = Number(mat.standard_cost) || 0;
        recalculateLine(index);
    }
};

const recalculateLine = (index: number) => {
    const item = form.items[index];
    const qty = Number(item.quantity) || 0;
    const price = Number(item.unit_price) || 0;
    item.line_total = Math.round(qty * price * 100) / 100;
};

const addLine = () => {
    form.items.push({
        material_id: '',
        account_id: '',
        description: '',
        quantity: 1,
        unit: 'kg',
        unit_price: 0,
        line_total: 0,
    });
};

const removeLine = (index: number) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const subtotal = computed(() => {
    return form.items.reduce((sum, item) => sum + (Number(item.line_total) || 0), 0);
});

const grandTotal = computed(() => {
    const sub = subtotal.value;
    const tax = Number(form.tax_amount) || 0;
    const disc = Number(form.discount_amount) || 0;
    return Math.max(0, Math.round((sub + tax - disc) * 100) / 100);
});

const submit = () => {
    form.post(route('supplier-bills.store'));
};
</script>

<template>
    <Head title="Create Supplier Bill" />

    <ErpLayout title="New Supplier Bill">
        <PageHeader
            title="Create Supplier Bill / Vendor Invoice"
            subtitle="Record vendor invoices for raw materials, chemicals, or services. Auto-posts to Accounts Payable and inventory/expense."
        >
            <template #actions>
                <Link
                    :href="route('supplier-bills.index')"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Back to Bills
                </Link>
            </template>
        </PageHeader>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Header Information Card -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <h3 class="text-sm font-semibold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                    <ShoppingCart class="h-4 w-4 text-emerald-600" />
                    Bill Header & Supplier
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">
                            Supplier / Vendor <span class="text-rose-500">*</span>
                        </label>
                        <select
                            v-model="form.supplier_id"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            @change="onSupplierChange"
                            required
                        >
                            <option value="" disabled>Select supplier</option>
                            <option v-for="s in suppliers" :key="s.id" :value="s.id">
                                {{ s.company_name }} ({{ s.code }})
                            </option>
                        </select>
                        <p v-if="form.errors.supplier_id" class="text-[11px] text-rose-600 mt-1">
                            {{ form.errors.supplier_id }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">
                            Category <span class="text-rose-500">*</span>
                        </label>
                        <select
                            v-model="form.category"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            required
                        >
                            <option v-for="(label, key) in categories" :key="key" :value="key">
                                {{ label }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">
                            Supplier Invoice / Memo #
                        </label>
                        <input
                            v-model="form.supplier_invoice_no"
                            type="text"
                            placeholder="e.g. INV-98421"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                        />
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
                                {{ c.code }} - {{ c.name }} ({{ c.symbol }})
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">
                            Bill Date <span class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="form.bill_date"
                            type="date"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            required
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">
                            Payment Due Date <span class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="form.due_date"
                            type="date"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                            required
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-700 mb-1">
                            Remarks / Memo Notes
                        </label>
                        <input
                            v-model="form.notes"
                            type="text"
                            placeholder="Delivery notes, PO reference, batch details..."
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                        />
                    </div>
                </div>
            </div>

            <!-- Line Items Table Card -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
                    <h3 class="text-sm font-semibold text-slate-900 flex items-center gap-2">
                        <Calculator class="h-4 w-4 text-emerald-600" />
                        Purchased Items & Expense Account Allocation
                    </h3>
                    <button
                        type="button"
                        @click="addLine"
                        class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        Add Line
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50/75 text-left font-semibold text-slate-500 uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="px-3 py-2.5 w-1/4">Material / Item</th>
                                <th class="px-3 py-2.5 w-1/5">Account Allocation</th>
                                <th class="px-3 py-2.5">Description</th>
                                <th class="px-3 py-2.5 w-24">Qty</th>
                                <th class="px-3 py-2.5 w-20">Unit</th>
                                <th class="px-3 py-2.5 w-28 text-right">Unit Price</th>
                                <th class="px-3 py-2.5 w-28 text-right">Total</th>
                                <th class="px-2 py-2.5 w-10"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-slate-50/50">
                                <td class="px-3 py-2">
                                    <select
                                        v-model="item.material_id"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs focus:border-emerald-500"
                                        @change="onMaterialSelect(index)"
                                    >
                                        <option value="">-- Custom / Non-stock --</option>
                                        <option v-for="m in materials" :key="m.id" :value="m.id">
                                            {{ m.name }} ({{ m.code }})
                                        </option>
                                    </select>
                                </td>

                                <td class="px-3 py-2">
                                    <select
                                        v-model="item.account_id"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs focus:border-emerald-500"
                                    >
                                        <option value="">Default (1200 Inventory Raw)</option>
                                        <option v-for="a in accounts" :key="a.id" :value="a.id">
                                            {{ a.code }} - {{ a.name }}
                                        </option>
                                    </select>
                                </td>

                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.description"
                                        type="text"
                                        placeholder="Item description"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs focus:border-emerald-500"
                                        required
                                    />
                                </td>

                                <td class="px-3 py-2">
                                    <input
                                        v-model.number="item.quantity"
                                        type="number"
                                        step="0.001"
                                        min="0.001"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs focus:border-emerald-500 text-right"
                                        @input="recalculateLine(index)"
                                        required
                                    />
                                </td>

                                <td class="px-3 py-2">
                                    <input
                                        v-model="item.unit"
                                        type="text"
                                        placeholder="kg"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs focus:border-emerald-500"
                                        required
                                    />
                                </td>

                                <td class="px-3 py-2">
                                    <input
                                        v-model.number="item.unit_price"
                                        type="number"
                                        step="0.0001"
                                        min="0"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs focus:border-emerald-500 text-right font-mono"
                                        @input="recalculateLine(index)"
                                        required
                                    />
                                </td>

                                <td class="px-3 py-2 text-right font-medium text-slate-900 font-mono">
                                    {{ Number(item.line_total).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}
                                </td>

                                <td class="px-2 py-2 text-center">
                                    <button
                                        type="button"
                                        @click="removeLine(index)"
                                        class="text-slate-400 hover:text-rose-600 transition p-1"
                                        :disabled="form.items.length === 1"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Totals Calculation Block -->
                <div class="mt-6 flex justify-end">
                    <div class="w-full sm:w-80 space-y-2 bg-slate-50/80 rounded-xl p-4 border border-slate-200/80 text-xs">
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal:</span>
                            <span class="font-mono font-medium text-slate-900">
                                {{ subtotal.toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ form.currency }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-slate-600">
                            <span>Tax / VAT (+):</span>
                            <input
                                v-model.number="form.tax_amount"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-28 rounded border border-slate-300 px-2 py-1 text-xs text-right font-mono focus:border-emerald-500"
                            />
                        </div>

                        <div class="flex items-center justify-between gap-2 text-slate-600">
                            <span>Discount (-):</span>
                            <input
                                v-model.number="form.discount_amount"
                                type="number"
                                step="0.01"
                                min="0"
                                class="w-28 rounded border border-slate-300 px-2 py-1 text-xs text-right font-mono focus:border-emerald-500"
                            />
                        </div>

                        <div class="pt-2 border-t border-slate-200 flex justify-between font-bold text-slate-900 text-sm">
                            <span>Total Payable:</span>
                            <span class="text-emerald-700 font-mono">
                                {{ grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2 }) }} {{ form.currency }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center justify-end gap-3">
                <Link
                    :href="route('supplier-bills.index')"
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
                    {{ form.processing ? 'Saving & Posting...' : 'Save & Post Supplier Bill' }}
                </button>
            </div>
        </form>
    </ErpLayout>
</template>
