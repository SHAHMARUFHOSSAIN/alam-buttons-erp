<script setup lang="ts">
import { ref } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, CircleDot, Factory, LockKeyhole, ShieldCheck, Sparkles } from 'lucide-vue-next';

defineProps<{
    canResetPassword?: boolean;
    status?: string;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const demoAccounts = [
    { role: 'Administrator', email: 'admin@alam.com' },
    { role: 'Managing Director', email: 'md@alam.com' },
    { role: 'Chief Accountant', email: 'accounts@alam.com' },
    { role: 'Merchandiser', email: 'merch@alam.com' },
    { role: 'Production Manager', email: 'pm@alam.com' },
];

const showDemo = ref(false);

const useDemo = (email: string) => {
    form.email = email;
    form.password = 'password';
};

const submit = () => {
    form.post(route('login'), {
        onFinish: () => {
            form.reset('password');
        },
    });
};
</script>

<template>
    <Head title="Log in" />

    <div class="grid min-h-screen bg-[#f5f6fa] lg:grid-cols-[1.05fr_1fr]">
        <section class="relative hidden overflow-hidden bg-ink-gradient p-10 text-white lg:flex lg:flex-col lg:justify-between xl:p-14">
            <div class="pointer-events-none absolute inset-0 bg-grid-light bg-[size:34px_34px] opacity-[0.05]" />
            <div class="pointer-events-none absolute -right-24 top-1/4 h-96 w-96 rounded-full bg-brand-600/30 blur-3xl" />
            <div class="pointer-events-none absolute -left-24 bottom-0 h-72 w-72 rounded-full bg-violet-600/20 blur-3xl" />

            <div class="relative">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-gradient shadow-glow">
                        <CircleDot class="h-5 w-5 text-white" />
                    </span>
                    <span>
                        <span class="block text-sm font-bold tracking-tight">Alam Buttons Ltd.</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-400">Manufacturing ERP</span>
                    </span>
                </div>

                <div class="mt-16 max-w-lg xl:mt-24">
                    <span class="inline-flex items-center gap-2 rounded-full border border-brand-400/30 bg-brand-500/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-brand-200">
                        <Sparkles class="h-3 w-3" /> Production Intelligence
                    </span>
                    <h1 class="mt-5 text-4xl font-bold leading-[1.1] tracking-tight xl:text-5xl">
                        Every button,<br />
                        <span class="bg-gradient-to-r from-brand-200 to-violet-300 bg-clip-text text-transparent">perfectly accounted for.</span>
                    </h1>
                    <p class="mt-5 max-w-md text-sm leading-6 text-slate-300">
                        From buyer orders and chemical recipes to casting, QC, packing and final dispatch — one connected system for the entire factory.
                    </p>

                    <div class="mt-10 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                            <Factory class="h-4 w-4 text-brand-300" />
                            <p class="mt-2 text-sm font-semibold">Production Control</p>
                            <p class="mt-1 text-[11px] text-slate-400">Casting → machining → finishing → QC</p>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                            <ShieldCheck class="h-4 w-4 text-emerald-300" />
                            <p class="mt-2 text-sm font-semibold">Quality Assurance</p>
                            <p class="mt-1 text-[11px] text-slate-400">AQL inspections, defects and rework</p>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                            <LockKeyhole class="h-4 w-4 text-amber-300" />
                            <p class="mt-2 text-sm font-semibold">Clearance Gate</p>
                            <p class="mt-1 text-[11px] text-slate-400">Accounts-controlled dispatch approval</p>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                            <ArrowRight class="h-4 w-4 text-violet-300" />
                            <p class="mt-2 text-sm font-semibold">Order to Cash</p>
                            <p class="mt-1 text-[11px] text-slate-400">Challans, invoices and payments</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative mt-12 flex items-center gap-6 text-[11px] text-slate-400">
                <span><span class="font-mono text-slate-200">1 GG</span> = 1,728 pcs</span>
                <span><span class="font-mono text-slate-200">1 Gross</span> = 144 pcs</span>
                <span><span class="font-mono text-slate-200">1 Ligne</span> = 0.635 mm</span>
            </div>
        </section>

        <section class="flex items-center justify-center px-5 py-10 sm:px-8">
            <div class="w-full max-w-[420px] animate-fade-up">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-gradient shadow-glow">
                        <CircleDot class="h-5 w-5 text-white" />
                    </span>
                    <span>
                        <span class="block text-sm font-bold tracking-tight text-slate-900">Alam Buttons Ltd.</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-400">Manufacturing ERP</span>
                    </span>
                </div>

                <div class="rounded-2xl border border-slate-200/70 bg-white p-7 shadow-lift sm:p-9">
                    <p class="erp-eyebrow">Secure access</p>
                    <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Sign in to your workspace</h2>
                    <p class="mt-1 text-sm text-slate-500">Use your company credentials to continue.</p>

                    <div v-if="status" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm font-medium text-emerald-700">
                        {{ status }}
                    </div>

                    <form class="mt-7 space-y-5" @submit.prevent="submit">
                        <div>
                            <InputLabel for="email" value="Email address" />
                            <TextInput
                                id="email"
                                type="email"
                                class="mt-1.5 block w-full"
                                v-model="form.email"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="you@alam.com"
                            />
                            <InputError class="mt-2" :message="form.errors.email" />
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <InputLabel for="password" value="Password" />
                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="text-xs font-semibold text-brand-600 hover:text-brand-700"
                                >
                                    Forgot password?
                                </Link>
                            </div>
                            <TextInput
                                id="password"
                                type="password"
                                class="mt-1.5 block w-full"
                                v-model="form.password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                            />
                            <InputError class="mt-2" :message="form.errors.password" />
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5">
                            <Checkbox name="remember" v-model:checked="form.remember" />
                            <span class="text-sm text-slate-600">Keep me signed in on this device</span>
                        </label>

                        <button
                            type="submit"
                            class="btn-primary w-full px-4 py-2.5 text-sm"
                            :class="{ 'opacity-60': form.processing }"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Signing in…' : 'Sign in' }}
                            <ArrowRight class="h-4 w-4" />
                        </button>
                    </form>

                    <div class="mt-6 border-t border-slate-100 pt-4">
                        <button type="button" class="text-xs font-semibold text-slate-500 hover:text-slate-700" @click="showDemo = !showDemo">
                            {{ showDemo ? 'Hide demo accounts' : 'Use a demo account' }}
                        </button>
                        <div v-if="showDemo" class="mt-3 grid gap-1.5">
                            <button
                                v-for="account in demoAccounts"
                                :key="account.email"
                                type="button"
                                class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50/60 px-3 py-2 text-left text-xs transition hover:border-brand-200 hover:bg-brand-50/60"
                                @click="useDemo(account.email)"
                            >
                                <span class="font-medium text-slate-700">{{ account.role }}</span>
                                <span class="font-mono text-[11px] text-slate-500">{{ account.email }}</span>
                            </button>
                            <p class="mt-1 text-[11px] text-slate-400">Password for all demo users: <span class="font-mono text-slate-600">password</span></p>
                        </div>
                    </div>
                </div>

                <p class="mt-6 text-center text-[11px] text-slate-400">
                    Protected workspace · Alam Buttons Ltd. · Manufacturing ERP
                </p>
            </div>
        </section>
    </div>
</template>
