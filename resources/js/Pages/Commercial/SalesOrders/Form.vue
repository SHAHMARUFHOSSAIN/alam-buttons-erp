<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ImagePlus, Plus, Trash2, X } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';

interface OrderLineForm {
    _key: string;
    product_id: number | null;
    sample_request_id: number | null;
    existing_image_path: string | null;
    existing_image_url: string | null;
    image: File | null;
    button_style_code: string;
    button_type: string;
    ligne: number;
    holes: string;
    color_code: string;
    color_name: string;
    finish: string;
    quantity_gg: number;
    unit_price_per_gg: number;
    remarks: string;
}

const props = defineProps<{ order?: any | null; customers: any[]; products: any[]; samples: any[]; paymentTerms: string[] }>();
const editing = computed(() => Boolean(props.order));

const today = new Date().toISOString().slice(0, 10);
const formatDate = (val: string | null | undefined) => (val ? String(val).slice(0, 10) : today);
const nextKey = () => `${Date.now()}-${Math.random().toString(36).slice(2)}`;
const emptyItem = (): OrderLineForm => ({
    _key: nextKey(),
    product_id: null,
    sample_request_id: null,
    existing_image_path: null,
    existing_image_url: null,
    image: null,
    button_style_code: '',
    button_type: 'polyester_sheet',
    ligne: 24,
    holes: '2_hole',
    color_code: '',
    color_name: '',
    finish: 'matte',
    quantity_gg: 1,
    unit_price_per_gg: 0,
    remarks: '',
});

const initialItems: OrderLineForm[] = props.order?.items?.length
    ? props.order.items.map((it: any): OrderLineForm => ({
          _key: nextKey(),
          product_id: it.product_id ?? null,
          sample_request_id: it.sample_request_id ?? null,
          existing_image_path: it.image_path ?? null,
          existing_image_url: it.image_url ?? null,
          image: null,
          button_style_code: it.button_style_code ?? '',
          button_type: it.button_type ?? 'polyester_sheet',
          ligne: Number(it.ligne ?? 24),
          holes: it.holes ?? '2_hole',
          color_code: it.color_code ?? '',
          color_name: it.color_name ?? '',
          finish: it.finish ?? 'matte',
          quantity_gg: Number(it.quantity_gg ?? 1),
          unit_price_per_gg: Number(it.unit_price_per_gg ?? 0),
          remarks: it.remarks ?? '',
      }))
    : [emptyItem()];

const imagePreviews = ref<Record<string, string>>({});

const sampleFor = (id: number | null) => (id ? props.samples.find((sample) => sample.id === id) : null);

const imagePreview = (item: any) => {
    if (imagePreviews.value[item._key]) return imagePreviews.value[item._key];
    if (item.existing_image_url) return item.existing_image_url;
    return sampleFor(item.sample_request_id)?.image_url ?? null;
};

const onImageChange = (item: any, event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    if (imagePreviews.value[item._key]) {
        URL.revokeObjectURL(imagePreviews.value[item._key]);
        delete imagePreviews.value[item._key];
    }

    item.image = file;

    if (file) imagePreviews.value[item._key] = URL.createObjectURL(file);
};

const clearImage = (item: any) => {
    item.image = null;

    if (imagePreviews.value[item._key]) {
        URL.revokeObjectURL(imagePreviews.value[item._key]);
        delete imagePreviews.value[item._key];
    }

    const input = document.getElementById(`item-image-${item._key}`) as HTMLInputElement | null;
    if (input) input.value = '';
};

const applySample = (index: number) => {
    const item = form.items[index];
    const sample = sampleFor(item.sample_request_id);

    if (!sample) return;

    item.button_style_code = sample.style_code;
    item.button_type = sample.button_type;
    item.ligne = sample.ligne;
    item.holes = sample.holes;
    item.color_name = sample.color_name ?? '';
    item.finish = sample.finish;
};

const form = useForm({
    customer_id: props.order?.customer_id ?? (null as number | null),
    customer_po_number: props.order?.customer_po_number ?? '',
    order_date: formatDate(props.order?.order_date),
    delivery_due_date: formatDate(props.order?.delivery_due_date),
    payment_terms: props.order?.payment_terms ?? 'Advance',
    currency: props.order?.currency ?? 'USD',
    discount_amount: Number(props.order?.discount_amount ?? 0),
    tax_amount: Number(props.order?.tax_amount ?? 0),
    remarks: props.order?.remarks ?? '',
    items: initialItems,
});

const samplesForCustomer = computed(() => {
    if (!form.customer_id) return props.samples;
    return props.samples.filter((sample) => sample.customer_id === form.customer_id);
});

const subtotal = computed(() => form.items.reduce((sum: number, item: OrderLineForm) => sum + Number(item.quantity_gg) * Number(item.unit_price_per_gg), 0));
const total = computed(() => Math.max(0, subtotal.value - Number(form.discount_amount) + Number(form.tax_amount)));
const money = (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value ?? 0);
const pieces = (gg: number) => new Intl.NumberFormat('en-US').format(Math.round(Number(gg) * 1728));
const errorFor = (key: string): string | undefined => (form.errors as Record<string, string | undefined>)[key];

const addItem = () => form.items.push(emptyItem());
const removeItem = (index: number) => {
    if (form.items.length > 1) form.items.splice(index, 1);
};

const applyProduct = (index: number) => {
    const product = props.products.find((p) => p.id === form.items[index].product_id);
    if (!product) return;
    const item = form.items[index];
    item.button_style_code = product.style_code;
    item.button_type = product.button_type;
    item.ligne = product.ligne;
    item.holes = product.holes;
    item.finish = product.finish;
    item.unit_price_per_gg = product.default_price_per_gg;
    if (product.color) {
        item.color_code = product.color.code;
        item.color_name = product.color.name;
    }
};

const onCustomerChange = () => {
    const customer = props.customers.find((c) => c.id === form.customer_id);
    if (customer) form.currency = customer.currency ?? 'USD';

    form.items.forEach((item: OrderLineForm) => {
        const sample = sampleFor(item.sample_request_id);
        if (sample && sample.customer_id !== form.customer_id) item.sample_request_id = null;
    });
};

const submit = () => {
    if (editing.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(route('sales-orders.update', props.order.id));
    } else {
        form.post(route('sales-orders.store'));
    }
};

const inputClass = 'mt-1 block w-full erp-input text-sm';
</script>

<template>
    <Head :title="editing ? `Edit ${order.order_number}` : 'New Sales Order'" />
    <ErpLayout :title="editing ? `Edit ${order.order_number}` : 'New Sales Order'">
        <PageHeader
            :title="editing ? `Edit Sales Order ${order.order_number}` : 'New Sales Order'"
            :subtitle="editing ? 'Modify buyer order details, items, quantities, or pricing.' : 'Create a buyer order with GG quantities and conversion to pieces.'"
        />
        <form class="space-y-6" @submit.prevent="submit">
            <section class="erp-card p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="lg:col-span-2">
                        <label class="text-xs font-medium text-slate-600">Customer *</label>
                        <select v-model="form.customer_id" :class="inputClass" @change="onCustomerChange">
                            <option :value="null">— Select buyer —</option>
                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">{{ customer.company_name }} ({{ customer.buyer_code }})</option>
                        </select>
                        <p v-if="form.errors.customer_id" class="mt-1 text-xs text-rose-600">{{ form.errors.customer_id }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Buyer PO No.</label>
                        <input v-model="form.customer_po_number" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Currency</label>
                        <input v-model="form.currency" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Order Date *</label>
                        <input v-model="form.order_date" type="date" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Delivery Due *</label>
                        <input v-model="form.delivery_due_date" type="date" :class="inputClass" />
                        <p v-if="form.errors.delivery_due_date" class="mt-1 text-xs text-rose-600">{{ form.errors.delivery_due_date }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Payment Terms *</label>
                        <select v-model="form.payment_terms" :class="inputClass">
                            <option v-for="term in paymentTerms" :key="term" :value="term">{{ term }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Discount</label>
                        <input v-model="form.discount_amount" type="number" step="0.01" min="0" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Tax</label>
                        <input v-model="form.tax_amount" type="number" step="0.01" min="0" :class="inputClass" />
                    </div>
                </div>
                <div class="mt-4">
                    <label class="text-xs font-medium text-slate-600">Remarks</label>
                    <textarea v-model="form.remarks" rows="2" :class="inputClass" />
                </div>
            </section>

            <section class="erp-card">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-800">Order Lines</h2>
                    <button type="button" class="inline-flex items-center gap-1 btn-secondary px-3 py-1.5 text-xs font-medium text-slate-700" @click="addItem">
                        <Plus class="h-3.5 w-3.5" /> Add line
                    </button>
                </div>
                <p v-if="form.errors.items" class="px-4 pt-3 text-xs text-rose-600">{{ form.errors.items }}</p>
                <div class="space-y-4 p-4">
                    <div v-for="(item, index) in form.items" :key="item._key" class="rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                        <div class="mb-2 flex items-center justify-between">
                            <p class="text-xs font-semibold text-slate-500">Line {{ index + 1 }}</p>
                            <button type="button" class="text-rose-500 hover:text-rose-700" :disabled="form.items.length === 1" @click="removeItem(index)">
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="lg:col-span-2">
                                <label class="text-[11px] font-medium text-slate-500">Sample reference</label>
                                <select v-model="item.sample_request_id" :class="inputClass" @change="applySample(index)">
                                    <option :value="null">— None —</option>
                                    <option v-for="sample in samplesForCustomer" :key="sample.id" :value="sample.id">
                                        {{ sample.sample_number }} · {{ sample.style_code }} · {{ sample.customer?.company_name }}
                                    </option>
                                </select>
                                <p class="mt-1 text-[11px] text-slate-400">Selecting a sample copies its spec and image into this line.</p>
                                <p v-if="errorFor(`items.${index}.sample_request_id`)" class="mt-1 text-xs text-rose-600">{{ errorFor(`items.${index}.sample_request_id`) }}</p>
                            </div>
                            <div class="lg:col-span-2">
                                <label class="text-[11px] font-medium text-slate-500">Reference image</label>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <label class="inline-flex cursor-pointer items-center gap-1.5 btn-secondary px-2.5 py-1.5 text-xs font-medium text-slate-700">
                                        <ImagePlus class="h-3.5 w-3.5" /> Upload
                                        <input :id="`item-image-${item._key}`" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="onImageChange(item, $event)" />
                                    </label>
                                    <button v-if="item.image" type="button" class="inline-flex items-center gap-1 text-xs font-medium text-rose-600 hover:text-rose-800" @click="clearImage(item)">
                                        <X class="h-3.5 w-3.5" /> Remove
                                    </button>
                                    <span v-if="item.image" class="text-[11px] text-slate-500">{{ item.image.name }}</span>
                                </div>
                                <img v-if="imagePreview(item)" :src="imagePreview(item) || undefined" alt="Order line reference" class="mt-2 h-20 w-20 rounded-md border border-slate-200 object-cover" />
                                <p class="mt-1 text-[11px] text-slate-400">Optional. A sample image is used automatically if no upload.</p>
                                <p v-if="errorFor(`items.${index}.image`)" class="mt-1 text-xs text-rose-600">{{ errorFor(`items.${index}.image`) }}</p>
                            </div>
                            <div class="lg:col-span-2">
                                <label class="text-[11px] font-medium text-slate-500">Catalogue product</label>
                                <select v-model="item.product_id" :class="inputClass" @change="applyProduct(index)">
                                    <option :value="null">— Custom / manual —</option>
                                    <option v-for="product in products" :key="product.id" :value="product.id">{{ product.style_code }} · {{ product.color?.name ?? product.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Style code *</label>
                                <input v-model="item.button_style_code" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Button type *</label>
                                <input v-model="item.button_type" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Ligne *</label>
                                <input v-model="item.ligne" type="number" step="0.5" min="1" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Holes *</label>
                                <input v-model="item.holes" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Colour code *</label>
                                <input v-model="item.color_code" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Colour name</label>
                                <input v-model="item.color_name" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Finish *</label>
                                <input v-model="item.finish" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Quantity (GG) *</label>
                                <input v-model="item.quantity_gg" type="number" step="0.0001" min="0.0001" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Price / GG *</label>
                                <input v-model="item.unit_price_per_gg" type="number" step="0.01" min="0" :class="inputClass" />
                            </div>
                            <div>
                                <label class="text-[11px] font-medium text-slate-500">Line total</label>
                                <p class="mt-2 text-sm font-semibold text-slate-800">{{ money(Number(item.quantity_gg) * Number(item.unit_price_per_gg)) }}</p>
                                <p class="text-[11px] text-slate-400">{{ pieces(item.quantity_gg) }} pcs</p>
                            </div>
                        </div>
                        <p v-if="errorFor(`items.${index}.quantity_gg`)" class="mt-2 text-xs text-rose-600">{{ errorFor(`items.${index}.quantity_gg`) }}</p>
                    </div>
                </div>
            </section>

            <section class="erp-card p-5">
                <div class="ml-auto max-w-xs space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-medium">{{ money(subtotal) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Discount</span><span class="font-medium">-{{ money(Number(form.discount_amount)) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Tax</span><span class="font-medium">+{{ money(Number(form.tax_amount)) }}</span></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><span class="font-semibold text-slate-800">Total</span><span class="font-semibold text-slate-900">{{ money(total) }}</span></div>
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button type="submit" :disabled="form.processing" class="btn-primary px-4 py-2 text-sm font-medium text-white disabled:opacity-50">
                    {{ editing ? 'Save Sales Order Changes' : 'Create Sales Order' }}
                </button>
                <Link :href="editing ? route('sales-orders.show', order.id) : route('sales-orders.index')" class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700">Cancel</Link>
            </div>
        </form>
    </ErpLayout>
</template>
