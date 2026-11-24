<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowLeftRight, CircleDollarSign, Plus, Star } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{
    currencies: Array<any>;
    rates: Array<any>;
    baseCurrency: string;
}>();

const currencyForm = useForm({
    code: '',
    name: '',
    symbol: '',
    decimal_places: 2,
    is_active: true,
});

const rateForm = useForm({
    currency_id: null as number | null,
    rate_date: new Date().toISOString().slice(0, 10),
    rate: 1,
    note: '',
});

const showCurrency = ref(false);
const showRate = ref(false);

const addCurrency = () => {
    currencyForm.post(route('accounts.currencies.store'), {
        preserveScroll: true,
        onSuccess: () => { currencyForm.reset(); showCurrency.value = false; },
    });
};

const addRate = () => {
    rateForm.post(route('accounts.rates.store'), {
        preserveScroll: true,
        onSuccess: () => { rateForm.reset('note'); showRate.value = false; },
    });
};

const toggleActive = (currency: any) => {
    router.put(route('accounts.currencies.update', currency.id), {
        name: currency.name,
        symbol: currency.symbol,
        decimal_places: currency.decimal_places,
        is_active: !currency.is_active,
    }, { preserveScroll: true });
};

const setBase = (currency: any) => {
    if (confirm(`Make ${currency.code} the base reporting currency?`)) {
        router.post(route('accounts.currencies.base', currency.id), {}, { preserveScroll: true });
    }
};

const remove = (currency: any) => {
    if (confirm(`Remove currency ${currency.code}?`)) {
        router.delete(route('accounts.currencies.destroy', currency.id), { preserveScroll: true });
    }
};

const money = (value: number) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 6 }).format(value || 0);
</script>

<template>
    <Head title="Currencies" />
    <ErpLayout title="Currencies">
        <PageHeader
            eyebrow="Accounts · Multi-currency"
            title="Currencies & Exchange Rates"
            :subtitle="`All vouchers are converted to the base currency (${baseCurrency}) for reporting. Non-base amounts keep their original currency and rate.`"
        >
            <template #actions>
                <button class="btn-secondary px-3.5 py-2 text-sm" @click="showRate = !showRate"><ArrowLeftRight class="h-4 w-4" /> New Rate</button>
                <button class="btn-primary px-3.5 py-2 text-sm" @click="showCurrency = !showCurrency"><Plus class="h-4 w-4" /> New Currency</button>
            </template>
        </PageHeader>

        <div v-if="showCurrency" class="erp-panel mb-4 p-5">
            <h2 class="text-sm font-semibold text-slate-800">Add currency</h2>
            <form class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-5" @submit.prevent="addCurrency">
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Code</label><input v-model="currencyForm.code" class="erp-input w-full text-sm" placeholder="AED" required /></div>
                <div class="sm:col-span-2"><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Name</label><input v-model="currencyForm.name" class="erp-input w-full text-sm" required /></div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Symbol</label><input v-model="currencyForm.symbol" class="erp-input w-full text-sm" /></div>
                <div class="flex items-end"><button class="btn-primary w-full px-3.5 py-2 text-sm" :disabled="currencyForm.processing">Save</button></div>
                <p v-if="currencyForm.errors.code" class="text-xs text-rose-600 sm:col-span-5">{{ currencyForm.errors.code }}</p>
            </form>
        </div>

        <div v-if="showRate" class="erp-panel mb-4 p-5">
            <h2 class="text-sm font-semibold text-slate-800">Add / update exchange rate</h2>
            <p class="mt-0.5 text-xs text-slate-400">Rate = value of 1 unit of foreign currency in {{ baseCurrency }}.</p>
            <form class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-5" @submit.prevent="addRate">
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Currency</label>
                    <select v-model.number="rateForm.currency_id" class="erp-input w-full text-sm" required>
                        <option :value="null" disabled>Select</option>
                        <option v-for="currency in currencies.filter(c => !c.is_base)" :key="currency.id" :value="currency.id">{{ currency.code }}</option>
                    </select>
                </div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Date</label><input v-model="rateForm.rate_date" type="date" class="erp-input w-full text-sm" required /></div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Rate</label><input v-model.number="rateForm.rate" type="number" step="0.00000001" class="erp-input w-full text-sm" required /></div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Note</label><input v-model="rateForm.note" class="erp-input w-full text-sm" /></div>
                <div class="flex items-end"><button class="btn-primary w-full px-3.5 py-2 text-sm" :disabled="rateForm.processing">Save rate</button></div>
                <p v-if="rateForm.errors.rate" class="text-xs text-rose-600 sm:col-span-5">{{ rateForm.errors.rate }}</p>
            </form>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.1fr_1fr]">
            <div class="erp-panel">
                <div class="erp-panel-header"><h2 class="text-sm font-semibold text-slate-800">Currencies</h2></div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <tr><th class="px-4 py-3">Code</th><th class="px-4 py-3">Name</th><th class="px-4 py-3 text-right">Latest rate</th><th class="px-4 py-3 text-right">Actions</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="currency in currencies" :key="currency.id" class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 font-bold text-slate-800"><CircleDollarSign class="h-4 w-4 text-slate-400" /> {{ currency.code }}</span>
                                    <span v-if="currency.is_base" class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">Base</span>
                                    <span v-if="!currency.is_active" class="ml-1 erp-chip text-rose-500">Inactive</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ currency.name }}</td>
                                <td class="px-4 py-3 text-right font-medium tabular-nums text-slate-700">{{ currency.is_base ? '1.0000' : money(currency.latest_rate) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button v-if="!currency.is_base" class="rounded-lg p-1.5 text-slate-400 hover:bg-amber-50 hover:text-amber-600" title="Set as base" @click="setBase(currency)"><Star class="h-3.5 w-3.5" /></button>
                                    <button class="ml-1 text-[11px] font-semibold text-slate-500 hover:text-slate-800" @click="toggleActive(currency)">{{ currency.is_active ? 'Disable' : 'Enable' }}</button>
                                    <button v-if="!currency.is_base" class="ml-2 text-[11px] font-semibold text-rose-500 hover:text-rose-700" @click="remove(currency)">Delete</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="erp-panel">
                <div class="erp-panel-header"><h2 class="text-sm font-semibold text-slate-800">Rate history</h2></div>
                <div class="max-h-[480px] overflow-y-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="sticky top-0 bg-slate-50/95 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400 backdrop-blur">
                            <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Currency</th><th class="px-4 py-3 text-right">Rate</th><th class="px-4 py-3">By</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="rate in rates" :key="rate.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 text-slate-600">{{ rate.rate_date }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-800">{{ rate.currency_code }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ money(rate.rate) }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-400">{{ rate.created_by ?? '—' }}</td>
                            </tr>
                            <tr v-if="!rates.length"><td colspan="4" class="px-4 py-10 text-center text-sm text-slate-400">No rates recorded yet.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
