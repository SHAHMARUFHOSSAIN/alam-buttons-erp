<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRightLeft,
    Banknote,
    Building2,
    CheckCircle2,
    CreditCard,
    DollarSign,
    FileText,
    HelpCircle,
    Info,
    Plus,
    Receipt,
    RefreshCw,
    Save,
    Scale,
    Trash2,
    Users,
    Wallet,
    Zap,
} from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

interface AccountOption {
    id: number;
    code: string;
    name: string;
    type: string;
    subtype: string | null;
    label: string;
}

interface CurrencyOption {
    code: string;
    name: string;
    symbol: string | null;
    rate: number;
    is_base: boolean;
}

const props = defineProps<{
    accounts: AccountOption[];
    currencies: CurrencyOption[];
    baseCurrency: string;
    customers: Array<{ id: number; name: string }>;
    suppliers: Array<{ id: number; name: string }>;
    departments: Array<{ id: number; name: string }>;
    types: Record<string, string>;
}>();

const today = new Date().toISOString().slice(0, 10);
const baseRate = props.currencies.find((c) => c.code === props.baseCurrency)?.rate ?? 1;

// Active Mode: 'payment' (খরচ/প্রদান), 'receipt' (টাকা গ্রহণ), 'contra' (ব্যাংক-ক্যাশ স্থানান্তর), 'journal' (কাস্টম ডাবল এন্ট্রি)
const mode = ref<'payment' | 'receipt' | 'contra' | 'journal'>('payment');

// Common Header State
const entryDate = ref(today);
const currencyCode = ref(props.baseCurrency);
const exchangeRate = ref(baseRate);
const narration = ref('');
const paymentMethod = ref('bank_transfer');
const referenceNumber = ref('');
const autoPost = ref(true);
const localError = ref('');

// --- MODE 1: PAYMENT (খরচ / টাকা প্রদান) ---
const paymentToAccount = ref<number | null>(null);
const paymentToPartyType = ref<'supplier' | 'customer' | ''>('');
const paymentToPartyId = ref<number | null>(null);
const paymentFromFund = ref<number | null>(null);
const paymentAmount = ref<number | null>(null);

// --- MODE 2: RECEIPT (টাকা গ্রহণ / কালেকশন) ---
const receiptFromAccount = ref<number | null>(null);
const receiptFromPartyType = ref<'customer' | 'supplier' | ''>('customer');
const receiptFromPartyId = ref<number | null>(null);
const receiptToFund = ref<number | null>(null);
const receiptAmount = ref<number | null>(null);

// --- MODE 3: CONTRA (ব্যাংক / ক্যাশ স্থানান্তর) ---
const contraFromFund = ref<number | null>(null);
const contraToFund = ref<number | null>(null);
const contraAmount = ref<number | null>(null);

// --- MODE 4: ADVANCED JOURNAL (মাল্টি-লাইন কাস্টম জার্নাল) ---
interface AdvancedLine {
    account_id: number | null;
    side: 'debit' | 'credit';
    amount: number;
    description: string;
    party_type: string;
    party_id: number | null;
}

const advancedLines = ref<AdvancedLine[]>([
    { account_id: null, side: 'debit', amount: 0, description: '', party_type: '', party_id: null },
    { account_id: null, side: 'credit', amount: 0, description: '', party_type: '', party_id: null },
]);

// Sync currency rate
watch(currencyCode, (code) => {
    const cur = props.currencies.find((c) => c.code === code);
    exchangeRate.value = cur ? cur.rate : 1;
});

// Filter Cash & Bank Accounts
const cashBankAccounts = computed(() =>
    props.accounts.filter((a) => ['cash', 'bank'].includes(a.subtype ?? ''))
);

// Filter Expense & Outgoing Accounts for Payment
const expenseAndOutgoingAccounts = computed(() => {
    const groups: Record<string, AccountOption[]> = {
        '🏭 Factory Operating Expenses (কারখানার পরিচালন ব্যয়)': props.accounts.filter(
            (a) => a.type === 'expense' && a.code >= '5100'
        ),
        '👥 Suppliers & Accounts Payable (সাপ্লায়ারদের বিল পরিশোধ)': props.accounts.filter(
            (a) => a.subtype === 'payable' || a.code === '2010' || a.code === '2020'
        ),
        '📦 Raw Materials & Inventory (কাঁচামাল কেনা)': props.accounts.filter(
            (a) => a.subtype === 'inventory' || (a.code >= '1200' && a.code < '1300')
        ),
        '⚙️ Machinery & Fixed Assets (মেশিনারি ও সম্পদ)': props.accounts.filter(
            (a) => a.type === 'asset' && !['cash', 'bank', 'inventory'].includes(a.subtype ?? '')
        ),
        '📁 Administrative & Other Expenses (অন্যান্য ব্যয়)': props.accounts.filter(
            (a) => a.type === 'expense' && a.code < '5100'
        ),
    };

    const res: Record<string, AccountOption[]> = {};
    for (const [k, v] of Object.entries(groups)) {
        if (v.length > 0) res[k] = v;
    }
    return res;
});

// Filter Inflow & Incoming Accounts for Receipt
const incomeAndIncomingAccounts = computed(() => {
    const groups: Record<string, AccountOption[]> = {
        '👤 Customers & Accounts Receivable (বায়ার থেকে কালেকশন)': props.accounts.filter(
            (a) => a.subtype === 'receivable' || a.code === '1100'
        ),
        '💰 Revenue & Sales (বাটন বিক্রয় ও অন্যান্য আয়)': props.accounts.filter(
            (a) => a.type === 'income'
        ),
        '🏛️ Capital & Owner Investment (মালিকের মূলধন)': props.accounts.filter(
            (a) => a.type === 'equity'
        ),
        '📁 Other Liabilities & Loans (ঋণ ও অন্যান্য)': props.accounts.filter(
            (a) => a.type === 'liability' && a.subtype !== 'payable'
        ),
    };

    const res: Record<string, AccountOption[]> = {};
    for (const [k, v] of Object.entries(groups)) {
        if (v.length > 0) res[k] = v;
    }
    return res;
});

// Account helper by ID
const getAccount = (id: number | null) => props.accounts.find((a) => a.id === id) ?? null;

// Watch Payment To Account to automatically set party type if it's Supplier/Customer
watch(paymentToAccount, (accId) => {
    const acc = getAccount(accId);
    if (!acc) return;
    if (acc.subtype === 'payable') {
        paymentToPartyType.value = 'supplier';
    } else if (acc.subtype === 'receivable') {
        paymentToPartyType.value = 'customer';
    } else {
        paymentToPartyType.value = '';
        paymentToPartyId.value = null;
    }
});

// Watch Receipt From Account to automatically set party type
watch(receiptFromAccount, (accId) => {
    const acc = getAccount(accId);
    if (!acc) return;
    if (acc.subtype === 'receivable') {
        receiptFromPartyType.value = 'customer';
    } else if (acc.subtype === 'payable') {
        receiptFromPartyType.value = 'supplier';
    } else {
        receiptFromPartyType.value = '';
        receiptFromPartyId.value = null;
    }
});

// Initialize defaults
const initDefaults = () => {
    // Default Cash/Bank: first bank or cash account
    const defaultFund = cashBankAccounts.value[0]?.id ?? null;
    paymentFromFund.value = defaultFund;
    receiptToFund.value = defaultFund;
    contraFromFund.value = cashBankAccounts.value.find((a) => a.subtype === 'bank')?.id ?? defaultFund;
    contraToFund.value = cashBankAccounts.value.find((a) => a.subtype === 'cash')?.id ?? defaultFund;

    // Default Expense: electricity or first factory expense
    const defaultExp = props.accounts.find((a) => a.code === '5100') ?? props.accounts.find((a) => a.type === 'expense');
    paymentToAccount.value = defaultExp?.id ?? null;

    // Default Customer Account for receipt
    const defaultCustAcc = props.accounts.find((a) => a.subtype === 'receivable');
    receiptFromAccount.value = defaultCustAcc?.id ?? null;
};

initDefaults();

// Double-Entry Preview Calculation (Calculated live so user sees exactly what will be posted)
const previewJournal = computed(() => {
    if (mode.value === 'payment') {
        const amt = Number(paymentAmount.value) || 0;
        const toAcc = getAccount(paymentToAccount.value);
        const fromAcc = getAccount(paymentFromFund.value);
        const partyName =
            paymentToPartyType.value === 'supplier'
                ? props.suppliers.find((s) => s.id === paymentToPartyId.value)?.name
                : paymentToPartyType.value === 'customer'
                  ? props.customers.find((c) => c.id === paymentToPartyId.value)?.name
                  : null;

        return {
            debitAccount: toAcc ? `${toAcc.code} · ${toAcc.name}${partyName ? ` (${partyName})` : ''}` : 'সিলেক্ট করুন',
            creditAccount: fromAcc ? `${fromAcc.code} · ${fromAcc.name}` : 'সিলেক্ট করুন',
            amount: amt,
            isReady: !!toAcc && !!fromAcc && amt > 0,
            narration: narration.value || (toAcc && fromAcc ? `${toAcc.name} বাবদ ${fromAcc.name} থেকে পরিশোধ` : ''),
        };
    } else if (mode.value === 'receipt') {
        const amt = Number(receiptAmount.value) || 0;
        const fromAcc = getAccount(receiptFromAccount.value);
        const toAcc = getAccount(receiptToFund.value);
        const partyName =
            receiptFromPartyType.value === 'customer'
                ? props.customers.find((c) => c.id === receiptFromPartyId.value)?.name
                : receiptFromPartyType.value === 'supplier'
                  ? props.suppliers.find((s) => s.id === receiptFromPartyId.value)?.name
                  : null;

        return {
            debitAccount: toAcc ? `${toAcc.code} · ${toAcc.name}` : 'সিলেক্ট করুন',
            creditAccount: fromAcc ? `${fromAcc.code} · ${fromAcc.name}${partyName ? ` (${partyName})` : ''}` : 'সিলেক্ট করুন',
            amount: amt,
            isReady: !!toAcc && !!fromAcc && amt > 0,
            narration: narration.value || (toAcc && fromAcc ? `${partyName || fromAcc.name} থেকে ${toAcc.name}-এ প্রাপ্তি` : ''),
        };
    } else if (mode.value === 'contra') {
        const amt = Number(contraAmount.value) || 0;
        const fromAcc = getAccount(contraFromFund.value);
        const toAcc = getAccount(contraToFund.value);

        return {
            debitAccount: toAcc ? `${toAcc.code} · ${toAcc.name}` : 'সিলেক্ট করুন',
            creditAccount: fromAcc ? `${fromAcc.code} · ${fromAcc.name}` : 'সিলেক্ট করুন',
            amount: amt,
            isReady: !!toAcc && !!fromAcc && amt > 0 && toAcc.id !== fromAcc.id,
            narration: narration.value || (toAcc && fromAcc ? `${fromAcc.name} থেকে ${toAcc.name}-এ তহবিল স্থানান্তর` : ''),
        };
    } else {
        // Advanced
        const debits = advancedLines.value.filter((l) => l.side === 'debit');
        const credits = advancedLines.value.filter((l) => l.side === 'credit');
        const totDr = debits.reduce((s, l) => s + (Number(l.amount) || 0), 0);
        const totCr = credits.reduce((s, l) => s + (Number(l.amount) || 0), 0);
        return {
            debitAccount: `${debits.length} টি ডেবিট খাত (মোট: ৳ ${totDr.toFixed(2)})`,
            creditAccount: `${credits.length} টি ক্রেডিট খাত (মোট: ৳ ${totCr.toFixed(2)})`,
            amount: totDr,
            isReady: totDr > 0 && Math.abs(totDr - totCr) < 0.005,
            narration: narration.value || 'General Journal Voucher',
        };
    }
});

// Inertia Form
const form = useForm({
    entry_date: today,
    currency_code: props.baseCurrency,
    exchange_rate: baseRate,
    type: 'expense',
    description: '',
    notes: '',
    auto_post: true,
    lines: [] as Array<any>,
});

// Advanced Lines Helpers
const addAdvLine = (side: 'debit' | 'credit' = 'debit') => {
    advancedLines.value.push({
        account_id: null,
        side,
        amount: 0,
        description: '',
        party_type: '',
        party_id: null,
    });
};
const removeAdvLine = (idx: number) => {
    if (advancedLines.value.length > 2) advancedLines.value.splice(idx, 1);
};

// SUBMIT HANDLER
const submit = () => {
    localError.value = '';

    if (!previewJournal.value.isReady) {
        localError.value = 'দয়া করে সবগুলো প্রয়োজনীয় তথ্য (খাত ও টাকার পরিমাণ) সঠিকভাবে দিন।';
        return;
    }

    const lines: Array<any> = [];
    let voucherType = 'expense';
    let finalNarration = narration.value.trim() || previewJournal.value.narration;

    if (referenceNumber.value) {
        finalNarration += ` [${paymentMethod.value.replace(/_/g, ' ')} Ref: ${referenceNumber.value}]`;
    }

    if (mode.value === 'payment') {
        voucherType = 'expense';
        const amt = Number(paymentAmount.value);

        // Debit: The Expense / Supplier
        lines.push({
            account_id: paymentToAccount.value,
            debit: amt,
            credit: 0,
            description: finalNarration,
            party_type:
                paymentToPartyType.value === 'supplier'
                    ? 'App\\Models\\Supplier'
                    : paymentToPartyType.value === 'customer'
                      ? 'App\\Models\\Customer'
                      : null,
            party_id: paymentToPartyId.value || null,
        });

        // Credit: Cash or Bank
        lines.push({
            account_id: paymentFromFund.value,
            debit: 0,
            credit: amt,
            description: finalNarration,
            party_type: null,
            party_id: null,
        });
    } else if (mode.value === 'receipt') {
        voucherType = 'receipt';
        const amt = Number(receiptAmount.value);

        // Debit: Cash or Bank
        lines.push({
            account_id: receiptToFund.value,
            debit: amt,
            credit: 0,
            description: finalNarration,
            party_type: null,
            party_id: null,
        });

        // Credit: The Customer / Revenue
        lines.push({
            account_id: receiptFromAccount.value,
            debit: 0,
            credit: amt,
            description: finalNarration,
            party_type:
                receiptFromPartyType.value === 'customer'
                    ? 'App\\Models\\Customer'
                    : receiptFromPartyType.value === 'supplier'
                      ? 'App\\Models\\Supplier'
                      : null,
            party_id: receiptFromPartyId.value || null,
        });
    } else if (mode.value === 'contra') {
        voucherType = 'journal';
        const amt = Number(contraAmount.value);

        // Debit: Receiving Fund (Deposit To)
        lines.push({
            account_id: contraToFund.value,
            debit: amt,
            credit: 0,
            description: finalNarration,
            party_type: null,
            party_id: null,
        });

        // Credit: Source Fund (Transfer From)
        lines.push({
            account_id: contraFromFund.value,
            debit: 0,
            credit: amt,
            description: finalNarration,
            party_type: null,
            party_id: null,
        });
    } else {
        // Advanced Journal Mode
        voucherType = 'journal';
        for (const l of advancedLines.value) {
            if (!l.account_id || Number(l.amount) <= 0) continue;
            lines.push({
                account_id: l.account_id,
                debit: l.side === 'debit' ? Number(l.amount) : 0,
                credit: l.side === 'credit' ? Number(l.amount) : 0,
                description: l.description || finalNarration,
                party_type:
                    l.party_type === 'customer'
                        ? 'App\\Models\\Customer'
                        : l.party_type === 'supplier'
                          ? 'App\\Models\\Supplier'
                          : null,
                party_id: l.party_id || null,
            });
        }
    }

    form.entry_date = entryDate.value;
    form.currency_code = currencyCode.value;
    form.exchange_rate = Number(exchangeRate.value) || 1;
    form.type = voucherType;
    form.description = finalNarration;
    form.notes = referenceNumber.value ? `Method: ${paymentMethod.value} | Ref: ${referenceNumber.value}` : '';
    form.auto_post = autoPost.value;
    form.lines = lines;

    form.post(route('journal.store'), {
        preserveScroll: true,
        onError: () => {
            localError.value = 'Validation failed. Please review the highlighted fields.';
        },
    });
};
</script>

<template>
    <Head title="Smart Voucher Entry" />

    <ErpLayout title="Smart Voucher Entry">
        <PageHeader
            eyebrow="Accounts & Finance · Smart Entry"
            title="Smart Voucher Entry (টাকা দেওয়া / নেওয়া / ভাউচার)"
            subtitle="কাকে দিচ্ছেন, কোথা থেকে দিচ্ছেন এবং টাকার পরিমাণ সিলেক্ট করুন। ব্যাকএন্ডে স্বয়ংক্রিয়ভাবে পারফেক্ট ডেবিট-ক্রেডিট হিসাব মিলে যাবে।"
        >
            <template #actions>
                <Link
                    :href="route('journal.index')"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Journal Register (সকল ভাউচারের খাতা)
                </Link>
            </template>
        </PageHeader>

        <!-- TOP VOUCHER TYPE TABS (সহজ ৪টি মোড) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-xs mb-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 flex-1 max-w-3xl">
                    <!-- Tab 1: Payment -->
                    <button
                        type="button"
                        @click="mode = 'payment'"
                        class="flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition"
                        :class="
                            mode === 'payment'
                                ? 'bg-rose-600 text-white shadow-sm'
                                : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200/60'
                        "
                    >
                        <CreditCard class="h-4 w-4" />
                        💸 টাকা প্রদান / খরচ
                    </button>

                    <!-- Tab 2: Receipt -->
                    <button
                        type="button"
                        @click="mode = 'receipt'"
                        class="flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition"
                        :class="
                            mode === 'receipt'
                                ? 'bg-emerald-600 text-white shadow-sm'
                                : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200/60'
                        "
                    >
                        <Banknote class="h-4 w-4" />
                        💰 টাকা গ্রহণ / কালেকশন
                    </button>

                    <!-- Tab 3: Contra / Transfer -->
                    <button
                        type="button"
                        @click="mode = 'contra'"
                        class="flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition"
                        :class="
                            mode === 'contra'
                                ? 'bg-sky-600 text-white shadow-sm'
                                : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200/60'
                        "
                    >
                        <ArrowRightLeft class="h-4 w-4" />
                        🔄 ব্যাংক-ক্যাশ ট্রান্সফার
                    </button>

                    <!-- Tab 4: Advanced Journal -->
                    <button
                        type="button"
                        @click="mode = 'journal'"
                        class="flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition"
                        :class="
                            mode === 'journal'
                                ? 'bg-purple-600 text-white shadow-sm'
                                : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200/60'
                        "
                    >
                        <Scale class="h-4 w-4" />
                        ⚖️ কাস্টম জার্নাল
                    </button>
                </div>

                <!-- Currency Selector -->
                <div class="flex items-center gap-2 text-xs font-medium text-slate-600">
                    <span>কারেন্সি:</span>
                    <select
                        v-model="currencyCode"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-800 focus:border-emerald-500"
                    >
                        <option v-for="c in currencies" :key="c.code" :value="c.code">
                            {{ c.code }} ({{ c.symbol }})
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- GENERAL HEADER FIELDS (তারিখ, মেথড, বিবরণ) -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            লেনদেনের তারিখ (Date) <span class="text-rose-500">*</span>
                        </label>
                        <input
                            v-model="entryDate"
                            type="date"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium focus:border-emerald-500"
                            required
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            পেমেন্ট মাধ্যম (Payment Method)
                        </label>
                        <select
                            v-model="paymentMethod"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium focus:border-emerald-500"
                        >
                            <option value="bank_transfer">অনলাইন ব্যাংক ট্রান্সফার (BEFTN / RTGS)</option>
                            <option value="cheque">ব্যাংক চেক (Cheque)</option>
                            <option value="cash">নগদ ক্যাশ (Cash)</option>
                            <option value="mobile_banking">মোবাইল ব্যাংকিং (bKash / Nagad / Rocket)</option>
                            <option value="other">অন্যান্য / সমন্বয় (Adjustment)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            চেক নং / ডিপোজিট স্লিপ / ট্রানজ্যাকশন আইডি
                        </label>
                        <input
                            v-model="referenceNumber"
                            type="text"
                            placeholder="যেমন: Cheque #84920, Slip #, বা Txn ID"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono focus:border-emerald-500"
                        />
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            সার্বিক বিবরণ / নোট (Narration)
                        </label>
                        <input
                            v-model="narration"
                            type="text"
                            :placeholder="
                                mode === 'payment'
                                    ? 'যেমন: কারখানার অক্টোবর মাসের বিদ্যুৎ বিল পরিশোধ / মেঘনা রেজিন সাপ্লায়ারকে পেমেন্ট'
                                    : mode === 'receipt'
                                      ? 'যেমন: অ্যাপেক্স ফুটওয়্যার বায়ার থেকে চালান বিলের টাকা রিসিভ'
                                      : 'যেমন: ব্র্যাক ব্যাংক থেকে ২০,০০০ টাকা ফ্যাক্টরি ক্যাশে ড্র করা হলো'
                            "
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-emerald-500"
                        />
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- 💸 MODE 1: PAYMENT FORM (সহজ খরচ / টাকা প্রদান) -->
            <!-- ======================================================== -->
            <div
                v-if="mode === 'payment'"
                class="bg-white rounded-2xl border-2 border-rose-200 p-6 shadow-xs space-y-6"
            >
                <div class="flex items-center gap-2 pb-3 border-b border-rose-100">
                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-rose-600 text-white font-bold text-xs">
                        💸
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            টাকা প্রদান ও খরচ এন্ট্রি (Payment Voucher)
                        </h3>
                        <p class="text-xs text-slate-500">
                            কাকে বা কোন খাতে টাকা দিচ্ছেন এবং কোথা থেকে দিচ্ছেন সিলেক্ট করুন।
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Step 1: Paid To / Expense Head -->
                    <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-3">
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-700 uppercase tracking-wide">
                            ১. কোন খাতে / কাকে দিচ্ছেন?
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                খরচের খাত / একাউন্ট <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model.number="paymentToAccount"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-800 focus:border-rose-500"
                                required
                            >
                                <option :value="null" disabled>-- ড্রপডাউন থেকে খাত সিলেক্ট করুন --</option>
                                <optgroup v-for="(accs, grp) in expenseAndOutgoingAccounts" :key="grp" :label="grp">
                                    <option v-for="a in accs" :key="a.id" :value="a.id">
                                        {{ a.code }} - {{ a.name }}
                                    </option>
                                </optgroup>
                            </select>
                        </div>

                        <!-- If Supplier Account selected, show Supplier Picker -->
                        <div v-if="paymentToPartyType === 'supplier'">
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                নির্দিষ্ট সাপ্লায়ার সিলেক্ট করুন <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model.number="paymentToPartyId"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium focus:border-rose-500"
                                required
                            >
                                <option :value="null">-- সাপ্লায়ার নির্বাচন করুন --</option>
                                <option v-for="s in suppliers" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Step 2: Amount -->
                    <div class="p-4 bg-rose-50/50 rounded-xl border border-rose-200/80 space-y-3">
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-800 uppercase tracking-wide">
                            ২. টাকার পরিমাণ কত?
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                টাকার পরিমাণ (Amount) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1">
                                <input
                                    v-model.number="paymentAmount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-xl border border-rose-300 bg-white px-4 py-3 text-lg font-mono font-bold text-slate-900 focus:border-rose-500 pr-14"
                                    required
                                />
                                <span class="absolute right-3.5 top-3.5 text-xs font-bold text-rose-600">
                                    {{ currencyCode }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">
                                শুধুমাত্র এই একটি ঘরে টাকা লিখলেই হবে।
                            </p>
                        </div>
                    </div>

                    <!-- Step 3: Paid From (Cash / Bank) -->
                    <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-3">
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-700 uppercase tracking-wide">
                            ৩. কোথা থেকে টাকা দিচ্ছেন?
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                ব্যাংক বা ক্যাশ একাউন্ট <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model.number="paymentFromFund"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-800 focus:border-rose-500"
                                required
                            >
                                <option :value="null" disabled>-- ব্যাংক বা ক্যাশ সিলেক্ট করুন --</option>
                                <option v-for="b in cashBankAccounts" :key="b.id" :value="b.id">
                                    {{ b.code }} - {{ b.name }}
                                </option>
                            </select>
                        </div>

                        <div class="p-2.5 bg-white rounded-lg border border-slate-200 text-[11px] text-slate-500">
                            টাকা আপনার এই ব্যাংক/ক্যাশ একাউন্ট থেকে <strong>মাইনাস (Credit)</strong> হবে।
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- 💰 MODE 2: RECEIPT FORM (টাকা গ্রহণ / কালেকশন) -->
            <!-- ======================================================== -->
            <div
                v-else-if="mode === 'receipt'"
                class="bg-white rounded-2xl border-2 border-emerald-200 p-6 shadow-xs space-y-6"
            >
                <div class="flex items-center gap-2 pb-3 border-b border-emerald-100">
                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-600 text-white font-bold text-xs">
                        💰
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            টাকা গ্রহণ ও কালেকশন এন্ট্রি (Receipt Voucher)
                        </h3>
                        <p class="text-xs text-slate-500">
                            কার কাছ থেকে টাকা আসলো এবং কোন ব্যাংকে বা ক্যাশে জমা হলো সিলেক্ট করুন।
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Step 1: Received From (Customer / Income) -->
                    <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-3">
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 uppercase tracking-wide">
                            ১. কার কাছ থেকে টাকা আসলো?
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                আয়ের খাত / একাউন্ট <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model.number="receiptFromAccount"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-800 focus:border-emerald-500"
                                required
                            >
                                <option :value="null" disabled>-- ড্রপডাউন থেকে সিলেক্ট করুন --</option>
                                <optgroup v-for="(accs, grp) in incomeAndIncomingAccounts" :key="grp" :label="grp">
                                    <option v-for="a in accs" :key="a.id" :value="a.id">
                                        {{ a.code }} - {{ a.name }}
                                    </option>
                                </optgroup>
                            </select>
                        </div>

                        <!-- If Customer Account selected, show Customer Picker -->
                        <div v-if="receiptFromPartyType === 'customer'">
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                নির্দিষ্ট বায়ার / কাস্টমার সিলেক্ট করুন <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model.number="receiptFromPartyId"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium focus:border-emerald-500"
                                required
                            >
                                <option :value="null">-- কাস্টমার নির্বাচন করুন --</option>
                                <option v-for="c in customers" :key="c.id" :value="c.id">
                                    {{ c.name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Step 2: Amount -->
                    <div class="p-4 bg-emerald-50/50 rounded-xl border border-emerald-200/80 space-y-3">
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-800 uppercase tracking-wide">
                            ২. প্রাপ্ত টাকার পরিমাণ
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                টাকার পরিমাণ (Amount) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1">
                                <input
                                    v-model.number="receiptAmount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-xl border border-emerald-300 bg-white px-4 py-3 text-lg font-mono font-bold text-slate-900 focus:border-emerald-500 pr-14"
                                    required
                                />
                                <span class="absolute right-3.5 top-3.5 text-xs font-bold text-emerald-600">
                                    {{ currencyCode }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">
                                প্রাপ্ত মোট কালেকশন অ্যামাউন্ট বসান।
                            </p>
                        </div>
                    </div>

                    <!-- Step 3: Deposit To (Cash / Bank) -->
                    <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-3">
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-700 uppercase tracking-wide">
                            ৩. টাকা কোথায় জমা হলো?
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                ব্যাংক বা ক্যাশ একাউন্ট <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model.number="receiptToFund"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-800 focus:border-emerald-500"
                                required
                            >
                                <option :value="null" disabled>-- ব্যাংক বা ক্যাশ সিলেক্ট করুন --</option>
                                <option v-for="b in cashBankAccounts" :key="b.id" :value="b.id">
                                    {{ b.code }} - {{ b.name }}
                                </option>
                            </select>
                        </div>

                        <div class="p-2.5 bg-white rounded-lg border border-slate-200 text-[11px] text-slate-500">
                            টাকা আপনার এই ব্যাংক/ক্যাশ একাউন্টে <strong>জমা (Debit)</strong> হবে।
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- 🔄 MODE 3: CONTRA FORM (ব্যাংক ও ক্যাশ স্থানান্তর) -->
            <!-- ======================================================== -->
            <div
                v-else-if="mode === 'contra'"
                class="bg-white rounded-2xl border-2 border-sky-200 p-6 shadow-xs space-y-6"
            >
                <div class="flex items-center gap-2 pb-3 border-b border-sky-100">
                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-600 text-white font-bold text-xs">
                        🔄
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            ব্যাংক ও ক্যাশ তহবিল স্থানান্তর (Contra Voucher)
                        </h3>
                        <p class="text-xs text-slate-500">
                            ব্যাংক থেকে টাকা তোলা, ব্যাংকে জমা দেওয়া বা এক ব্যাংক থেকে অন্য ব্যাংকে ট্রান্সফার।
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Step 1: Transfer From -->
                    <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-3">
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-700 uppercase tracking-wide">
                            ১. কোথা থেকে টাকা তোলা হলো? (Transfer From)
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                উৎস ব্যাংক / ক্যাশ <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model.number="contraFromFund"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-800 focus:border-sky-500"
                                required
                            >
                                <option :value="null" disabled>-- সিলেক্ট করুন --</option>
                                <option v-for="b in cashBankAccounts" :key="b.id" :value="b.id">
                                    {{ b.code }} - {{ b.name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Step 2: Amount -->
                    <div class="p-4 bg-sky-50/50 rounded-xl border border-sky-200/80 space-y-3">
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-sky-800 uppercase tracking-wide">
                            ২. স্থানান্তরিত টাকার পরিমাণ
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                টাকার পরিমাণ (Amount) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1">
                                <input
                                    v-model.number="contraAmount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    placeholder="0.00"
                                    class="w-full rounded-xl border border-sky-300 bg-white px-4 py-3 text-lg font-mono font-bold text-slate-900 focus:border-sky-500 pr-14"
                                    required
                                />
                                <span class="absolute right-3.5 top-3.5 text-xs font-bold text-sky-600">
                                    {{ currencyCode }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Transfer To -->
                    <div class="p-4 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-3">
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-700 uppercase tracking-wide">
                            ৩. কোথায় টাকা রাখা হলো? (Transfer To)
                        </span>

                        <div>
                            <label class="block text-xs font-semibold text-slate-800 mb-1">
                                প্রাপক ব্যাংক / ক্যাশ <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model.number="contraToFund"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-800 focus:border-sky-500"
                                required
                            >
                                <option :value="null" disabled>-- সিলেক্ট করুন --</option>
                                <option v-for="b in cashBankAccounts" :key="b.id" :value="b.id">
                                    {{ b.code }} - {{ b.name }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- ⚖️ MODE 4: ADVANCED CUSTOM JOURNAL (মাল্টি-লাইন) -->
            <!-- ======================================================== -->
            <div
                v-else
                class="bg-white rounded-2xl border-2 border-purple-200 p-6 shadow-xs space-y-4"
            >
                <div class="flex items-center justify-between pb-3 border-b border-purple-100">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-purple-600 text-white font-bold text-xs">
                            ⚖️
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">
                                কাস্টম ডাবল-এন্ট্রি জার্নাল (General Journal)
                            </h3>
                            <p class="text-xs text-slate-500">
                                প্রফেশনাল মাল্টি-লাইন সমন্বয়, অবচয় বা জটিল লেনদেনের জন্য।
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="addAdvLine('debit')"
                            class="inline-flex items-center gap-1 rounded-lg bg-sky-50 px-2.5 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-100 transition"
                        >
                            <Plus class="h-3.5 w-3.5" /> + ডেবিট লাইন
                        </button>
                        <button
                            type="button"
                            @click="addAdvLine('credit')"
                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100 transition"
                        >
                            <Plus class="h-3.5 w-3.5" /> + ক্রেডিট লাইন
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 font-semibold text-slate-500 uppercase text-[10px]">
                            <tr>
                                <th class="px-3 py-2 w-20">ধরন</th>
                                <th class="px-3 py-2">হিসাবের খাত (Account)</th>
                                <th class="px-3 py-2 w-36 text-right">টাকার পরিমাণ</th>
                                <th class="px-3 py-2">লাইন বিবরণ</th>
                                <th class="px-2 py-2 w-8"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(line, idx) in advancedLines" :key="idx" class="hover:bg-slate-50/50">
                                <td class="px-3 py-2">
                                    <span
                                        class="inline-block px-2 py-1 rounded text-[11px] font-bold"
                                        :class="line.side === 'debit' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800'"
                                    >
                                        {{ line.side === 'debit' ? 'Debit (Dr)' : 'Credit (Cr)' }}
                                    </span>
                                </td>

                                <td class="px-3 py-2">
                                    <select
                                        v-model.number="line.account_id"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs"
                                        required
                                    >
                                        <option :value="null" disabled>-- একাউন্ট সিলেক্ট করুন --</option>
                                        <option v-for="a in accounts" :key="a.id" :value="a.id">
                                            {{ a.code }} - {{ a.name }}
                                        </option>
                                    </select>
                                </td>

                                <td class="px-3 py-2 text-right">
                                    <input
                                        v-model.number="line.amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs font-mono font-bold text-right"
                                        required
                                    />
                                </td>

                                <td class="px-3 py-2">
                                    <input
                                        v-model="line.description"
                                        type="text"
                                        placeholder="লাইন বিবরণ (ঐচ্ছিক)"
                                        class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs"
                                    />
                                </td>

                                <td class="px-2 py-2 text-center">
                                    <button
                                        v-if="advancedLines.length > 2"
                                        type="button"
                                        @click="removeAdvLine(idx)"
                                        class="text-slate-400 hover:text-rose-600 transition"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ======================================================== -->
            <!-- 📋 LIVE JOURNAL PREVIEW & BALANCE STATUS (স্বচ্ছ প্রিভিউ) -->
            <!-- ======================================================== -->
            <div
                class="rounded-2xl border p-5 shadow-xs transition"
                :class="
                    previewJournal.isReady
                        ? 'bg-emerald-50/70 border-emerald-300'
                        : 'bg-amber-50/70 border-amber-300'
                "
            >
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <CheckCircle2 v-if="previewJournal.isReady" class="h-5 w-5 text-emerald-600" />
                            <Info v-else class="h-5 w-5 text-amber-600" />

                            <span
                                class="text-xs font-bold uppercase tracking-wider"
                                :class="previewJournal.isReady ? 'text-emerald-800' : 'text-amber-800'"
                            >
                                {{ previewJournal.isReady ? '✓ একাউন্টিং পোস্টিং প্রিভিউ (সঠিক ও ব্যালেন্সড)' : '⚠️ প্রয়োজনীয় তথ্য পূরণ করুন' }}
                            </span>
                        </div>

                        <!-- Live Visual Double-Entry Lines -->
                        <div v-if="previewJournal.isReady" class="text-xs space-y-1 font-mono pt-1 text-slate-800">
                            <div class="flex items-center gap-2">
                                <span class="inline-block px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-bold text-[10px]">Debit (Dr)</span>
                                <span>{{ previewJournal.debitAccount }}</span>
                                <span class="font-bold text-sky-700 ml-auto">৳ {{ Number(previewJournal.amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">Credit (Cr)</span>
                                <span>{{ previewJournal.creditAccount }}</span>
                                <span class="font-bold text-emerald-700 ml-auto">৳ {{ Number(previewJournal.amount).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}</span>
                            </div>
                        </div>
                        <p v-else class="text-xs text-amber-700">
                            খরচ/আয়ের খাত এবং টাকার পরিমাণ সঠিকভাবে ইনপুট দিলে স্বয়ংক্রিয়ভাবে হিসাব মিলে যাবে।
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex items-center gap-3">
                        <button
                            type="submit"
                            :disabled="form.processing || !previewJournal.isReady"
                            class="inline-flex items-center gap-2 rounded-xl px-6 py-3 text-sm font-bold text-white shadow-md transition disabled:opacity-40 disabled:cursor-not-allowed"
                            :class="previewJournal.isReady ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-slate-400'"
                        >
                            <Save class="h-4 w-4" />
                            {{ form.processing ? 'পোস্ট হচ্ছে...' : 'Save & Post Voucher' }}
                        </button>
                    </div>
                </div>

                <div v-if="localError || form.hasErrors" class="mt-3 text-xs text-rose-700 font-medium">
                    {{ localError || 'দয়া করে সবগুলো ফিল্ড পুনরায় যাচাই করুন।' }}
                </div>
            </div>
        </form>
    </ErpLayout>
</template>
