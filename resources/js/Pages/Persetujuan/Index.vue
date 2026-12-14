<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { rupiah, statusWarna } from '@/rupiah';

const props = defineProps({ ta: Object, items: Array, units: Array, drafts: Number });

const tab = ref('diajukan');
const unit = ref('');
const tabs = computed(() => [
    { key: 'diajukan', label: 'Menunggu keputusan' },
    { key: 'disetujui', label: 'Disetujui' },
    { key: 'dikembalikan', label: 'Dikembalikan' },
    { key: 'semua', label: 'Semua' },
].map((t) => ({ ...t, n: props.items.filter((i) => t.key === 'semua' || i.status === t.key || (t.key === 'disetujui' && i.status === 'diterima')).length })));

const rows = computed(() =>
    props.items.filter(
        (i) => (tab.value === 'semua' || i.status === tab.value || (tab.value === 'disetujui' && i.status === 'diterima')) && (!unit.value || i.unit === unit.value),
    ),
);
const totalMenunggu = computed(() => props.items.filter((i) => i.status === 'diajukan').reduce((n, i) => n + i.total, 0));
const tgl = (t) => new Date(t).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <AuthenticatedLayout title="Persetujuan">
        <PageHeader eyebrow="Ruang kerja" :title="`Persetujuan RAB · TA ${ta?.tahun ?? ''}`" :subtitle="`Unit binaan: ${units.join(', ') || '-'}. Buka RAB untuk menyetujui atau mengembalikannya ke PIC.`" />

        <div class="mb-5 grid gap-4 sm:grid-cols-3">
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Menunggu keputusan</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ tabs[0].n }} RAB</p>
                <p class="text-xs text-slate-400">{{ rupiah(totalMenunggu) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sudah disetujui</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ tabs[1].n }} RAB</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Masih draft di unit</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ drafts }} RAB</p>
                <p class="text-xs text-slate-400">belum diajukan PIC</p>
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
                        <td class="text-right"><span class="link-action">{{ i.status === 'diajukan' ? 'Periksa' : 'Lihat' }}</span></td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td colspan="6" class="py-10 text-center text-slate-400">Tidak ada RAB di daftar ini.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>
