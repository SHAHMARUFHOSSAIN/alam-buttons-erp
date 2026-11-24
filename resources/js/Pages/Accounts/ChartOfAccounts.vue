<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ListTree, Pencil, Plus, Search, Trash2, X } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{
    accounts: any[];
    currencies: Array<{ code: string; name: string }>;
    mappings: Array<{ key: string; account_id: number | null; account: any }>;
    types: string[];
    stats: { total: number; postable: number; groups: number };
}>();

const search = ref('');
const typeFilter = ref('');
const showForm = ref(false);
const editing = ref<any>(null);

const form = useForm({
    code: '',
    name: '',
    type: 'asset',
    subtype: '',
    parent_id: null as number | null,
    is_group: false,
    normal_balance: 'debit',
    currency_code: '',
    opening_balance: 0,
    opening_balance_type: 'debit',
    description: '',
    is_active: true,
});

const filtered = computed(() =>
    props.accounts.filter((account) => {
        const matchesType = !typeFilter.value || account.type === typeFilter.value;
        const term = search.value.toLowerCase();
        const matchesTerm = !term || account.code.toLowerCase().includes(term) || account.name.toLowerCase().includes(term);
        return matchesType && matchesTerm;
    }),
);

const typeLabels: Record<string, string> = { asset: 'Asset', liability: 'Liability', equity: 'Equity', income: 'Income', expense: 'Expense' };

const typeTone = (type: string) => {
    switch (type) {
        case 'asset': return 'bg-sky-50 text-sky-700 ring-sky-200';
        case 'liability': return 'bg-rose-50 text-rose-700 ring-rose-200';
        case 'equity': return 'bg-violet-50 text-violet-700 ring-violet-200';
        case 'income': return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
        default: return 'bg-amber-50 text-amber-700 ring-amber-200';
    }
};

const resetForm = () => {
    form.reset();
    form.clearErrors();
    form.type = 'asset';
    form.is_group = false;
    form.normal_balance = 'debit';
    form.is_active = true;
    form.opening_balance = 0;
    form.parent_id = null;
};

const openCreate = () => {
    editing.value = null;
    resetForm();
    showForm.value = true;
};

const openEdit = (account: any) => {
    editing.value = account;
    form.clearErrors();
    form.code = account.code;
    form.name = account.name;
    form.type = account.type;
    form.subtype = account.subtype ?? '';
    form.parent_id = account.parent_id;
    form.is_group = account.is_group;
    form.normal_balance = account.normal_balance;
    form.currency_code = account.currency_code ?? '';
    form.opening_balance = account.opening_balance;
    form.opening_balance_type = account.opening_balance_type;
    form.description = account.description ?? '';
    form.is_active = account.is_active;
    showForm.value = true;
};

watch(() => form.type, (type) => {
    form.normal_balance = ['asset', 'expense'].includes(type) ? 'debit' : 'credit';
});

const save = () => {
    const options = { preserveScroll: true, onSuccess: () => { showForm.value = false; editing.value = null; resetForm(); } };

    if (editing.value) {
        form.put(route('accounts.chart.update', editing.value.id), options);
    } else {
        form.post(route('accounts.chart.store'), options);
    }
};

const destroy = (account: any) => {
    if (confirm(`Delete account ${account.code} · ${account.name}?`)) {
        router.delete(route('accounts.chart.destroy', account.id), { preserveScroll: true });
    }
};

const saveMapping = (key: string, accountId: string) => {
    router.post(route('accounts.mappings.update', key), { account_id: accountId || null }, { preserveScroll: true });
};

const mappingAccountId = (key: string) => {
    const mapping = props.mappings.find((m) => m.key === key);
    return mapping?.account_id ?? '';
};
</script>

<template>
    <Head title="Chart of Accounts" />
    <ErpLayout title="Chart of Accounts">
        <PageHeader
            eyebrow="Accounts · Configuration"
            title="Chart of Accounts"
            subtitle="Your complete account tree and the posting rules that connect modules to the ledger."
        >
            <template #actions>
                <button class="btn-primary px-3.5 py-2 text-sm" @click="openCreate">
                    <Plus class="h-4 w-4" /> New Account
                </button>
            </template>
        </PageHeader>

        <div class="grid grid-cols-3 gap-3">
            <div class="erp-card p-4"><p class="text-[10px] uppercase tracking-wide text-slate-400">Total accounts</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ stats.total }}</p></div>
            <div class="erp-card p-4"><p class="text-[10px] uppercase tracking-wide text-slate-400">Posting accounts</p><p class="mt-1 text-2xl font-bold text-emerald-600">{{ stats.postable }}</p></div>
            <div class="erp-card p-4"><p class="text-[10px] uppercase tracking-wide text-slate-400">Groups</p><p class="mt-1 text-2xl font-bold text-violet-600">{{ stats.groups }}</p></div>
        </div>

        <div v-if="showForm" class="erp-panel mt-5 p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-800">{{ editing ? `Edit ${editing.code}` : 'New account' }}</h2>
                <button class="rounded-lg p-1 text-slate-400 hover:bg-slate-100" @click="showForm = false"><X class="h-4 w-4" /></button>
            </div>
            <form class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="save">
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Code</label><input v-model="form.code" class="erp-input w-full text-sm" required /><p v-if="form.errors.code" class="text-xs text-rose-600">{{ form.errors.code }}</p></div>
                <div class="sm:col-span-2"><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Name</label><input v-model="form.name" class="erp-input w-full text-sm" required /></div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Type</label><select v-model="form.type" class="erp-input w-full text-sm"><option v-for="type in types" :key="type" :value="type">{{ typeLabels[type] }}</option></select></div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Subtype</label><input v-model="form.subtype" class="erp-input w-full text-sm" placeholder="optional" /></div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Parent</label>
                    <select v-model.number="form.parent_id" class="erp-input w-full text-sm"><option :value="null">— none —</option><option v-for="account in accounts.filter(a => a.is_group)" :key="account.id" :value="account.id">{{ account.code }} · {{ account.name }}</option></select>
                </div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Normal balance</label><select v-model="form.normal_balance" class="erp-input w-full text-sm"><option value="debit">Debit</option><option value="credit">Credit</option></select></div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Currency</label><select v-model="form.currency_code" class="erp-input w-full text-sm"><option value="">Base / any</option><option v-for="currency in currencies" :key="currency.code" :value="currency.code">{{ currency.code }}</option></select></div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Opening balance</label><input v-model.number="form.opening_balance" type="number" step="0.01" class="erp-input w-full text-sm" /></div>
                <div><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Opening side</label><select v-model="form.opening_balance_type" class="erp-input w-full text-sm"><option value="debit">Debit</option><option value="credit">Credit</option></select></div>
                <div class="sm:col-span-2"><label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Description</label><input v-model="form.description" class="erp-input w-full text-sm" /></div>
                <label class="flex items-center gap-2 text-sm text-slate-600"><input v-model="form.is_group" type="checkbox" class="rounded border-slate-300 text-brand-600" /> Group account</label>
                <label class="flex items-center gap-2 text-sm text-slate-600"><input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-brand-600" /> Active</label>
                <div class="sm:col-span-2 lg:col-span-4 flex justify-end gap-2">
                    <button type="button" class="btn-secondary px-3.5 py-2 text-sm" @click="showForm = false">Cancel</button>
                    <button type="submit" class="btn-primary px-3.5 py-2 text-sm" :disabled="form.processing">{{ editing ? 'Update account' : 'Create account' }}</button>
                </div>
            </form>
        </div>

        <div class="erp-toolbar mt-5">
            <div class="relative flex-1 min-w-[200px]">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input v-model="search" type="search" placeholder="Search code or name…" class="erp-input h-9 w-full pl-9 pr-3 text-sm" />
            </div>
            <select v-model="typeFilter" class="erp-input h-9 px-3 text-sm">
                <option value="">All types</option>
                <option v-for="type in types" :key="type" :value="type">{{ typeLabels[type] }}</option>
            </select>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.6fr_1fr]">
            <div class="erp-panel">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Code</th>
                                <th class="px-4 py-3">Account</th>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">Parent</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="account in filtered" :key="account.id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-mono text-xs font-semibold text-slate-600">{{ account.code }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="font-medium text-slate-800" :class="account.is_group ? 'font-bold' : ''">{{ account.name }}</span>
                                    <span v-if="account.is_group" class="ml-1 erp-chip">Group</span>
                                    <span v-if="!account.is_active" class="ml-1 erp-chip text-rose-500">Inactive</span>
                                </td>
                                <td class="px-4 py-2.5"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset" :class="typeTone(account.type)">{{ typeLabels[account.type] }}</span></td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ account.parent?.code ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <button class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="openEdit(account)"><Pencil class="h-3.5 w-3.5" /></button>
                                    <button class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" @click="destroy(account)"><Trash2 class="h-3.5 w-3.5" /></button>
                                </td>
                            </tr>
                            <tr v-if="!filtered.length"><td colspan="5" class="px-4 py-10 text-center text-sm text-slate-400">No accounts match your filter.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="erp-panel p-5">
                <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-800"><ListTree class="h-4 w-4 text-brand-500" /> Posting rules</h2>
                <p class="mt-1 text-xs text-slate-400">Choose which ledger account each module posts to automatically.</p>
                <div class="mt-3 max-h-[520px] space-y-2 overflow-y-auto pr-1">
                    <div v-for="mapping in mappings" :key="mapping.key" class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50/40 px-2.5 py-2">
                        <span class="min-w-0 flex-1 truncate text-[11px] font-medium text-slate-600">{{ mapping.key }}</span>
                        <select :value="mappingAccountId(mapping.key)" class="erp-input h-8 max-w-[150px] text-xs" @change="saveMapping(mapping.key, ($event.target as HTMLSelectElement).value)">
                            <option value="">— unset —</option>
                            <option v-for="account in accounts.filter(a => !a.is_group)" :key="account.id" :value="account.id">{{ account.code }} · {{ account.name }}</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </ErpLayout>
</template>
