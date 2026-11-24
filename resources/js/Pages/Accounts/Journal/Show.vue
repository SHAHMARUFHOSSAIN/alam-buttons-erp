<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Ban, CheckCircle2, Trash2 } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{ entry: any; types: Record<string, string> }>();

const showVoid = ref(false);
const voidReason = ref('');

const money = (value: number) =>
    new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);

const partyName = (line: any) => line.party?.company_name ?? line.party?.name ?? null;

const post = () => router.post(route('journal.post', props.entry.id), {}, { preserveScroll: true });

const voidEntry = () => {
    router.post(route('journal.void', props.entry.id), { void_reason: voidReason.value }, { preserveScroll: true });
};

const destroy = () => {
    if (confirm('Delete this draft voucher?')) {
        router.delete(route('journal.destroy', props.entry.id));
    }
};
</script>

<template>
    <Head :title="`Voucher ${entry.voucher_number}`" />
    <ErpLayout title="Voucher">
        <PageHeader
            eyebrow="Accounts · Journal Voucher"
            :title="entry.voucher_number"
            :subtitle="entry.description"
        >
            <template #actions>
                <Link :href="route('journal.index')" class="btn-secondary px-3.5 py-2 text-sm">
                    <ArrowLeft class="h-4 w-4" /> Back
                </Link>
                <button v-if="entry.status === 'draft'" class="btn-primary px-3.5 py-2 text-sm" @click="post">
                    <CheckCircle2 class="h-4 w-4" /> Post
                </button>
                <button v-if="entry.status === 'draft'" class="btn-secondary px-3.5 py-2 text-sm text-rose-600" @click="destroy">
                    <Trash2 class="h-4 w-4" /> Delete
                </button>
                <button v-if="entry.status === 'posted'" class="btn-secondary px-3.5 py-2 text-sm text-rose-600" @click="showVoid = !showVoid">
                    <Ban class="h-4 w-4" /> Void
                </button>
            </template>
        </PageHeader>

        <div v-if="showVoid" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4">
            <p class="text-sm font-semibold text-rose-800">Void this voucher?</p>
            <p class="mt-0.5 text-xs text-rose-600">Voided vouchers are excluded from all reports but remain in the audit trail.</p>
            <div class="mt-3 flex gap-2">
                <input v-model="voidReason" type="text" class="erp-input flex-1 text-sm" placeholder="Reason for voiding (required)" />
                <button class="btn-primary px-3.5 py-2 text-sm" :disabled="!voidReason" @click="voidEntry">Confirm void</button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[1fr_300px]">
            <div class="erp-panel">
                <div class="erp-panel-header">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">{{ types[entry.type] ?? entry.type }}</h2>
                        <p class="text-xs text-slate-400">Dated {{ entry.entry_date }} · {{ entry.period?.name ?? 'No period' }}</p>
                    </div>
                    <StatusBadge :status="entry.status" />
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Account</th>
                                <th class="px-4 py-3">Narration</th>
                                <th class="px-4 py-3 text-right">Debit</th>
                                <th class="px-4 py-3 text-right">Credit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="line in entry.lines" :key="line.id">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">{{ line.account?.code }} · {{ line.account?.name }}</p>
                                    <p v-if="partyName(line)" class="text-[11px] text-slate-400">Party: {{ partyName(line) }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ line.description || '—' }}
                                    <span v-if="line.cost_center" class="ml-1 erp-chip">{{ line.cost_center }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-sky-700">{{ Number(line.debit) > 0 ? money(line.debit) : '—' }}</td>
                                <td class="px-4 py-3 text-right font-medium text-violet-700">{{ Number(line.credit) > 0 ? money(line.credit) : '—' }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-slate-200 bg-slate-50/70 font-semibold">
                                <td class="px-4 py-3 text-slate-500" colspan="2">Totals ({{ entry.currency_code }})</td>
                                <td class="px-4 py-3 text-right text-sky-700">{{ money(entry.total_debit) }}</td>
                                <td class="px-4 py-3 text-right text-violet-700">{{ money(entry.total_credit) }}</td>
                            </tr>
                            <tr class="bg-slate-50/70 text-xs text-slate-500">
                                <td class="px-4 py-2" colspan="2">Base currency value @ {{ Number(entry.exchange_rate).toFixed(4) }}</td>
                                <td class="px-4 py-2 text-right">{{ money(entry.base_total_debit) }}</td>
                                <td class="px-4 py-2 text-right">{{ money(entry.base_total_credit) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div v-if="entry.notes" class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">{{ entry.notes }}</div>
                <div v-if="entry.void_reason" class="border-t border-rose-100 bg-rose-50 px-4 py-3 text-xs text-rose-700">
                    Voided by {{ entry.voided_by?.name ?? 'system' }} — {{ entry.void_reason }}
                </div>
            </div>

            <aside class="erp-panel h-max p-5 text-sm">
                <h3 class="text-sm font-semibold text-slate-800">Audit trail</h3>
                <dl class="mt-3 space-y-3 text-xs">
                    <div><dt class="text-slate-400">Currency</dt><dd class="font-medium text-slate-700">{{ entry.currency_code }} · rate {{ Number(entry.exchange_rate).toFixed(4) }}</dd></div>
                    <div><dt class="text-slate-400">Created by</dt><dd class="font-medium text-slate-700">{{ entry.created_by?.name ?? '—' }}</dd></div>
                    <div><dt class="text-slate-400">Posted by</dt><dd class="font-medium text-slate-700">{{ entry.posted_by?.name ?? '—' }}</dd></div>
                    <div><dt class="text-slate-400">Posted at</dt><dd class="font-medium text-slate-700">{{ entry.posted_at ?? 'Not posted' }}</dd></div>
                    <div v-if="entry.voided_at"><dt class="text-slate-400">Voided at</dt><dd class="font-medium text-slate-700">{{ entry.voided_at }}</dd></div>
                </dl>
            </aside>
        </div>
    </ErpLayout>
</template>
