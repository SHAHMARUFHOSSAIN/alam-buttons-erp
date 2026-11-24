<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer, FlaskConical, Package, CheckCircle2 } from 'lucide-vue-next';

const props = defineProps<{
    order: any;
}>();

const print = () => window.print();
const goBack = () => window.history.back();

const num = (val: number | string | null | undefined, decimals = 3) =>
    Number(Number(val || 0).toFixed(decimals)).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

const recipe = props.order.recipe;
const item = props.order.sales_order_item;
const batches = (props.order.jobs || []).flatMap((j: any) => j.chemical_batches || []);
const totalMixedResin = batches.reduce((sum: number, b: any) => sum + Number(b.resin_kg || 0), 0);
const totalMixedWeight = batches.reduce((sum: number, b: any) => sum + Number(b.total_mixture_weight_kg || 0), 0);
</script>

<template>
    <Head :title="`Chemical Requisition - ${order.production_order_number}`" />

    <div class="min-h-screen bg-slate-100 py-6 print:bg-white print:py-0">
        <div class="mx-auto max-w-4xl bg-white p-8 shadow sm:rounded-xl print:max-w-none print:p-0 print:shadow-none">
            <!-- Action Toolbar (Hidden during print) -->
            <div class="mb-6 flex items-center justify-between border-b border-slate-200 pb-4 print:hidden">
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50"
                    @click="goBack"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>Back to Production Order</span>
                </button>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500">Official Store Requisition Voucher for Chemical Issuance</span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-rose-700 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-rose-800"
                        @click="print"
                    >
                        <Printer class="h-4 w-4" />
                        <span>Print Store Requisition Slip</span>
                    </button>
                </div>
            </div>

            <!-- Letterhead / Company Header -->
            <header class="flex items-start justify-between border-b-2 border-slate-900 pb-4">
                <div>
                    <h1 class="text-2xl font-black uppercase tracking-wide text-slate-900">ALAM BUTTONS LTD.</h1>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-700">
                        Production Floor &amp; Raw Material Store Issue Voucher
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        BSCIC Industrial Area, Sagarika Road, Pahartali, Chattogram, Bangladesh
                    </p>
                    <p class="text-[11px] text-slate-400">
                        Tel: +880-31-751234 · Store Issue / Material Requisition Dept.
                    </p>
                </div>
                <div class="text-right">
                    <div class="inline-block rounded border-2 border-slate-900 bg-slate-900 px-3 py-1 text-white print:bg-black">
                        <span class="text-xs font-bold uppercase tracking-widest">Chemical Requisition Slip</span>
                    </div>
                    <p class="mt-2 text-lg font-black font-mono text-slate-900">{{ order.production_order_number }}</p>
                    <p class="text-xs text-slate-600">Sales Order: <span class="font-bold text-slate-900">{{ order.sales_order?.order_number }}</span></p>
                    <p class="text-[11px] text-slate-500">Date: <span class="font-medium text-slate-800">{{ order.start_date || new Date().toLocaleDateString('en-GB') }}</span></p>
                    <p class="text-[11px] font-bold uppercase text-indigo-700">Status: {{ order.status?.replace('_', ' ') }}</p>
                </div>
            </header>

            <!-- Order Specification & Production Target -->
            <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                <!-- Order & Buyer Information -->
                <div class="rounded-lg border border-slate-300 p-3">
                    <p class="border-b border-slate-200 pb-1 font-bold uppercase tracking-wider text-slate-700">Order &amp; Button Specification</p>
                    <dl class="mt-2 grid grid-cols-2 gap-y-1.5 text-slate-600">
                        <div>Customer / Buyer:</div>
                        <div class="font-bold text-slate-900">{{ order.sales_order?.customer?.company_name ?? '—' }}</div>
                        <div>Buyer Code:</div>
                        <div class="font-medium text-slate-900">{{ order.sales_order?.customer?.buyer_code ?? '—' }}</div>
                        <div>Button Style:</div>
                        <div class="font-bold font-mono text-slate-900">{{ item?.button_style_code ?? '—' }}</div>
                        <div>Button Type:</div>
                        <div class="capitalize text-slate-900">{{ item?.button_type?.replace(/_/g, ' ') ?? '—' }}</div>
                        <div>Ligne / Holes:</div>
                        <div class="font-semibold text-slate-900">{{ item?.ligne }}L · {{ item?.holes?.replace('_', ' ') }}</div>
                        <div>Color / Finish:</div>
                        <div class="font-medium text-slate-900">{{ item?.color_name || item?.color_code || '—' }} · {{ item?.finish }}</div>
                    </dl>
                </div>

                <!-- Production Quantities & Recipe Planning -->
                <div class="rounded-lg border border-slate-300 p-3">
                    <p class="border-b border-slate-200 pb-1 font-bold uppercase tracking-wider text-slate-700">Production Target &amp; Resin Planning</p>
                    <dl class="mt-2 grid grid-cols-2 gap-y-1.5 text-slate-600">
                        <div>Order Quantity:</div>
                        <div class="font-bold text-slate-900">{{ num(item?.quantity_gg, 2) }} GG ({{ (Number(item?.quantity_gg || 0) * 1728).toLocaleString() }} pcs)</div>
                        <div>Planned Production:</div>
                        <div class="font-bold font-mono text-slate-900">{{ Number(order.planned_production_pieces).toLocaleString() }} pcs (+{{ order.buffer_percentage }}% buffer)</div>
                        <div>Base Resin Material:</div>
                        <div class="font-bold text-slate-900">
                            {{ recipe?.resin_material?.name ?? 'Resin (Polyster)' }}
                            <span class="text-[10px] font-mono text-slate-500">[{{ recipe?.resin_material?.code ?? 'UPR' }}]</span>
                        </div>
                        <div>Total Resin Required:</div>
                        <div class="font-bold font-mono text-rose-700 text-sm">
                            {{ num(recipe?.total_resin_kg ?? (Number(item?.quantity_gg || 1) * 1.1)) }} kg
                        </div>
                        <div>Batch Size / Batches:</div>
                        <div class="font-medium text-slate-900">
                            {{ num(recipe?.batch_resin_kg ?? 20) }} kg / batch &bull; {{ recipe?.planned_batches_count ?? 1 }} batch(es)
                        </div>
                        <div>Gel / Cure Times:</div>
                        <div class="font-medium text-slate-900">{{ recipe?.gel_time_minutes ?? 8 }} min / {{ recipe?.cure_time_minutes ?? 25 }} min</div>
                    </dl>
                </div>
            </div>

            <!-- Chemical Store Requisition & Dispense Table -->
            <div class="mt-5">
                <div class="flex items-center justify-between mb-1.5">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                            Store Chemical Dispensing List (For Store Keeper)
                        </h3>
                        <p class="text-[11px] text-slate-500">
                            Present this signed slip at the Raw Material Store to dispense and issue chemicals for this order.
                        </p>
                    </div>
                    <span v-if="recipe?.sample_recipe" class="rounded bg-emerald-50 border border-emerald-300 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                        Linked Sample Recipe: {{ recipe.sample_recipe?.recipe_code }}
                    </span>
                </div>

                <table class="w-full border-collapse border border-slate-300 text-xs">
                    <thead>
                        <tr class="bg-slate-100 text-[11px] font-bold uppercase text-slate-700">
                            <th class="border border-slate-300 px-2 py-1.5 text-center w-8">#</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left">Item Code</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left">Chemical / Material Name</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left">Category</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-right w-16">Store Stock</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-right w-16">Ratio (%)</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-right w-20">Full Order (kg)</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-right w-20">Per Batch (kg)</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left w-24">Lot / Drum #</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-center w-14">Issued</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Base Resin Row -->
                        <tr class="bg-rose-50/40 font-semibold">
                            <td class="border border-slate-300 px-2 py-2 text-center">1</td>
                            <td class="border border-slate-300 px-2 py-2 font-mono text-slate-900">
                                {{ recipe?.resin_material?.code ?? 'UPR' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-slate-900 font-bold">
                                {{ recipe?.resin_material?.name ?? 'Resin (Polyster)' }} (Base Polymer)
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-slate-600">
                                {{ recipe?.resin_material?.category?.name ?? 'Chemical Items' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono text-slate-600">
                                {{ num(recipe?.resin_material?.current_stock) }} {{ recipe?.resin_material?.uom ?? 'drum' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono">100.00%</td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono font-black text-rose-700">
                                {{ num(recipe?.total_resin_kg ?? (Number(item?.quantity_gg || 1) * 1.1)) }} kg
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono text-slate-800">
                                {{ num(recipe?.batch_resin_kg ?? 20) }} kg
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-slate-400">
                                ________________
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-center font-mono text-slate-600 font-bold">
                                [ &nbsp; ]
                            </td>
                        </tr>

                        <!-- Configured Dynamic Recipe Items -->
                        <tr v-for="(it, idx) in (recipe?.items || [])" :key="it.id">
                            <td class="border border-slate-300 px-2 py-2 text-center">{{ idx + 2 }}</td>
                            <td class="border border-slate-300 px-2 py-2 font-mono font-medium text-slate-900">
                                {{ it.material?.code ?? '—' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-slate-900 font-medium">
                                {{ it.material?.name ?? 'Chemical Item' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-slate-500">
                                {{ it.material?.category?.name ?? 'Chemical' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono text-slate-600">
                                {{ num(it.material?.current_stock) }} {{ it.material?.uom ?? 'kg' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono font-semibold text-slate-800">
                                {{ Number(it.ratio_pct).toFixed(2) }}%
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono font-bold text-slate-900">
                                {{ num(it.total_quantity_kg, 4) }} kg
                                <span class="block text-[10px] font-normal text-slate-500">({{ (Number(it.total_quantity_kg) * 1000).toFixed(0) }} g)</span>
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono text-slate-800">
                                {{ num(it.batch_quantity_kg, 4) }} kg
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-slate-400">
                                ________________
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-center font-mono text-slate-400">[ &nbsp; ]</td>
                        </tr>

                        <!-- Fallback standard formula if recipe has not been configured yet -->
                        <template v-if="!recipe?.items || !recipe?.items.length">
                            <tr>
                                <td class="border border-slate-300 px-2 py-2 text-center">2</td>
                                <td class="border border-slate-300 px-2 py-2 font-mono">STY</td>
                                <td class="border border-slate-300 px-2 py-2 font-medium">Styrine Monomer</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-500">Chemical Items</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">540 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">7.00%</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono font-bold">
                                    {{ num((Number(item?.quantity_gg || 1) * 1.1) * 0.07, 3) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">1.400 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-400">________________</td>
                                <td class="border border-slate-300 px-2 py-2 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-2 py-2 text-center">3</td>
                                <td class="border border-slate-300 px-2 py-2 font-mono">COB</td>
                                <td class="border border-slate-300 px-2 py-2 font-medium">Cobalt 6% (Accelerator)</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-500">Chemical Items</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">126 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">0.30%</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono font-bold">
                                    {{ num((Number(item?.quantity_gg || 1) * 1.1) * 0.003, 3) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">0.060 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-400">________________</td>
                                <td class="border border-slate-300 px-2 py-2 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-2 py-2 text-center">4</td>
                                <td class="border border-slate-300 px-2 py-2 font-mono">MEKP</td>
                                <td class="border border-slate-300 px-2 py-2 font-medium">M.E.K.P (Catalyst)</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-500">Chemical Items</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">60 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">1.50%</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono font-bold">
                                    {{ num((Number(item?.quantity_gg || 1) * 1.1) * 0.015, 3) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">0.300 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-400">________________</td>
                                <td class="border border-slate-300 px-2 py-2 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-2 py-2 text-center">5</td>
                                <td class="border border-slate-300 px-2 py-2 font-mono">PRL</td>
                                <td class="border border-slate-300 px-2 py-2 font-medium">Pearl Powder (Lead free)</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-500">Pearl Items</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">70 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">1.00%</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono font-bold">
                                    {{ num((Number(item?.quantity_gg || 1) * 1.1) * 0.01, 3) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">0.200 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-400">________________</td>
                                <td class="border border-slate-300 px-2 py-2 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-2 py-2 text-center">6</td>
                                <td class="border border-slate-300 px-2 py-2 font-mono">PIG</td>
                                <td class="border border-slate-300 px-2 py-2 font-medium">Color Pigment Paste / Taiwan</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-500">Pigments</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">72.9 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">1.00%</td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono font-bold">
                                    {{ num((Number(item?.quantity_gg || 1) * 1.1) * 0.01, 3) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-2 text-right font-mono">0.200 kg</td>
                                <td class="border border-slate-300 px-2 py-2 text-slate-400">________________</td>
                                <td class="border border-slate-300 px-2 py-2 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                        </template>

                        <!-- Total Mixture Weight -->
                        <tr class="bg-slate-100 font-bold text-slate-900 border-t-2 border-slate-400">
                            <td colspan="6" class="border border-slate-300 px-3 py-2 text-right uppercase tracking-wider text-[11px]">
                                Total Full Order Chemical Requirement:
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono text-sm text-rose-700">
                                {{ num(recipe ? recipe.total_resin_kg * (1 + (recipe.items ? recipe.items.reduce((s: number, i: any) => s + Number(i.ratio_pct || 0), 0) : 10.8) / 100) : (Number(item?.quantity_gg || 1) * 1.1 * 1.108)) }} kg
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono text-xs text-slate-800">
                                {{ num(recipe ? recipe.batch_resin_kg * (1 + (recipe.items ? recipe.items.reduce((s: number, i: any) => s + Number(i.ratio_pct || 0), 0) : 10.8) / 100) : 22.16) }} kg
                            </td>
                            <td colspan="2" class="border border-slate-300 px-2 py-2 text-[10px] text-slate-500">
                                Storekeeper verify &amp; check
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Batches Issued / Mixing Status so far -->
            <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-bold uppercase tracking-wider text-slate-700">Production Floor Batch Status:</span>
                    <span class="font-mono font-bold text-slate-900">
                        {{ batches.length }} batch(es) mixed &bull; {{ num(totalMixedWeight) }} kg issued
                    </span>
                </div>
                <div v-if="batches.length" class="mt-2 flex flex-wrap gap-2">
                    <div v-for="b in batches" :key="b.id" class="rounded border border-slate-300 bg-white px-2 py-1 text-[11px]">
                        <span class="font-bold font-mono text-slate-800">{{ b.batch_number }}</span>:
                        {{ num(b.resin_kg) }} kg resin &bull; total {{ num(b.total_mixture_weight_kg) }} kg
                        <span class="text-slate-400">({{ b.created_at ? new Date(b.created_at).toLocaleDateString('en-GB') : '' }})</span>
                    </div>
                </div>
                <p v-else class="mt-1 text-slate-500 italic">No chemical batches mixed yet on the floor.</p>
            </div>

            <!-- Notes -->
            <div v-if="recipe?.notes" class="mt-3 rounded-lg border border-amber-200 bg-amber-50/50 p-2.5 text-xs">
                <span class="font-bold uppercase text-amber-900">Formulation &amp; Safety Instructions:</span>
                <p class="mt-0.5 text-amber-800">{{ recipe.notes }}</p>
            </div>

            <!-- Official 4-Column Signatures Block -->
            <div class="mt-12 grid grid-cols-4 gap-4 pt-6 text-center text-xs">
                <div class="border-t border-slate-800 pt-2">
                    <p class="font-bold text-slate-900">Requisitioned By</p>
                    <p class="text-[11px] text-slate-500">Lab Chemist / Technician</p>
                    <p v-if="recipe?.created_by" class="mt-0.5 text-[10px] font-medium text-slate-600">{{ recipe.created_by.name }}</p>
                </div>
                <div class="border-t border-slate-800 pt-2">
                    <p class="font-bold text-slate-900">Issued &amp; Dispensed By</p>
                    <p class="text-[11px] text-slate-500">Store Keeper / Warehouse</p>
                </div>
                <div class="border-t border-slate-800 pt-2">
                    <p class="font-bold text-slate-900">Received By</p>
                    <p class="text-[11px] text-slate-500">Casting Machine Operator</p>
                </div>
                <div class="border-t border-slate-800 pt-2">
                    <p class="font-bold text-slate-900">Approved By</p>
                    <p class="text-[11px] text-slate-500">Production Manager / GM</p>
                </div>
            </div>

            <!-- Footer Meta -->
            <footer class="mt-8 border-t border-slate-200 pt-2 text-center text-[10px] text-slate-400">
                Alam Buttons Ltd. ERP · Document: PO-CHEM-REQ · Printed on {{ new Date().toLocaleString('en-GB') }} · BSCIC Chattogram
            </footer>
        </div>
    </div>
</template>
