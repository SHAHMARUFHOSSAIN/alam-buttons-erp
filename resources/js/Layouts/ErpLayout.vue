<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Banknote,
    BarChart3,
    Bell,
    BookOpen,
    Boxes,
    CalendarClock,
    CheckCircle2,
    ChevronDown,
    CircleDot,
    Coins,
    Command,
    Cpu,
    CreditCard,
    Factory,
    FileText,
    FlaskConical,
    Laptop,
    LayoutDashboard,
    ListTree,
    LockKeyhole,
    LogOut,
    Menu,
    Package,
    Plus,
    Receipt,
    Scale,
    Search,
    ShieldCheck,
    ShoppingCart,
    Truck,
    Users,
    Warehouse,
    Wrench,
    X,
} from 'lucide-vue-next';

defineProps<{ title?: string }>();

const page = usePage<{ auth: { user: any }; flash: { success?: string; error?: string }; appName?: string }>();
const sidebarOpen = ref(false);
const userMenu = ref(false);
const query = ref('');
const scrolled = ref(false);
const searchInput = ref<HTMLInputElement | null>(null);

const user = computed(() => page.props.auth?.user);
const flash = computed(() => page.props.flash ?? {});
const roles = computed<string[]>(() => (user.value?.roles ?? []).map((r: any) => r.name));

const isAdmin = computed(() => roles.value.some((r) => ['Admin', 'Managing Director'].includes(r)));
const isMarketing = computed(() => isAdmin.value || roles.value.some((r) => ['Marketing', 'Merchandiser'].includes(r)));
const isProduction = computed(() => isAdmin.value || roles.value.some((r) => ['Production', 'Production Manager'].includes(r)));
const isDesigner = computed(() => isAdmin.value || roles.value.some((r) => ['Designer'].includes(r)));
const isQc = computed(() => isAdmin.value || roles.value.some((r) => ['QC Inspector', 'QC'].includes(r)));
const isStore = computed(() => isAdmin.value || roles.value.some((r) => ['Store Keeper', 'Warehouse Manager'].includes(r)));
const isAccounts = computed(() => isAdmin.value || roles.value.some((r) => ['Chief Accountant', 'Accounts Officer'].includes(r)));

const groups = computed(() => {
    const list: Array<{ label: string; items: Array<{ name: string; route: string; icon: any; exact?: boolean }> }> = [];

    // Overview
    const overviewItems: Array<{ name: string; route: string; icon: any; exact?: boolean }> = [
        { name: 'Dashboard', route: 'dashboard', icon: LayoutDashboard },
    ];
    if (isAdmin.value) {
        overviewItems.push({ name: 'Reports & Analytics', route: 'reports-analytics.index', icon: BarChart3 });
    }
    list.push({
        label: 'Overview',
        items: overviewItems,
    });

    // Commercial & Sales (Marketing & Admin)
    if (isMarketing.value) {
        list.push({
            label: 'Commercial & Sales',
            items: [
                { name: 'Customers', route: 'customers.index', icon: Users },
                { name: 'Buyer Samples', route: 'samples.index', icon: FlaskConical },
                { name: 'Sales Orders', route: 'sales-orders.index', icon: ShoppingCart },
            ],
        });
    }

    // Material Preparation Team (Production)
    if (isProduction.value && !isMarketing.value) {
        list.push({
            label: 'Orders & Material Prep',
            items: [
                { name: 'Sales Orders', route: 'sales-orders.index', icon: ShoppingCart },
                { name: 'Buyer Samples', route: 'samples.index', icon: FlaskConical },
                { name: 'Production Orders', route: 'production-orders.index', icon: Factory },
                { name: 'Raw Materials', route: 'materials.index', icon: Boxes },
            ],
        });
    }

    // Tooling & Machining (Designer)
    if (isDesigner.value && !isAdmin.value) {
        list.push({
            label: 'Design & Machining',
            items: [
                { name: 'Production Orders', route: 'production-orders.index', icon: Factory },
                { name: 'Sales Orders', route: 'sales-orders.index', icon: ShoppingCart },
                { name: 'Products Catalog', route: 'products.index', icon: CircleDot },
            ],
        });
    }

    // Quality & Packing (QC Team)
    if (isQc.value && !isAdmin.value) {
        list.push({
            label: 'Quality, Packing & Delivery',
            items: [
                { name: 'Production Orders', route: 'production-orders.index', icon: Factory },
                { name: 'QC Inspections', route: 'qc-inspections.index', icon: ShieldCheck },
                { name: 'Packing', route: 'packing.index', icon: Package },
                { name: 'Delivery Challans', route: 'challans.index', icon: Truck },
                { name: 'Finished Goods & Extra Stock', route: 'finished-goods.index', icon: Warehouse },
            ],
        });
    }

    // Factory Store & Inventory (Store Keeper)
    if (isStore.value && !isAdmin.value) {
        list.push({
            label: 'Store & Inventory',
            items: [
                { name: 'Raw Materials & Store', route: 'materials.index', icon: Boxes },
                { name: 'Monthly Chemical Statement', route: 'monthly-statements.index', icon: FileText },
                { name: 'Spare Parts & Maintenance', route: 'monthly-parts-statements.index', icon: Wrench },
                { name: 'Factory Machines', route: 'machines.index', icon: Factory },
                { name: 'IT & Office Devices', route: 'assets.index', icon: Laptop },
                { name: 'Finished Goods & Stock', route: 'finished-goods.index', icon: Warehouse },
                { name: 'Delivery Challans', route: 'challans.index', icon: Truck },
                { name: 'Production Orders', route: 'production-orders.index', icon: Factory },
            ],
        });
    }

    // Full Factory Floor & Inventory (Admin Only)
    if (isAdmin.value) {
        list.push({
            label: 'Factory Floor Operations',
            items: [
                { name: 'Production Orders', route: 'production-orders.index', icon: Factory },
                { name: 'QC Inspections', route: 'qc-inspections.index', icon: ShieldCheck },
                { name: 'Packing', route: 'packing.index', icon: Package },
            ],
        });

        list.push({
            label: 'Inventory & Materials',
            items: [
                { name: 'Raw Materials & Store', route: 'materials.index', icon: Boxes },
                { name: 'Monthly Chemical Statement', route: 'monthly-statements.index', icon: FileText },
                { name: 'Spare Parts & Maintenance', route: 'monthly-parts-statements.index', icon: Wrench },
                { name: 'Factory Machines', route: 'machines.index', icon: Factory },
                { name: 'IT & Office Devices', route: 'assets.index', icon: Laptop },
                { name: 'Finished Goods & Extra Stock', route: 'finished-goods.index', icon: Warehouse },
            ],
        });
    }

    // Unified Accounts & Finance
    if (isAccounts.value) {
        list.push({
            label: 'Accounts & Finance',
            items: [
                { name: 'Accounts Dashboard', route: 'accounts.dashboard', icon: LayoutDashboard, exact: true },
                { name: 'Smart Voucher Entry', route: 'journal.create', icon: Scale },
                { name: 'Journal Register', route: 'journal.index', icon: BookOpen },
                { name: 'Supplier Bills (AP)', route: 'supplier-bills.index', icon: ShoppingCart },
                { name: 'Customer Invoices (AR)', route: 'invoices.index', icon: FileText },
                { name: 'Financial Reports', route: 'accounts.reports.index', icon: BarChart3 },
                { name: 'Chart of Accounts', route: 'accounts.chart', icon: ListTree },
                { name: 'Currencies & Rates', route: 'accounts.currencies', icon: Coins },
                { name: 'Fiscal Periods', route: 'accounts.periods', icon: CalendarClock },
                { name: 'Delivery Clearances', route: 'clearances.index', icon: LockKeyhole },
            ],
        });
    }

    // Administration (Admin Only)
    if (isAdmin.value) {
        list.push({
            label: 'Administration',
            items: [
                { name: 'User Management', route: 'users.index', icon: Users },
                { name: 'Products Catalog', route: 'products.index', icon: CircleDot },
            ],
        });
    }

    return list;
});

const currentPath = computed(() => {
    try {
        return new URL(page.url, window.location.origin).pathname;
    } catch {
        return page.url;
    }
});

const isActive = (name: string, exact = false) => {
    try {
        const target = new URL(route(name), window.location.origin).pathname.replace(/\/$/, '');
        const current = currentPath.value.replace(/\/$/, '');

        return exact ? current === target : current.startsWith(target);
    } catch {
        return false;
    }
};

const breadcrumbs = computed(() => {
    const parts = currentPath.value.split('/').filter((part) => part && !/^\d+$/.test(part));
    return parts.slice(0, 3).map((part) => part.replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()));
});

const globalSearch = () => {
    router.get(route('sales-orders.index'), { search: query.value }, { preserveState: true });
};

const initials = computed(() =>
    (user.value?.name ?? 'U')
        .split(' ')
        .map((part: string) => part.charAt(0))
        .slice(0, 2)
        .join('')
        .toUpperCase(),
);

const focusSearch = (event: KeyboardEvent) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        searchInput.value?.focus();
    }
};

const onScroll = () => {
    scrolled.value = window.scrollY > 8;
};

onMounted(() => {
    document.addEventListener('keydown', focusSearch);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
});

onUnmounted(() => {
    document.removeEventListener('keydown', focusSearch);
    window.removeEventListener('scroll', onScroll);
});
</script>

<template>
    <div class="min-h-screen bg-canvas text-slate-800">
        <div v-if="sidebarOpen" class="fixed inset-0 z-30 bg-ink-950/50 backdrop-blur-sm lg:hidden" @click="sidebarOpen = false" />

        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-[264px] transform flex-col bg-ink-gradient-radial text-slate-300 shadow-[12px_0_40px_-24px_rgba(2,6,23,0.6)] transition-transform duration-300 ease-premium lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="pointer-events-none absolute inset-0 erp-noise opacity-60" />
            <div class="pointer-events-none absolute inset-x-0 top-0 h-56 bg-[radial-gradient(120%_80%_at_20%_0%,rgba(99,102,241,0.38),transparent_60%)]" />
            <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-brand-400/60 to-transparent" />

            <div class="relative flex h-[72px] items-center justify-between border-b border-white/[0.06] px-5">
                <Link :href="route('dashboard')" class="group flex items-center gap-3">
                    <span class="erp-shine flex h-10 w-10 items-center justify-center rounded-xl bg-brand-gradient shadow-glow ring-1 ring-inset ring-white/20">
                        <CircleDot class="h-5 w-5 text-white" />
                    </span>
                    <span>
                        <span class="block text-sm font-bold tracking-tight text-white">Alam Buttons</span>
                        <span class="block text-[10px] font-medium uppercase tracking-[0.18em] text-slate-400">Manufacturing ERP</span>
                    </span>
                </Link>
                <button class="rounded-lg p-1 text-slate-400 transition hover:bg-white/5 hover:text-white lg:hidden" @click="sidebarOpen = false">
                    <X class="h-5 w-5" />
                </button>
            </div>

            <nav class="relative flex-1 overflow-y-auto px-3 py-5">
                <div v-for="group in groups" :key="group.label" class="mb-6 last:mb-2">
                    <p class="mb-2 flex items-center gap-2 px-3 text-[9px] font-semibold uppercase tracking-[0.2em] text-slate-500">
                        <span class="h-px flex-1 bg-gradient-to-r from-white/10 to-transparent" />
                        {{ group.label }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item.name"
                        :href="route(item.route)"
                        class="group relative mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition duration-200 ease-premium"
                        :class="
                            isActive(item.route, item.exact)
                                ? 'bg-gradient-to-r from-brand-500/25 via-brand-500/10 to-transparent text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.08)] ring-1 ring-inset ring-white/10'
                                : 'text-slate-400 hover:translate-x-0.5 hover:bg-white/[0.05] hover:text-slate-100'
                        "
                        @click="sidebarOpen = false"
                    >
                        <span
                            v-if="isActive(item.route, item.exact)"
                            class="absolute left-0 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-brand-400 shadow-[0_0_12px_rgba(129,140,248,0.9)]"
                        />
                        <span
                            class="flex h-7 w-7 items-center justify-center rounded-lg transition duration-200"
                            :class="isActive(item.route, item.exact) ? 'bg-brand-500/20 text-brand-200' : 'text-slate-500 group-hover:bg-white/5 group-hover:text-slate-300'"
                        >
                            <component :is="item.icon" class="h-[17px] w-[17px]" />
                        </span>
                        <span class="truncate">{{ item.name }}</span>
                    </Link>
                </div>
            </nav>

            <div class="relative border-t border-white/[0.06] p-4">
                <div class="relative overflow-hidden rounded-xl border border-white/[0.07] bg-white/[0.03] p-3">
                    <div class="pointer-events-none absolute -right-6 -top-6 h-16 w-16 rounded-full bg-brand-500/20 blur-2xl" />
                    <p class="flex items-center gap-1.5 text-[9px] font-semibold uppercase tracking-[0.16em] text-slate-500">
                        <span class="h-1 w-1 rounded-full bg-emerald-400" /> Shop Floor Standards
                    </p>
                    <div class="mt-2.5 flex items-center justify-between text-[11px] text-slate-400">
                        <span>1 GG</span>
                        <span class="font-mono text-slate-200">1,728 pcs</span>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                        <span>1 Ligne</span>
                        <span class="font-mono text-slate-200">0.635 mm</span>
                    </div>
                </div>
            </div>
        </aside>

        <div class="relative lg:pl-[264px]">
            <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
                <div class="absolute -left-32 top-24 h-80 w-80 rounded-full bg-brand-300/20 blur-[100px]" />
                <div class="absolute -right-24 top-1/3 h-80 w-80 rounded-full bg-violet-300/15 blur-[100px]" />
                <div class="absolute bottom-0 left-1/3 h-72 w-72 rounded-full bg-sky-200/20 blur-[100px]" />
            </div>

            <header
                class="sticky top-0 z-20 border-b border-slate-200/70 bg-white/75 backdrop-blur-2xl transition-shadow duration-300"
                :class="scrolled ? 'shadow-[0_8px_30px_-18px_rgba(15,23,42,0.35)]' : ''"
            >
                <div class="flex h-[72px] items-center justify-between gap-4 px-4 sm:px-6">
                    <div class="flex min-w-0 items-center gap-3">
                        <button class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" @click="sidebarOpen = true">
                            <Menu class="h-5 w-5" />
                        </button>
                        <div class="min-w-0">
                            <nav class="flex items-center gap-1.5 text-[11px] font-medium text-slate-400">
                                <Link :href="route('dashboard')" class="hover:text-slate-600">Home</Link>
                                <template v-for="(crumb, index) in breadcrumbs" :key="index">
                                    <span class="text-slate-300">/</span>
                                    <span class="truncate" :class="index === breadcrumbs.length - 1 ? 'text-slate-600' : ''">{{ crumb }}</span>
                                </template>
                            </nav>
                            <p class="truncate text-sm font-semibold tracking-tight text-slate-900">{{ title ?? 'Alam Buttons ERP' }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <form class="hidden items-center md:flex" @submit.prevent="globalSearch">
                            <div class="group relative">
                                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 transition group-focus-within:text-brand-500" />
                                <input
                                    ref="searchInput"
                                    v-model="query"
                                    type="search"
                                    placeholder="Search orders, buyers…"
                                    class="h-9 w-56 rounded-xl border border-slate-200 bg-slate-50/80 pl-9 pr-12 text-sm text-slate-700 transition duration-200 placeholder:text-slate-400 focus:border-brand-300 focus:bg-white focus:ring-4 focus:ring-brand-100"
                                />
                                <span class="pointer-events-none absolute right-2 top-1/2 flex -translate-y-1/2 items-center gap-0.5 rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-medium text-slate-400">
                                    <Command class="h-2.5 w-2.5" /> K
                                </span>
                            </div>
                        </form>

                        <Link
                            v-if="isMarketing"
                            :href="route('sales-orders.create')"
                            class="erp-shine hidden h-9 items-center gap-1.5 rounded-xl bg-brand-gradient px-3.5 text-sm font-semibold text-white shadow-sm transition duration-200 hover:-translate-y-px hover:shadow-glow sm:flex"
                        >
                            <Plus class="h-4 w-4" /> New Order
                        </Link>

                        <button class="relative rounded-xl border border-slate-200 bg-white p-2 text-slate-500 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700">
                            <Bell class="h-[18px] w-[18px]" />
                            <span class="absolute right-1.5 top-1.5 flex h-1.5 w-1.5">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75" />
                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-rose-500 ring-2 ring-white" />
                            </span>
                        </button>

                        <div class="relative">
                            <button
                                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white p-1.5 pr-2 text-sm text-slate-700 transition duration-200 hover:border-slate-300 hover:bg-slate-50"
                                @click="userMenu = !userMenu"
                            >
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-ink-gradient text-[11px] font-bold text-white ring-1 ring-inset ring-white/10">
                                    {{ initials }}
                                </span>
                                <span class="hidden text-left lg:block">
                                    <span class="block max-w-[140px] truncate text-xs font-semibold leading-4">{{ user?.name }}</span>
                                    <span class="block text-[10px] leading-3 text-slate-400">{{ roles[0] ?? 'User' }}</span>
                                </span>
                                <ChevronDown class="h-4 w-4 text-slate-400 transition duration-200" :class="userMenu ? 'rotate-180' : ''" />
                            </button>

                            <div
                                v-if="userMenu"
                                class="absolute right-0 mt-2 w-60 origin-top-right animate-scale-in rounded-2xl border border-slate-200 bg-white p-2 shadow-lift"
                            >
                                <div class="border-b border-slate-100 px-3 py-2.5">
                                    <p class="text-sm font-semibold text-slate-800">{{ user?.name }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ user?.email }}</p>
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        <span v-for="role in roles" :key="role" class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-700 ring-1 ring-inset ring-brand-100">{{ role }}</span>
                                    </div>
                                </div>
                                <Link :href="route('profile.edit')" class="mt-1 block rounded-lg px-3 py-2 text-sm text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                                    Profile settings
                                </Link>
                                <Link :href="route('logout')" method="post" as="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-rose-600 transition hover:bg-rose-50">
                                    <LogOut class="h-4 w-4" /> Sign out
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="pointer-events-none fixed right-4 top-20 z-50 flex w-80 flex-col gap-2">
                <div
                    v-if="flash.success"
                    class="pointer-events-auto flex items-start gap-2.5 overflow-hidden rounded-xl border border-emerald-200 bg-emerald-50/95 px-4 py-3 text-sm text-emerald-800 shadow-card backdrop-blur animate-fade-up"
                >
                    <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                    <span>{{ flash.success }}</span>
                </div>
                <div
                    v-if="flash.error"
                    class="pointer-events-auto flex items-start gap-2.5 overflow-hidden rounded-xl border border-rose-200 bg-rose-50/95 px-4 py-3 text-sm text-rose-800 shadow-card backdrop-blur animate-fade-up"
                >
                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-rose-500" />
                    <span>{{ flash.error }}</span>
                </div>
            </div>

            <main class="erp-content relative z-10 mx-auto max-w-[1500px] px-4 py-7 sm:px-6 lg:px-8">
                <slot />
            </main>

            <footer class="relative border-t border-slate-200/70 bg-white/40 px-6 py-4 text-center text-[11px] text-slate-400 backdrop-blur">
                <span class="font-medium text-slate-500">Alam Buttons Ltd.</span>
                <span class="mx-2 text-slate-300">·</span>
                Manufacturing ERP
                <span class="mx-2 text-slate-300">·</span>
                1 GG = 1,728 pieces
            </footer>
        </div>
    </div>
</template>
