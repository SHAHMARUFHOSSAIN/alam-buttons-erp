<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer, FlaskConical, CheckCircle2, Clock } from 'lucide-vue-next';

const props = defineProps<{
    recipe: any;
}>();

const print = () => window.print();
const goBack = () => window.history.back();

const num = (val: number | string | null | undefined, decimals = 3) =>
    Number(Number(val || 0).toFixed(decimals)).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

const sample = props.recipe.sample_request;
</script>

<template>
    <Head :title="`Lab Recipe - ${recipe.recipe_code}`" />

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
                    <span>Back to Sample</span>
                </button>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500">Chemical Lab Formulation Sheet · Store Issue Reference</span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-rose-700 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-rose-800"
                        @click="print"
                    >
                        <Printer class="h-4 w-4" />
                        <span>Print Recipe Card</span>
                    </button>
                </div>
            </div>

            <!-- Letterhead / Company Header -->
            <header class="flex items-start justify-between border-b-2 border-slate-900 pb-4">
                <div>
                    <h1 class="text-2xl font-black uppercase tracking-wide text-slate-900">ALAM BUTTONS LTD.</h1>
                    <p class="text-xs font-bold uppercase tracking-wider text-rose-700">
                        Central Laboratory &amp; Chemical Formulation Division
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        BSCIC Industrial Area, Sagarika Road, Pahartali, Chattogram, Bangladesh
                    </p>
                    <p class="text-[11px] text-slate-400">
                        Email: lab@alambuttons.com · Tel: +880-31-751234 · Store Requisition Reference
                    </p>
                </div>
                <div class="text-right">
                    <div class="inline-block rounded border-2 border-slate-900 bg-slate-900 px-3 py-1 text-white print:bg-black">
                        <span class="text-xs font-bold uppercase tracking-widest">Lab Recipe Formulation Card</span>
                    </div>
                    <p class="mt-2 text-lg font-black font-mono text-slate-900">{{ recipe.recipe_code }}</p>
                    <p class="text-xs text-slate-600">Sample No: <span class="font-bold text-slate-900">{{ sample?.sample_number ?? '—' }}</span></p>
                    <p class="text-[11px] text-slate-500">Created: <span class="font-medium text-slate-800">{{ recipe.created_at ? new Date(recipe.created_at).toLocaleDateString('en-GB') : '—' }}</span></p>
                    <p class="text-[11px] font-bold uppercase" :class="recipe.status === 'approved' ? 'text-emerald-700' : 'text-amber-700'">
                        Status: {{ recipe.status?.replace('_', ' ') }}
                    </p>
                </div>
            </header>

            <!-- Specification Grid -->
            <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                <!-- Buyer & Sample Info -->
                <div class="rounded-lg border border-slate-300 p-3">
                    <p class="border-b border-slate-200 pb-1 font-bold uppercase tracking-wider text-slate-700">Buyer &amp; Sample Details</p>
                    <dl class="mt-2 grid grid-cols-2 gap-y-1.5 text-slate-600">
                        <div>Buyer / Customer:</div>
                        <div class="font-bold text-slate-900">{{ sample?.customer?.company_name ?? '—' }}</div>
                        <div>Buyer Code:</div>
                        <div class="font-medium text-slate-900">{{ sample?.customer?.buyer_code ?? '—' }}</div>
                        <div>Style Code:</div>
                        <div class="font-bold font-mono text-slate-900">{{ sample?.style_code ?? '—' }}</div>
                        <div>Button Type:</div>
                        <div class="capitalize text-slate-900">{{ sample?.button_type?.replace(/_/g, ' ') ?? '—' }}</div>
                        <div>Ligne / Holes:</div>
                        <div class="font-semibold text-slate-900">{{ sample?.ligne }}L · {{ sample?.holes?.replace('_', ' ') }}</div>
                        <div>Color / Finish:</div>
                        <div class="font-medium text-slate-900">{{ sample?.color_name ?? '—' }} · {{ sample?.finish }}</div>
                    </dl>
                </div>

                <!-- Recipe Parameters & Resin Base -->
                <div class="rounded-lg border border-slate-300 p-3">
                    <p class="border-b border-slate-200 pb-1 font-bold uppercase tracking-wider text-slate-700">Recipe Summary &amp; Reaction Times</p>
                    <dl class="mt-2 grid grid-cols-2 gap-y-1.5 text-slate-600">
                        <div>Recipe Name:</div>
                        <div class="font-bold text-slate-900">{{ recipe.name }}</div>
                        <div>Base Resin Material:</div>
                        <div class="font-bold text-slate-900">
                            {{ recipe.resin_material?.name ?? 'Resin (Polyester)' }}
                            <span class="text-[10px] font-mono text-slate-500">[{{ recipe.resin_material?.code ?? 'UPR' }}]</span>
                        </div>
                        <div>Base Resin Weight:</div>
                        <div class="font-bold font-mono text-slate-900">{{ num(recipe.resin_kg) }} kg</div>
                        <div>Gel Time:</div>
                        <div class="font-semibold text-slate-900">{{ recipe.gel_time_minutes ?? '—' }} min</div>
                        <div>Cure Time:</div>
                        <div class="font-semibold text-slate-900">{{ recipe.cure_time_minutes ?? '—' }} min</div>
                        <div>Approval:</div>
                        <div class="text-slate-900">
                            <span v-if="recipe.approved_by" class="font-semibold text-emerald-700">
                                Approved by {{ recipe.approved_by?.name }}
                            </span>
                            <span v-else class="text-amber-600">Pending Approval</span>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Recipe Formulation & Store Dispensing Table -->
            <div class="mt-5">
                <div class="flex items-center justify-between mb-1.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                        Chemical Formulation &amp; Store Requisition Breakdown
                    </h3>
                    <span class="text-[11px] text-slate-500">Percentages are relative to base resin weight</span>
                </div>

                <table class="w-full border-collapse border border-slate-300 text-xs">
                    <thead>
                        <tr class="bg-slate-100 text-[11px] font-bold uppercase text-slate-700">
                            <th class="border border-slate-300 px-2 py-1.5 text-center w-8">#</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left">Store Material Code</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left">Chemical / Material Name</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left">Store Category</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-right w-20">Ratio (%)</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-right w-24">Req. Weight</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-left">Notes / Instructions</th>
                            <th class="border border-slate-300 px-2 py-1.5 text-center w-16">Store Check</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Base Resin Row -->
                        <tr class="bg-rose-50/40 font-semibold">
                            <td class="border border-slate-300 px-2 py-1.5 text-center">1</td>
                            <td class="border border-slate-300 px-2 py-1.5 font-mono text-slate-900">
                                {{ recipe.resin_material?.code ?? 'UPR' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-slate-900">
                                {{ recipe.resin_material?.name ?? 'Resin (Polyster)' }} (Base Polymer)
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-slate-600">
                                {{ recipe.resin_material?.category?.name ?? 'Chemical Items' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-right font-mono">100.00%</td>
                            <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-bold text-slate-900">
                                {{ num(recipe.resin_kg) }} kg
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-slate-500 italic">Base casting resin</td>
                            <td class="border border-slate-300 px-2 py-1.5 text-center font-mono">[ &nbsp; ]</td>
                        </tr>

                        <!-- Dynamic Recipe Items -->
                        <tr v-for="(item, idx) in recipe.items" :key="item.id">
                            <td class="border border-slate-300 px-2 py-1.5 text-center">{{ idx + 2 }}</td>
                            <td class="border border-slate-300 px-2 py-1.5 font-mono font-medium text-slate-800">
                                {{ item.material?.code ?? '—' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-slate-900 font-medium">
                                {{ item.material?.name ?? 'Chemical Item' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-slate-500">
                                {{ item.material?.category?.name ?? 'Chemical' }}
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-semibold text-slate-800">
                                {{ Number(item.ratio_pct).toFixed(2) }}%
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-bold text-slate-900">
                                {{ num(item.quantity_kg, 4) }} kg
                                <span class="block text-[10px] font-normal text-slate-500">({{ (Number(item.quantity_kg) * 1000).toFixed(1) }} g)</span>
                            </td>
                            <td class="border border-slate-300 px-2 py-1.5 text-slate-600">{{ item.notes || '—' }}</td>
                            <td class="border border-slate-300 px-2 py-1.5 text-center font-mono text-slate-400">[ &nbsp; ]</td>
                        </tr>

                        <!-- Fallback legacy rows if items array is empty -->
                        <template v-if="!recipe.items || !recipe.items.length">
                            <tr>
                                <td class="border border-slate-300 px-2 py-1.5 text-center">2</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-mono">STY</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-medium">Styrine Monomer</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Chemical Items</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono">{{ Number(recipe.styrene_pct).toFixed(2) }}%</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-bold">
                                    {{ num(recipe.resin_kg * recipe.styrene_pct / 100, 4) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Viscosity reducer</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-2 py-1.5 text-center">3</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-mono">COB</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-medium">Cobalt 6% (Accelerator)</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Chemical Items</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono">{{ Number(recipe.cobalt_pct).toFixed(2) }}%</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-bold">
                                    {{ num(recipe.resin_kg * recipe.cobalt_pct / 100, 4) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Accelerator promoter</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-2 py-1.5 text-center">4</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-mono">MEKP</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-medium">M.E.K.P (Catalyst)</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Chemical Items</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono">{{ Number(recipe.mekp_pct).toFixed(2) }}%</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-bold">
                                    {{ num(recipe.resin_kg * recipe.mekp_pct / 100, 4) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Hardening catalyst</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                            <tr v-if="Number(recipe.pearl_pct) > 0">
                                <td class="border border-slate-300 px-2 py-1.5 text-center">5</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-mono">PRL</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-medium">Pearl (Lead free)</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Pearl Items</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono">{{ Number(recipe.pearl_pct).toFixed(2) }}%</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-bold">
                                    {{ num(recipe.resin_kg * recipe.pearl_pct / 100, 4) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Lustre / shimmer</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                            <tr v-if="Number(recipe.pigment_pct) > 0">
                                <td class="border border-slate-300 px-2 py-1.5 text-center">6</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-mono">PIG</td>
                                <td class="border border-slate-300 px-2 py-1.5 font-medium">Color Pigment Paste</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Pigments</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono">{{ Number(recipe.pigment_pct).toFixed(2) }}%</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-right font-mono font-bold">
                                    {{ num(recipe.resin_kg * recipe.pigment_pct / 100, 4) }} kg
                                </td>
                                <td class="border border-slate-300 px-2 py-1.5 text-slate-500">Shade tint</td>
                                <td class="border border-slate-300 px-2 py-1.5 text-center font-mono">[ &nbsp; ]</td>
                            </tr>
                        </template>

                        <!-- Total Row -->
                        <tr class="bg-slate-100 font-bold text-slate-900 border-t-2 border-slate-400">
                            <td colspan="5" class="border border-slate-300 px-3 py-2 text-right uppercase tracking-wider text-[11px]">
                                Total Formulated Trial Batch Weight:
                            </td>
                            <td class="border border-slate-300 px-2 py-2 text-right font-mono text-sm text-rose-700">
                                {{ num(recipe.total_weight_kg ?? (Number(recipe.resin_kg) + (recipe.items ? recipe.items.reduce((s: number, i: any) => s + Number(i.quantity_kg || 0), 0) : 0)), 4) }} kg
                            </td>
                            <td colspan="2" class="border border-slate-300 px-2 py-2 text-[11px] text-slate-500">
                                Ready for storekeeper dispensing
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Remarks -->
            <div v-if="recipe.remarks" class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs">
                <span class="font-bold uppercase text-slate-700">Lab Technician Notes:</span>
                <p class="mt-0.5 text-slate-600">{{ recipe.remarks }}</p>
            </div>

            <!-- Official Signatures Block -->
            <div class="mt-12 grid grid-cols-3 gap-6 pt-6 text-center text-xs">
                <div class="border-t border-slate-800 pt-2">
                    <p class="font-bold text-slate-900">Formulated / Tested By</p>
                    <p class="text-[11px] text-slate-500">Lab Chemist / Technician</p>
                </div>
                <div class="border-t border-slate-800 pt-2">
                    <p class="font-bold text-slate-900">Approved By</p>
                    <p class="text-[11px] text-slate-500">Lab In-Charge / Marketing</p>
                    <p v-if="recipe.approved_by" class="mt-1 text-[10px] font-semibold text-emerald-700">
                        {{ recipe.approved_by?.name }} ({{ recipe.approved_at ? new Date(recipe.approved_at).toLocaleDateString('en-GB') : '' }})
                    </p>
                </div>
                <div class="border-t border-slate-800 pt-2">
                    <p class="font-bold text-slate-900">Storekeeper Verification</p>
                    <p class="text-[11px] text-slate-500">Chemicals Issued &amp; Dispensed</p>
                </div>
            </div>

            <!-- Footer Meta -->
            <footer class="mt-8 border-t border-slate-200 pt-2 text-center text-[10px] text-slate-400">
                Alam Buttons Ltd. ERP · Document: RCP-PRINT · Printed on {{ new Date().toLocaleString('en-GB') }} · BSCIC Chattogram
            </footer>
        </div>
    </div>
</template>
