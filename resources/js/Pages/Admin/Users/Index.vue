<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Search, Shield, UserCheck, UserX, Users } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import Pagination from '@/Components/Ui/Pagination.vue';

const props = defineProps<{
    users: any;
    filters: { search?: string; role?: string };
    roles: string[];
}>();

const search = ref(props.filters.search ?? '');
const selectedRole = ref(props.filters.role ?? '');

const filter = () => {
    router.get(
        route('users.index'),
        { search: search.value, role: selectedRole.value },
        { preserveState: true, replace: true }
    );
};

const resetFilter = () => {
    search.value = '';
    selectedRole.value = '';
    filter();
};

const roleBadgeColor = (roleName: string) => {
    if (['Admin', 'Managing Director'].includes(roleName)) return 'bg-rose-50 text-rose-700 ring-rose-200';
    if (['Marketing', 'Merchandiser'].includes(roleName)) return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
    if (['Production', 'Production Manager'].includes(roleName)) return 'bg-indigo-50 text-indigo-700 ring-indigo-200';
    return 'bg-slate-50 text-slate-700 ring-slate-200';
};

const deactivateUser = (u: any) => {
    if (confirm(`Deactivate user "${u.name}" (${u.email})?`)) {
        router.delete(route('users.destroy', u.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="User Management" />
    <ErpLayout title="User Management">
        <PageHeader title="User Management" subtitle="Manage factory team accounts, department assignments and role-based permissions.">
            <template #actions>
                <Link :href="route('users.create')" class="btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-semibold text-white">
                    <Plus class="h-4 w-4" /> Create User
                </Link>
            </template>
        </PageHeader>

        <!-- Search & Filter Controls -->
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <div class="relative min-w-[240px] flex-1 sm:max-w-xs">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search by name, email, designation..."
                    class="h-9.5 w-full rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-sm text-slate-700 placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-100"
                    @keyup.enter="filter"
                />
            </div>

            <select
                v-model="selectedRole"
                class="h-9.5 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:ring-4 focus:ring-brand-100"
                @change="filter"
            >
                <option value="">All Roles</option>
                <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
            </select>

            <button
                type="button"
                class="btn-secondary h-9.5 px-3.5 text-xs font-semibold text-slate-700"
                @click="filter"
            >
                Search
            </button>
            <button
                v-if="search || selectedRole"
                type="button"
                class="text-xs font-medium text-slate-500 hover:text-slate-800"
                @click="resetFilter"
            >
                Clear
            </button>
        </div>

        <div class="erp-panel">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Employee</th>
                            <th class="px-4 py-3">Role &amp; Access</th>
                            <th class="px-4 py-3">Department</th>
                            <th class="px-4 py-3">Designation</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-bold text-slate-700">
                                        {{ u.name.charAt(0) }}
                                    </span>
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ u.name }}</p>
                                        <p class="text-xs text-slate-500">{{ u.email }}</p>
                                        <span v-if="u.employee_code" class="font-mono text-[10px] text-slate-400">{{ u.employee_code }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="role in u.roles"
                                        :key="role.id"
                                        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                        :class="roleBadgeColor(role.name)"
                                    >
                                        <Shield class="h-3 w-3" />
                                        {{ role.name }}
                                    </span>
                                    <span v-if="!u.roles.length" class="text-xs text-slate-400">No role</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ u.department?.name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ u.designation ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="u.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                >
                                    <component :is="u.is_active ? UserCheck : UserX" class="h-3 w-3" />
                                    {{ u.is_active ? 'Active' : 'Deactivated' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <Link
                                        :href="route('users.edit', u.id)"
                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 shadow-sm hover:bg-slate-50"
                                    >
                                        Edit User
                                    </Link>
                                    <button
                                        v-if="u.is_active"
                                        type="button"
                                        class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-medium text-rose-600 shadow-sm hover:bg-rose-50"
                                        @click="deactivateUser(u)"
                                    >
                                        Deactivate
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!users.data.length">
                            <td colspan="6" class="px-4 py-12 text-center text-sm text-slate-400">
                                No users found matching your search.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="users.links" :from="users.from" :to="users.to" :total="users.total" />
        </div>
    </ErpLayout>
</template>
