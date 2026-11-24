<script setup lang="ts">
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{ customers: any[]; openInvoices: any[] }>();

const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    customer_id: null as number | null,
    payment_date: today,
    amount: 0,
    currency: 'USD',
    method: 'bank_transfer',
    reference_number: '',
    notes: '',
    invoice_ids: [] as number[],
});

const customerInvoices = computed(() => props.openInvoices.filter((invoice) => invoice.customer_id === form.customer_id));
const selectedOutstanding = computed(() => customerInvoices.value
    .filter((invoice) => form.invoice_ids.includes(invoice.id))
    .reduce((sum, invoice) => sum + Number(invoice.outstanding_amount), 0));

const onCustomerChange = () => {
    const customer = props.customers.find((item) => item.id === form.customer_id);
    if (customer) form.currency = customer.currency ?? 'USD';
    form.invoice_ids = [];
};

const toggleInvoice = (id: number) => {
    if (form.invoice_ids.includes(id)) {
        form.invoice_ids = form.invoice_ids.filter((value) => value !== id);
    } else {
        form.invoice_ids.push(id);
    }
};

watch(selectedOutstanding, (outstanding) => {
    if (outstanding > 0 && Number(form.amount) === 0) form.amount = outstanding;
});

const submit = () => form.post(route('payments.store'));
const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const inputClass = 'mt-1 block w-full erp-input text-sm';
</script>

<template>
    <Head title="Record Payment" />
    <ErpLayout title="Record Payment">
        <PageHeader title="Record Customer Payment" subtitle="Allocate a receipt to one or more open invoices." />
        <form class="space-y-6" @submit.prevent="submit">
            <section class="erp-card p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <label class="text-xs font-medium text-slate-600">Customer *</label>
                        <select v-model="form.customer_id" :class="inputClass" @change="onCustomerChange">
                            <option :value="null">— Select buyer —</option>
                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.company_name }} ({{ customer.buyer_code }})</option>
                        </select>
                        <p v-if="form.errors.customer_id" class="mt-1 text-xs text-rose-600">{{ form.errors.customer_id }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Payment Date *</label>
                        <input v-model="form.payment_date" type="date" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Amount *</label>
                        <input v-model="form.amount" type="number" step="0.01" min="0.01" :class="inputClass" />
                        <p v-if="form.errors.amount" class="mt-1 text-xs text-rose-600">{{ form.errors.amount }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Currency</label>
                        <input v-model="form.currency" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Method *</label>
                        <select v-model="form.method" :class="inputClass">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank transfer</option>
                            <option value="cheque">Cheque</option>
                            <option value="lc">LC</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Reference / TXN</label>
                        <input v-model="form.reference_number" :class="inputClass" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-slate-600">Notes</label>
                        <input v-model="form.notes" :class="inputClass" />
                    </div>
                </div>
            </section>

            <section class="erp-card">
                <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-800">Open Invoices</h2></div>
                <div class="divide-y divide-slate-100">
                    <label v-for="invoice in customerInvoices" :key="invoice.id" class="flex cursor-pointer items-center justify-between px-4 py-3 hover:bg-slate-50">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" :checked="form.invoice_ids.includes(invoice.id)" class="rounded border-slate-300 text-slate-900" @change="toggleInvoice(invoice.id)" />
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ invoice.invoice_number }}</p>
                                <p class="text-xs text-slate-500">Due {{ invoice.due_date }}</p>
                            </div>
                        </div>
                        <div class="text-right text-sm">
                            <p class="font-medium text-rose-600">{{ money(invoice.outstanding_amount) }}</p>
                            <p class="text-[11px] text-slate-400">of {{ money(invoice.total_amount) }}</p>
                        </div>
                    </label>
                    <p v-if="!customerInvoices.length" class="px-4 py-8 text-center text-sm text-slate-400">
                        {{ form.customer_id ? 'No open invoices for this customer.' : 'Select a customer to see open invoices.' }}
                    </p>
                </div>
                <div v-if="form.customer_id" class="flex justify-between border-t border-slate-100 px-4 py-3 text-sm">
                    <span class="text-slate-500">Selected outstanding</span>
                    <span class="font-semibold text-slate-800">{{ money(selectedOutstanding) }}</span>
                </div>
            </section>

            <p class="text-xs text-slate-400">Leave all invoices unchecked to let the system allocate the receipt oldest-first automatically.</p>

            <div class="flex items-center gap-2">
                <button type="submit" :disabled="form.processing" class="btn-primary px-4 py-2 text-sm font-medium text-white disabled:opacity-50">Record Payment</button>
                <Link :href="route('payments.index')" class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700">Cancel</Link>
            </div>
        </form>
    </ErpLayout>
</template>
