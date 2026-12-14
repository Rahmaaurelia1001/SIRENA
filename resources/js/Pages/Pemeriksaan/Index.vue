<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { rupiah, statusWarna } from '@/rupiah';

const props = defineProps({ ta: Object, items: Array, units: Array, statuses: Object });

const tab = ref('disetujui');
const unit = ref('');
const tabs = computed(() => [
    { key: 'disetujui', label: 'Perlu diperiksa' },
    { key: 'diterima', label: 'Diterima' },
    { key: 'diajukan', label: 'Di atasan' },
    { key: 'dikembalikan', label: 'Dikembalikan' },
    { key: 'draft', label: 'Draft' },
    { key: 'semua', label: 'Semua' },
].map((t) => ({ ...t, n: props.items.filter((i) => t.key === 'semua' || i.status === t.key).length })));

const rows = computed(() =>
    props.items.filter(
        (i) => (tab.value === 'semua' || i.status === tab.value) && (!unit.value || i.unit === unit.value),
    ),
);
const jumlah = (st) => props.items.filter((i) => st.includes(i.status)).reduce((n, i) => n + i.total, 0);
const tgl = (t) => new Date(t).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <AuthenticatedLayout title="Pemeriksaan RAB">
        <PageHeader eyebrow="Ruang kerja" :title="`Pemeriksaan RAB · TA ${ta?.tahun ?? ''}`" subtitle="RAB yang sudah disetujui Kabid/Kabag menunggu pemeriksaan Umper. Buka untuk mengoreksi, menerima, atau mengembalikan ke PIC." />

        <div class="mb-5 grid gap-4 sm:grid-cols-4">
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Perlu diperiksa</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ tabs[0].n }} RAB</p>
                <p class="text-xs text-slate-400">{{ rupiah(jumlah(['disetujui'])) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Diterima Umper</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ tabs[1].n }} RAB</p>
                <p class="text-xs text-slate-400">{{ rupiah(jumlah(['diterima'])) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Masih di unit / atasan</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ tabs[2].n + tabs[3].n + tabs[4].n }} RAB</p>
                <p class="text-xs text-slate-400">draft, diajukan, atau dikembalikan</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total semua usulan</p>
                <p class="mt-2 text-xl font-extrabold text-slate-900">{{ rupiah(jumlah(['draft', 'diajukan', 'dikembalikan', 'disetujui', 'diterima'])) }}</p>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <div class="flex flex-wrap gap-1">
                    <button v-for="t in tabs" :key="t.key" class="tab-pill" :class="{ 'tab-pill-active': tab === t.key }" @click="tab = t.key">
                        {{ t.label }} <span class="ms-1 opacity-60">{{ t.n }}</span>
                    </button>
                </div>
                <select v-if="units.length > 1" v-model="unit" class="input ms-auto w-44">
                    <option value="">Semua unit</option>
                    <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                </select>
            </div>
            <table class="tbl">
                <thead>
                    <tr><th class="w-24">Unit</th><th>Sub komponen</th><th class="w-36">Status</th><th class="w-36">Terakhir</th><th class="w-44 !text-right">Jumlah</th><th class="w-20"></th></tr>
                </thead>
                <tbody>
                    <tr v-for="i in rows" :key="i.id" class="cursor-pointer hover:bg-brand-50/40" @click="router.get(route('rab.show', i.id))">
                        <td><span class="badge bg-brand-50 text-brand-700">{{ i.unit }}</span></td>
                        <td>
                            <p class="font-medium text-slate-800"><span class="font-mono font-bold text-brand-700">{{ i.kode }}</span> {{ i.uraian }}</p>
                            <p class="text-[11px] text-slate-400">Komponen {{ i.komponen?.kode }} {{ i.komponen?.uraian }}</p>
                        </td>
                        <td><span class="badge" :class="statusWarna[i.status]">{{ i.status_label }}</span></td>
                        <td class="text-xs">{{ tgl(i.diubah) }}</td>
                        <td class="text-right font-semibold tabular-nums">{{ rupiah(i.total) }}</td>
                        <td class="text-right"><span class="link-action">{{ i.status === 'disetujui' ? 'Periksa' : 'Lihat' }}</span></td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td colspan="6" class="py-10 text-center text-slate-400">Tidak ada RAB di daftar ini.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>
