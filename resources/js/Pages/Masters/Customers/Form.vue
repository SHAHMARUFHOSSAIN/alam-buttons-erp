<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{ customer: any | null; marketingUsers: any[] }>();
const editing = computed(() => !!props.customer);

const form = useForm({
    buyer_code: props.customer?.buyer_code ?? '',
    company_name: props.customer?.company_name ?? '',
    contact_person: props.customer?.contact_person ?? '',
    phone: props.customer?.phone ?? '',
    email: props.customer?.email ?? '',
    billing_address: props.customer?.billing_address ?? '',
    delivery_address: props.customer?.delivery_address ?? '',
    credit_limit: props.customer?.credit_limit ?? 0,
    credit_days: props.customer?.credit_days ?? 30,
    grace_period_days: props.customer?.grace_period_days ?? 0,
    currency: props.customer?.currency ?? 'USD',
    marketing_user_id: props.customer?.marketing_user_id ?? null,
    is_active: props.customer?.is_active ?? true,
});

const submit = () => {
    if (editing.value) {
        form.put(route('customers.update', props.customer.id));
    } else {
        form.post(route('customers.store'));
    }
};

const inputClass = 'mt-1 block w-full erp-input text-sm';
</script>

<template>
    <Head :title="editing ? 'Edit Customer' : 'New Customer'" />
    <ErpLayout :title="editing ? 'Edit Customer' : 'New Customer'">
        <PageHeader :title="editing ? 'Edit Customer' : 'New Customer'" subtitle="Buyer master, credit policy and delivery addresses." />

        <form class="space-y-6" @submit.prevent="submit">
            <section class="erp-card p-5">
                <h2 class="mb-4 text-sm font-semibold text-slate-800">Identity</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-medium text-slate-600">Buyer Code *</label>
                        <input v-model="form.buyer_code" :class="inputClass" placeholder="BUY-001" />
                        <p v-if="form.errors.buyer_code" class="mt-1 text-xs text-rose-600">{{ form.errors.buyer_code }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Company Name *</label>
                        <input v-model="form.company_name" :class="inputClass" />
                        <p v-if="form.errors.company_name" class="mt-1 text-xs text-rose-600">{{ form.errors.company_name }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Contact Person</label>
                        <input v-model="form.contact_person" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Phone</label>
                        <input v-model="form.phone" :class="inputClass" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-slate-600">Email</label>
                        <input v-model="form.email" type="email" :class="inputClass" />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                    </div>
                </div>
            </section>

            <section class="erp-card p-5">
                <h2 class="mb-4 text-sm font-semibold text-slate-800">Addresses</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-medium text-slate-600">Billing Address</label>
                        <textarea v-model="form.billing_address" rows="3" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Delivery Address</label>
                        <textarea v-model="form.delivery_address" rows="3" :class="inputClass" />
                    </div>
                </div>
            </section>

            <section class="erp-card p-5">
                <h2 class="mb-4 text-sm font-semibold text-slate-800">Credit Policy</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="text-xs font-medium text-slate-600">Credit Limit *</label>
                        <input v-model="form.credit_limit" type="number" step="0.01" min="0" :class="inputClass" />
                        <p v-if="form.errors.credit_limit" class="mt-1 text-xs text-rose-600">{{ form.errors.credit_limit }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Credit Days *</label>
                        <input v-model="form.credit_days" type="number" min="0" max="365" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Grace Period (days) *</label>
                        <input v-model="form.grace_period_days" type="number" min="0" max="365" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Currency</label>
                        <input v-model="form.currency" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Marketing Owner</label>
                        <select v-model="form.marketing_user_id" :class="inputClass">
                            <option :value="null">— None —</option>
                            <option v-for="user in marketingUsers" :key="user.id" :value="user.id">{{ user.name }}</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-slate-900" /> Active
                        </label>
                    </div>
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button type="submit" :disabled="form.processing" class="btn-primary px-4 py-2 text-sm font-medium text-white disabled:opacity-50">
                    {{ editing ? 'Save Changes' : 'Create Customer' }}
                </button>
                <Link :href="route('customers.index')" class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700">Cancel</Link>
            </div>
        </form>
    </ErpLayout>
</template>
