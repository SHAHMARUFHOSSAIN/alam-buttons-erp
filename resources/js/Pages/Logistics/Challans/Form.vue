<script setup lang="ts">
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import StatusBadge from '@/Components/Ui/StatusBadge.vue';

const props = defineProps<{ orders: any[]; selectedOrderId: number | null }>();

const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    sales_order_id: props.selectedOrderId ?? null,
    accounts_clearance_id: null as number | null,
    challan_date: today,
    vehicle_number: '',
    driver_name: '',
    driver_phone: '',
    total_cartons: 0,
    remarks: '',
    items: [] as { sales_order_item_id: number | null; quantity_gg: number; unit_price_per_gg: number; finished_good_lot_id: number | null; remarks: string }[],
});

const selectedOrder = computed(() => props.orders.find((order) => order.id === form.sales_order_id));
const lotOptions = (itemId: number | null) => (selectedOrder.value?.lots ?? []).filter((lot: any) => lot.sales_order_item_id === itemId);
const totalGg = computed(() => form.items.reduce((sum, item) => sum + Number(item.quantity_gg), 0));
const totalPieces = computed(() => Math.round(totalGg.value * 1728));

watch(selectedOrder, (order) => {
    if (!order) {
        form.items = [];
        form.accounts_clearance_id = null;
        return;
    }
    form.accounts_clearance_id = order.clearance?.id ?? null;
    form.items = order.items
        .filter((item: any) => Number(item.remaining_gg) > 0)
        .map((item: any) => ({
            sales_order_item_id: item.id,
            quantity_gg: Number(item.remaining_gg),
            unit_price_per_gg: Number(item.unit_price_per_gg),
            finished_good_lot_id: null,
            remarks: '',
        }));
}, { immediate: true });

const addItem = () => {
    const first = selectedOrder.value?.items?.[0];
    form.items.push({
        sales_order_item_id: first?.id ?? null,
        quantity_gg: 0,
        unit_price_per_gg: Number(first?.unit_price_per_gg ?? 0),
        finished_good_lot_id: null,
        remarks: '',
    });
};
const removeItem = (index: number) => form.items.splice(index, 1);
const onItemChange = (index: number) => {
    const line = form.items[index];
    const source = selectedOrder.value?.items?.find((item: any) => item.id === line.sales_order_item_id);
    if (source) {
        line.unit_price_per_gg = Number(source.unit_price_per_gg);
        line.quantity_gg = Number(source.remaining_gg);
    }
};

const submit = () => form.post(route('challans.store'));
const inputClass = 'mt-1 block w-full erp-input text-sm';
</script>

<template>
    <Head title="New Delivery Challan" />
    <ErpLayout title="New Delivery Challan">
        <PageHeader title="New Delivery Challan" subtitle="Accounts-cleared dispatch against remaining order quantities." />
        <form class="space-y-6" @submit.prevent="submit">
            <section class="erp-card p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="lg:col-span-2">
                        <label class="text-xs font-medium text-slate-600">Sales Order *</label>
                        <select v-model="form.sales_order_id" :class="inputClass">
                            <option :value="null">— Select order —</option>
                            <option v-for="order in orders" :key="order.id" :value="order.id">
                                {{ order.order_number }} · {{ order.customer?.company_name }} · {{ order.items.length }} open line(s)
                            </option>
                        </select>
                        <p v-if="form.errors.sales_order_id" class="mt-1 text-xs text-rose-600">{{ form.errors.sales_order_id }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Challan Date *</label>
                        <input v-model="form.challan_date" type="date" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Total Cartons</label>
                        <input v-model="form.total_cartons" type="number" min="0" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Vehicle Number</label>
                        <input v-model="form.vehicle_number" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Driver Name</label>
                        <input v-model="form.driver_name" :class="inputClass" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-slate-600">Driver Phone</label>
                        <input v-model="form.driver_phone" :class="inputClass" />
                    </div>
                    <div class="lg:col-span-2">
                        <label class="text-xs font-medium text-slate-600">Remarks</label>
                        <input v-model="form.remarks" :class="inputClass" />
                    </div>
                </div>

                <div v-if="selectedOrder" class="mt-4 flex flex-wrap items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    <span class="font-medium">Clearance:</span>
                    <template v-if="selectedOrder.clearance">
                        <StatusBadge :status="selectedOrder.clearance.status" />
                        <span>{{ selectedOrder.clearance.clearance_number }}</span>
                        <span v-if="selectedOrder.clearance.block_reason" class="text-rose-600">{{ selectedOrder.clearance.block_reason }}</span>
                    </template>
                    <span v-else class="text-rose-600">No clearance evaluated — dispatch will be rejected.</span>
                    <span class="ml-auto">Payment terms: {{ selectedOrder.payment_terms }}</span>
                </div>
                <p v-if="form.errors.accounts_clearance_id" class="mt-2 text-xs text-rose-600">{{ form.errors.accounts_clearance_id }}</p>
            </section>

            <section v-if="selectedOrder" class="erp-card">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                    <h2 class="text-sm font-semibold text-slate-800">Dispatch Lines</h2>
                    <button type="button" class="inline-flex items-center gap-1 btn-secondary px-3 py-1.5 text-xs font-medium text-slate-700" @click="addItem"><Plus class="h-3.5 w-3.5" /> Add line</button>
                </div>
                <div class="space-y-3 p-4">
                    <div v-for="(line, index) in form.items" :key="index" class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3 sm:grid-cols-2 lg:grid-cols-6">
                        <div class="lg:col-span-2">
                            <label class="text-[11px] font-medium text-slate-500">Order line</label>
                            <select v-model="line.sales_order_item_id" :class="inputClass" @change="onItemChange(index)">
                                <option :value="null">— Select —</option>
                                <option v-for="item in selectedOrder.items" :key="item.id" :value="item.id">
                                    {{ item.button_style_code }} · {{ item.color_code }} · remaining {{ Number(item.remaining_gg).toFixed(4) }} GG
                                </option>
                            </select>
                        </div>
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="text-[11px] font-medium text-slate-500">Quantity GG</label>
                                <span class="text-[10px] text-slate-400">Can include buffer</span>
                            </div>
                            <input v-model="line.quantity_gg" type="number" step="0.0001" min="0.0001" :class="inputClass" />
                        </div>
                        <div>
                            <label class="text-[11px] font-medium text-slate-500">Price / GG</label>
                            <input v-model="line.unit_price_per_gg" type="number" step="0.01" min="0" :class="inputClass" />
                        </div>
                        <div>
                            <label class="text-[11px] font-medium text-slate-500">Finished lot</label>
                            <select v-model="line.finished_good_lot_id" :class="inputClass">
                                <option :value="null">— Auto / none —</option>
                                <option v-for="lot in lotOptions(line.sales_order_item_id)" :key="lot.id" :value="lot.id">
                                    {{ lot.lot_number }} (avail: {{ (Number(lot.total_pieces_produced)/1728).toFixed(2) }} GG)
                                </option>
                            </select>
                        </div>
                        <div class="flex items-end gap-2">
                            <div class="flex-1">
                                <label class="text-[11px] font-medium text-slate-500">Line total</label>
                                <p class="mt-2 text-sm font-semibold">{{ (Number(line.quantity_gg) * Number(line.unit_price_per_gg)).toFixed(2) }}</p>
                            </div>
                            <button type="button" class="text-rose-500 hover:text-rose-700" @click="removeItem(index)"><Trash2 class="h-4 w-4" /></button>
                        </div>
                    </div>
                    <p v-if="!form.items.length" class="text-sm text-slate-400">No open lines on this order.</p>
                </div>
                <div class="flex justify-end gap-6 border-t border-slate-100 px-4 py-3 text-sm">
                    <span class="text-slate-500">Total: <span class="font-semibold text-slate-800">{{ totalGg.toFixed(4) }} GG</span></span>
                    <span class="text-slate-500">Pieces: <span class="font-semibold text-slate-800">{{ totalPieces.toLocaleString() }}</span></span>
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button type="submit" :disabled="form.processing" class="btn-primary px-4 py-2 text-sm font-medium text-white disabled:opacity-50">Prepare Challan</button>
                <Link :href="route('challans.index')" class="btn-secondary px-4 py-2 text-sm font-medium text-slate-700">Cancel</Link>
            </div>
        </form>
    </ErpLayout>
</template>
