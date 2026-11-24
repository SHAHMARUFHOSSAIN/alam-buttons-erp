<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{
    product: any | null;
    colors: any[];
    categories: any[];
    buttonTypes: string[];
    holeOptions: string[];
    finishes: string[];
}>();
const editing = computed(() => !!props.product);

const form = useForm({
    style_code: props.product?.style_code ?? '',
    name: props.product?.name ?? '',
    button_type: props.product?.button_type ?? 'polyester_sheet',
    ligne: props.product?.ligne ?? 24,
    holes: props.product?.holes ?? '2_hole',
    finish: props.product?.finish ?? 'matte',
    color_id: props.product?.color_id ?? null,
    product_category_id: props.product?.product_category_id ?? null,
    default_price_per_gg: props.product?.default_price_per_gg ?? 0,
    remarks: props.product?.remarks ?? '',
    is_active: props.product?.is_active ?? true,
});

const submit = () => {
    if (editing.value) form.put(route('products.update', props.product.id));
    else form.post(route('products.store'));
};

const inputClass = 'mt-1 block w-full erp-input text-sm';
const label = (value: string) => value.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
</script>

<template>
    <Head :title="editing ? 'Edit Product' : 'New Product'" />
    <ErpLayout :title="editing ? 'Edit Product' : 'New Product'">
        <PageHeader :title="editing ? 'Edit Product' : 'New Product'" subtitle="Catalogue item used across sales orders and recipes." />
        <form class="space-y-6" @submit.prevent="submit">
            <section class="erp-card p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="text-xs font-medium text-slate-600">Style Code *</label>
                        <input v-model="form.style_code" :class="inputClass" placeholder="PB-24-2H" />
                        <p v-if="form.errors.style_code" class="mt-1 text-xs text-rose-600">{{ form.errors.style_code }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Name *</label>
                        <input v-model="form.name" :class="inputClass" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Button Type *</label>
                        <select v-model="form.button_type" :class="inputClass">
                            <option v-for="type in buttonTypes" :key="type" :value="type">{{ label(type) }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Ligne *</label>
                        <input v-model="form.ligne" type="number" step="0.5" min="1" :class="inputClass" />
                        <p v-if="form.errors.ligne" class="mt-1 text-xs text-rose-600">{{ form.errors.ligne }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Holes *</label>
                        <select v-model="form.holes" :class="inputClass">
                            <option v-for="hole in holeOptions" :key="hole" :value="hole">{{ label(hole) }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Finish *</label>
                        <select v-model="form.finish" :class="inputClass">
                            <option v-for="finish in finishes" :key="finish" :value="finish">{{ label(finish) }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Colour</label>
                        <select v-model="form.color_id" :class="inputClass">
                            <option :value="null">— None —</option>
                            <option v-for="color in colors" :key="color.id" :value="color.id">{{ color.code }} · {{ color.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Category</label>
                        <select v-model="form.product_category_id" :class="inputClass">
                            <option :value="null">— None —</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Default Price / GG *</label>
                        <input v-model="form.default_price_per_gg" type="number" step="0.01" min="0" :class="inputClass" />
                        <p v-if="form.errors.default_price_per_gg" class="mt-1 text-xs text-rose-600">{{ form.errors.default_price_per_gg }}</p>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="text-xs font-medium text-slate-600">Remarks</label>
                        <textarea v-model="form.remarks" rows="2" :class="inputClass" />
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-slate-900" /> Active
                    </label>
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button type="submit" :disabled="form.processing" class="btn-primary px-4 py-2 text-sm font-medium text-white disabled:opacity-50">
                    {{ editing ? 'Save Changes' : 'Create Product' }}
                </button>
                <Link :href="route('products.index')" class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700">Cancel</Link>
            </div>
        </form>
    </ErpLayout>
</template>
