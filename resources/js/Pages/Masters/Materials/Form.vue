<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{ material: any | null; categories: any[]; uoms: string[] }>();
const editing = computed(() => !!props.material);

const form = useForm({
    code: props.material?.code ?? '',
    name: props.material?.name ?? '',
    material_category_id: props.material?.material_category_id ?? null,
    uom: props.material?.uom ?? 'kg',
    standard_cost: props.material?.standard_cost ?? 0,
    current_stock: props.material?.current_stock ?? 0,
    reorder_level: props.material?.reorder_level ?? 0,
    is_active: props.material?.is_active ?? true,
});

const submit = () => {
    if (editing.value) form.put(route('materials.update', props.material.id));
    else form.post(route('materials.store'));
};

const inputClass = 'mt-1 block w-full erp-input text-sm';
</script>

<template>
    <Head :title="editing ? 'Edit Material' : 'New Material'" />
    <ErpLayout :title="editing ? 'Edit Material' : 'New Material'">
        <PageHeader :title="editing ? 'Edit Material' : 'New Material'" subtitle="Raw material or consumable with stock and reorder control." />
        <form class="space-y-6" @submit.prevent="submit">
            <section class="erp-card p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="text-xs font-medium text-slate-600">Code *</label>
                        <input v-model="form.code" :class="inputClass" placeholder="UPR" />
                        <p v-if="form.errors.code" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="text-xs font-medium text-slate-600">Name *</label>
                        <input v-model="form.name" :class="inputClass" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Category</label>
                        <select v-model="form.material_category_id" :class="inputClass">
                            <option :value="null">— None —</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Unit of Measure *</label>
                        <select v-model="form.uom" :class="inputClass">
                            <option v-for="uom in uoms" :key="uom" :value="uom">{{ uom }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Standard Cost *</label>
                        <input v-model="form.standard_cost" type="number" step="0.0001" min="0" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Current Stock *</label>
                        <input v-model="form.current_stock" type="number" step="0.0001" min="0" :class="inputClass" />
                        <p class="mt-1 text-[11px] text-slate-400">Use stock adjustments for operational changes; this is the opening balance.</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Reorder Level *</label>
                        <input v-model="form.reorder_level" type="number" step="0.0001" min="0" :class="inputClass" />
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
                    {{ editing ? 'Save Changes' : 'Create Material' }}
                </button>
                <Link :href="route('materials.index')" class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700">Cancel</Link>
            </div>
        </form>
    </ErpLayout>
</template>
