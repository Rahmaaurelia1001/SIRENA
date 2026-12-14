<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TextInput from '@/Components/TextInput.vue';
import { computed, ref } from 'vue';
import { rupiah, statusWarna } from '@/rupiah';

const props = defineProps({ ta: Object, rabs: Array, versis: Array, bisaRekap: Boolean, statusRekap: Object });

const q = ref('');
const statusRekapDipilih = ref('semua');
const rabTampil = computed(() => {
    const k = q.value.toLowerCase();
    return props.rabs.filter((r) => !k || `${r.unit} ${r.kode} ${r.uraian}`.toLowerCase().includes(k));
});
const tahapLabel = { kebutuhan: 'Pagu Kebutuhan', indikatif: 'Pagu Indikatif', anggaran: 'Pagu Anggaran', alokasi: 'Pagu Alokasi' };
</script>

<template>
    <AuthenticatedLayout title="Laporan & Unduh">
        <PageHeader eyebrow="Ruang kerja" :title="`Laporan & Unduh · TA ${ta?.tahun ?? ''}`" subtitle="Unduh RAB, pagu per tahap, dan rekap usulan dalam format Excel atau PDF." />

        <div class="mb-5 grid gap-4 lg:grid-cols-2">
            <div class="card p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><Icon name="layers" class="h-5 w-5" /></span>
                    <div>
                        <p class="font-bold text-slate-900">Pagu per tahap</p>
                        <p class="text-xs text-slate-500">Format longlist: Program sampai item, dengan kolom pembanding dan selisih.</p>
                    </div>
                </div>
                <div class="mt-4 space-y-2">
                    <a v-for="v in versis" :key="v.id" :href="route('unduh.pagu.excel', v.id)" class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-2.5 text-sm hover:border-brand-400 hover:bg-brand-50/50">
                        <span><b class="text-slate-800">{{ tahapLabel[v.tahap] }}</b> · {{ v.label }} <span v-if="v.status === 'terbuka'" class="text-xs text-amber-600">(masih terbuka)</span></span>
                        <span class="text-xs font-bold text-brand-700">Excel ↓</span>
                    </a>
                    <p v-if="!versis.length" class="text-sm text-slate-400">Belum ada tahap pagu yang dimulai.</p>
                </div>
            </div>

            <div v-if="bisaRekap" class="card p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-lime-100 text-lime-800"><Icon name="chart" class="h-5 w-5" /></span>
                    <div>
                        <p class="font-bold text-slate-900">Rekap usulan</p>
                        <p class="text-xs text-slate-500">Satu file berisi lembar per unit, per komponen, per akun, dan per jenis belanja.</p>
                    </div>
                </div>
                <div class="mt-4 flex gap-2">
                    <select v-model="statusRekapDipilih" class="input">
                        <option v-for="(l, k) in statusRekap" :key="k" :value="k">{{ l }}</option>
                    </select>
                    <a :href="route('unduh.rekap.excel', { status: statusRekapDipilih })" class="btn-primary shrink-0">Unduh Excel</a>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <p class="font-bold text-slate-800">RAB per sub komponen</p>
                <div class="relative ms-auto">
                    <Icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput v-model="q" placeholder="Cari unit atau sub komponen" class="w-72 pl-9" />
                </div>
            </div>
            <table class="tbl">
                <thead><tr><th class="w-24">Unit</th><th>Sub komponen</th><th class="w-36">Status</th><th class="w-40 !text-right">Jumlah</th><th class="w-40 !text-right">Unduh</th></tr></thead>
                <tbody>
                    <tr v-for="r in rabTampil" :key="r.id">
                        <td><span class="badge bg-brand-50 text-brand-700">{{ r.unit }}</span></td>
                        <td><span class="font-mono font-bold text-brand-700">{{ r.kode }}</span> {{ r.uraian }}</td>
                        <td><span class="badge" :class="statusWarna[r.status]">{{ r.status_label }}</span></td>
                        <td class="text-right tabular-nums">{{ rupiah(r.total) }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a :href="route('unduh.rab.excel', r.id)" class="link-action">Excel</a>
                            <a :href="route('unduh.rab.pdf', r.id)" class="link-action ms-3">PDF</a>
                        </td>
                    </tr>
                    <tr v-if="!rabTampil.length"><td colspan="5" class="py-10 text-center text-slate-400">Belum ada RAB.</td></tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>
