<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Head, Link } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{
    user?: any;
    departments: any[];
    roles: Record<string, string>;
}>();

const isEdit = Boolean(props.user);

const marketingDept = props.departments.find((d) => d.code === 'MKT' || d.name.toLowerCase() === 'marketing');

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    employee_code: props.user?.employee_code ?? '',
    department_id: props.user?.department_id ?? (marketingDept?.id ?? props.departments[0]?.id ?? null),
    designation: props.user?.designation ?? '',
    phone: props.user?.phone ?? '',
    role: props.user?.role ?? 'Marketing',
    password: '',
    is_active: props.user?.is_active ?? true,
});

const showNewDept = ref(false);
const deptForm = useForm({
    name: '',
    code: '',
});

const createDepartment = () => {
    deptForm.post(route('users.departments.store'), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            showNewDept.value = false;
            const created = props.departments.find(
                (d) => d.name.toLowerCase() === deptForm.name.trim().toLowerCase()
            );
            if (created) {
                form.department_id = created.id;
            }
            deptForm.reset();
        },
    });
};

const submit = () => {
    if (isEdit) {
        form.put(route('users.update', props.user.id));
    } else {
        form.post(route('users.store'));
    }
};

const inputClass = 'mt-1 block w-full erp-input text-sm';
</script>

<template>
    <Head :title="isEdit ? `Edit User: ${user.name}` : 'Create New User'" />
    <ErpLayout :title="isEdit ? 'Edit User' : 'Create User'">
        <PageHeader
            :title="isEdit ? `Edit User: ${user.name}` : 'Create New User'"
            :subtitle="isEdit ? 'Update employee role, department and credentials.' : 'Add a new team member and assign their restricted role.'"
        >
            <template #actions>
                <Link :href="route('users.index')" class="btn-secondary px-3.5 py-2 text-sm font-medium text-slate-700">
                    &larr; Back to Users
                </Link>
            </template>
        </PageHeader>

        <div class="mx-auto max-w-3xl">
            <form class="space-y-6" @submit.prevent="submit">
                <section class="erp-card p-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-800">1. Basic Information</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="text-xs font-semibold text-slate-700">Full Name *</label>
                            <input v-model="form.name" type="text" placeholder="e.g. Tanvir Ahmed" required :class="inputClass" />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="text-xs font-semibold text-slate-700">Email Address (Login Username) *</label>
                            <input v-model="form.email" type="email" placeholder="tanvir@alambuttons.com" required :class="inputClass" />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label class="text-xs font-semibold text-slate-700">Employee Code / ID</label>
                            <input v-model="form.employee_code" type="text" placeholder="e.g. MKT-002" :class="inputClass" />
                            <p v-if="form.errors.employee_code" class="mt-1 text-xs text-rose-600">{{ form.errors.employee_code }}</p>
                        </div>

                        <div>
                            <label class="text-xs font-semibold text-slate-700">Phone Number</label>
                            <input v-model="form.phone" type="text" placeholder="+880 1819-000000" :class="inputClass" />
                            <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p>
                        </div>

                        <div>
                            <label class="text-xs font-semibold text-slate-700">Designation / Title</label>
                            <input v-model="form.designation" type="text" placeholder="e.g. Merchandiser / Floor Supervisor" :class="inputClass" />
                            <p v-if="form.errors.designation" class="mt-1 text-xs text-rose-600">{{ form.errors.designation }}</p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-semibold text-slate-700">Department</label>
                                <button
                                    type="button"
                                    class="text-[11px] font-semibold text-brand-600 hover:text-brand-700"
                                    @click="showNewDept = !showNewDept"
                                >
                                    {{ showNewDept ? 'Close' : '+ Add Department' }}
                                </button>
                            </div>
                            <select v-model="form.department_id" :class="inputClass">
                                <option :value="null">-- Select Department --</option>
                                <option v-for="dept in departments" :key="dept.id" :value="dept.id">{{ dept.name }} ({{ dept.code }})</option>
                            </select>
                            <p v-if="form.errors.department_id" class="mt-1 text-xs text-rose-600">{{ form.errors.department_id }}</p>

                            <div v-if="showNewDept" class="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
                                <p class="text-[11px] font-semibold text-slate-700">Quick Add Department</p>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <input
                                        v-model="deptForm.name"
                                        type="text"
                                        placeholder="Department name (e.g. Marketing)"
                                        class="flex-1 erp-input text-xs"
                                    />
                                    <input
                                        v-model="deptForm.code"
                                        type="text"
                                        placeholder="Code (e.g. MKT)"
                                        class="w-full sm:w-28 erp-input text-xs font-mono uppercase"
                                    />
                                    <button
                                        type="button"
                                        :disabled="deptForm.processing || !deptForm.name.trim()"
                                        class="btn-primary px-3 py-1.5 text-xs font-semibold text-white disabled:opacity-50"
                                        @click="createDepartment"
                                    >
                                        Save
                                    </button>
                                </div>
                                <p v-if="deptForm.errors.name" class="text-[11px] text-rose-600">{{ deptForm.errors.name }}</p>
                                <p v-if="deptForm.errors.code" class="text-[11px] text-rose-600">{{ deptForm.errors.code }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Role Selection Section -->
                <section class="erp-card p-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-800">2. Assign Role &amp; Permission Access *</h2>
                    <p class="mt-1 text-xs text-slate-500">Each role strictly limits what the employee can see and operate.</p>

                    <div class="mt-4 space-y-3">
                        <label
                            v-for="(desc, roleKey) in roles"
                            :key="roleKey"
                            class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                            :class="form.role === roleKey ? 'border-brand-500 bg-brand-50/40 ring-2 ring-brand-200' : 'border-slate-200 hover:bg-slate-50'"
                        >
                            <input v-model="form.role" type="radio" :value="roleKey" class="mt-1 text-brand-600 focus:ring-brand-500" />
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ roleKey }}</p>
                                <p class="text-xs text-slate-600">{{ desc }}</p>
                            </div>
                        </label>
                    </div>
                    <p v-if="form.errors.role" class="mt-2 text-xs text-rose-600">{{ form.errors.role }}</p>
                </section>

                <!-- Password and Security -->
                <section class="erp-card p-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-800">3. Credentials &amp; Account Status</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold text-slate-700">
                                {{ isEdit ? 'New Password (Leave blank to keep existing)' : 'Password *' }}
                            </label>
                            <input
                                v-model="form.password"
                                type="password"
                                :placeholder="isEdit ? '••••••••' : 'Minimum 6 characters'"
                                :required="!isEdit"
                                :class="inputClass"
                            />
                            <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                        </div>

                        <div class="flex items-center pt-6">
                            <label class="inline-flex cursor-pointer items-center gap-2">
                                <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" />
                                <span class="text-sm font-medium text-slate-700">Account is Active (Can Login)</span>
                            </label>
                        </div>
                    </div>
                </section>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <Link :href="route('users.index')" class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700">
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="btn-primary px-6 py-2 text-sm font-semibold text-white shadow-sm disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving...' : (isEdit ? 'Update User' : 'Create User') }}
                    </button>
                </div>
            </form>
        </div>
    </ErpLayout>
</template>
