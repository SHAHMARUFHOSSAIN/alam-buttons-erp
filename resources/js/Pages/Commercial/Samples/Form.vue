<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ImagePlus, X } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

const props = defineProps<{ customers: any[]; sample?: any | null }>();
const editing = computed(() => Boolean(props.sample));

const formatDate = (val: string | null | undefined) => (val ? String(val).slice(0, 10) : '');

const form = useForm({
    customer_id: props.sample?.customer_id ?? (null as number | null),
    style_code: props.sample?.style_code ?? '',
    button_type: props.sample?.button_type ?? 'polyester_sheet',
    ligne: props.sample?.ligne ?? 24,
    holes: props.sample?.holes ?? '2_hole',
    color_name: props.sample?.color_name ?? '',
    finish: props.sample?.finish ?? 'matte',
    requested_quantity_pieces: props.sample?.requested_quantity_pieces ?? 100,
    target_price_per_gg: props.sample?.target_price_per_gg ?? 0,
    due_date: formatDate(props.sample?.due_date),
    remarks: props.sample?.remarks ?? '',
    image: null as File | null,
    remove_image: false,
});

const imageInput = ref<HTMLInputElement | null>(null);
const imagePreview = ref<string | null>(props.sample?.image_url ?? null);

const onImageChange = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.image = file;
    form.remove_image = false;
    if (imagePreview.value && imagePreview.value.startsWith('blob:')) URL.revokeObjectURL(imagePreview.value);
    imagePreview.value = file ? URL.createObjectURL(file) : (props.sample?.image_url ?? null);
};

const clearImage = () => {
    form.image = null;
    form.remove_image = Boolean(props.sample?.image_url);
    if (imagePreview.value && imagePreview.value.startsWith('blob:')) URL.revokeObjectURL(imagePreview.value);
    imagePreview.value = null;
    if (imageInput.value) imageInput.value.value = '';
};

const submit = () => {
    if (editing.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('samples.update', props.sample.id));
    } else {
        form.post(route('samples.store'));
    }
};
const inputClass = 'mt-1 block w-full erp-input text-sm';
</script>

<template>
    <Head :title="editing ? `Edit Sample ${sample.sample_number}` : 'New Sample Request'" />
    <ErpLayout :title="editing ? `Edit ${sample.sample_number}` : 'New Sample Request'">
        <PageHeader
            :title="editing ? `Edit Sample ${sample.sample_number}` : 'New Sample Request'"
            :subtitle="editing ? 'Update buyer sample specification, target price, or reference image.' : 'Log a buyer development request for the lab.'"
        />
        <form class="space-y-6" @submit.prevent="submit">
            <section class="erp-card p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <label class="text-xs font-medium text-slate-600">Customer *</label>
                        <select v-model="form.customer_id" :class="inputClass">
                            <option :value="null">— Select buyer —</option>
                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.company_name }} ({{ customer.buyer_code }})</option>
                        </select>
                        <p v-if="form.errors.customer_id" class="mt-1 text-xs text-rose-600">{{ form.errors.customer_id }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Style Code *</label>
                        <input v-model="form.style_code" :class="inputClass" />
                        <p v-if="form.errors.style_code" class="mt-1 text-xs text-rose-600">{{ form.errors.style_code }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Button Type *</label>
                        <input v-model="form.button_type" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Ligne *</label>
                        <input v-model="form.ligne" type="number" step="0.5" min="1" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Holes *</label>
                        <input v-model="form.holes" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Colour Name</label>
                        <input v-model="form.color_name" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Finish *</label>
                        <input v-model="form.finish" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Requested Pieces *</label>
                        <input v-model="form.requested_quantity_pieces" type="number" min="1" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Target Price / GG *</label>
                        <input v-model="form.target_price_per_gg" type="number" step="0.01" min="0" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Due Date</label>
                        <input v-model="form.due_date" type="date" :class="inputClass" />
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="text-xs font-medium text-slate-600">Reference Image</label>
                        <div class="mt-1 flex flex-wrap items-center gap-3">
                            <label class="inline-flex cursor-pointer items-center gap-1.5 btn-secondary px-3 py-2 text-xs font-medium text-slate-700">
                                <ImagePlus class="h-4 w-4" /> Choose image
                                <input ref="imageInput" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="onImageChange" />
                            </label>
                            <button v-if="form.image || imagePreview" type="button" class="inline-flex items-center gap-1 text-xs font-medium text-rose-600 hover:text-rose-800" @click="clearImage">
                                <X class="h-3.5 w-3.5" /> Remove
                            </button>
                            <span v-if="form.image" class="text-xs text-slate-500">{{ form.image.name }}</span>
                        </div>
                        <div v-if="imagePreview" class="mt-3">
                            <img :src="imagePreview" alt="Sample reference preview" class="h-40 w-full max-w-xs rounded-lg border border-slate-200 object-cover" />
                        </div>
                        <p class="mt-1 text-xs text-slate-400">JPG, PNG or WEBP up to 4 MB. This image carries over to the sales order.</p>
                        <p v-if="form.errors.image" class="mt-1 text-xs text-rose-600">{{ form.errors.image }}</p>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="text-xs font-medium text-slate-600">Remarks</label>
                        <textarea v-model="form.remarks" rows="2" :class="inputClass" />
                    </div>
                </div>
            </section>
            <div class="flex items-center gap-2">
                <button type="submit" :disabled="form.processing" class="btn-primary px-4 py-2 text-sm font-medium text-white disabled:opacity-50">
                    {{ editing ? 'Save Sample Changes' : 'Create Sample Request' }}
                </button>
                <Link :href="editing ? route('samples.show', sample.id) : route('samples.index')" class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700">Cancel</Link>
            </div>
        </form>
    </ErpLayout>
</template>
