<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { rupiah } from '@/rupiah';

const props = defineProps({ ta: Object, status: String, perUnit: Array, perKomponen: Array, perAkun: Array, perJenis: Array });

const tab = ref('unit');
const pilihStatus = (e) => router.get(route('rekap.index'), { status: e.target.value }, { preserveState: true, preserveScroll: true });
const grand = computed(() => props.perUnit.reduce((n, u) => n + Number(u.total), 0));
const persen = (n) => (grand.value ? ((Number(n) / grand.value) * 100).toFixed(1) : '0.0');
const warnaJenis = ['bg-brand-700', 'bg-lime-500', 'bg-amber-400', 'bg-sky-500', 'bg-slate-400'];
const statusBadge = {
    draft: ['Draft', 'bg-slate-100 text-slate-600'],
    diajukan: ['Diajukan', 'bg-sky-50 text-sky-700'],
    dikembalikan: ['Kembali', 'bg-red-50 text-red-600'],
    disetujui: ['Disetujui', 'bg-lime-100 text-lime-800'],
    diterima: ['Diterima', 'bg-brand-900 text-lime-300'],
};
</script>

<template>
    <AuthenticatedLayout title="Rekap Usulan">
        <PageHeader eyebrow="Kompilasi" :title="`Rekap Usulan · TA ${ta?.tahun ?? ''}`" subtitle="Gabungan RAB seluruh unit per unit kerja, komponen, akun, dan jenis belanja.">
            <template #actions>
                <select :value="status" class="input w-64" @change="pilihStatus">
                    <option value="semua">Semua yang sudah diajukan</option>
                    <option value="disetujui">Sudah disetujui atasan</option>
                    <option value="diterima">Hanya yang diterima Umper</option>
                    <option value="termasuk_draft">Termasuk draft</option>
                </select>
                <a :href="route('unduh.rekap.excel', { status })" class="btn-primary">Unduh Excel</a>
            </template>
        </PageHeader>

        <div class="mb-5 grid gap-4 lg:grid-cols-[320px_1fr]">
            <div class="rounded-2xl bg-gradient-to-br from-brand-900 to-brand-700 p-6 text-white shadow-card">
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-200">Total usulan</p>
                <p class="mt-2 text-3xl font-extrabold tabular-nums">{{ rupiah(grand) }}</p>
                <p class="mt-1 text-sm text-brand-200">{{ perUnit.reduce((n, u) => n + Number(u.jumlah_rab), 0) }} RAB dari {{ perUnit.length }} unit</p>
            </div>
            <div class="card p-6">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Per jenis belanja</p>
                <div class="mt-3 flex h-3 overflow-hidden rounded-full bg-slate-100">
                    <div v-for="(j, i) in perJenis" :key="j.nama" :class="warnaJenis[i % 5]" :style="{ width: persen(j.total) + '%' }"></div>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div v-for="(j, i) in perJenis" :key="j.nama" class="flex items-start gap-2">
                        <span class="mt-1.5 h-2.5 w-2.5 rounded-full" :class="warnaJenis[i % 5]"></span>
                        <div>
                            <p class="text-sm font-semibold text-slate-700">{{ j.nama }}</p>
                            <p class="text-sm tabular-nums text-slate-900">{{ rupiah(j.total) }} <span class="text-xs text-slate-400">· {{ persen(j.total) }}%</span></p>
                        </div>
                    </div>
                    <p v-if="!perJenis.length" class="text-sm text-slate-400">Belum ada data.</p>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="flex gap-1 border-b border-slate-100 p-4">
                <button v-for="t in [['unit', 'Per unit'], ['komponen', 'Per komponen'], ['akun', 'Per akun']]" :key="t[0]" class="tab-pill" :class="{ 'tab-pill-active': tab === t[0] }" @click="tab = t[0]">{{ t[1] }}</button>
            </div>

            <table v-if="tab === 'unit'" class="tbl">
                <thead><tr><th class="w-28">Unit</th><th>Nama</th><th>Status RAB</th><th class="w-20 !text-right">RAB</th><th class="w-44 !text-right">Jumlah</th><th class="w-20 !text-right">%</th></tr></thead>
                <tbody>
                    <tr v-for="u in perUnit" :key="u.kode">
                        <td class="font-bold text-brand-700">{{ u.kode }}</td>
                        <td>{{ u.nama }}</td>
                        <td>
                            <span v-for="(n, st) in u.status" :key="st" class="badge me-1" :class="statusBadge[st]?.[1]">{{ statusBadge[st]?.[0] ?? st }} {{ n }}</span>
                        </td>
                        <td class="text-right tabular-nums">{{ u.jumlah_rab }}</td>
                        <td class="text-right font-semibold tabular-nums">{{ rupiah(u.total) }}</td>
                        <td class="text-right text-xs tabular-nums">{{ persen(u.total) }}</td>
                    </tr>
                </tbody>
            </table>

            <table v-if="tab === 'komponen'" class="tbl">
                <thead><tr><th class="w-20">RO</th><th class="w-20">Komp</th><th>Uraian</th><th class="w-40">Sifat</th><th class="w-44 !text-right">Jumlah</th><th class="w-20 !text-right">%</th></tr></thead>
                <tbody>
                    <tr v-for="k in perKomponen" :key="k.ro + k.kode">
                        <td class="text-xs">{{ k.ro }}</td>
                        <td class="font-mono font-bold text-brand-700">{{ k.kode }}</td>
                        <td>{{ k.uraian }}</td>
                        <td class="text-xs">{{ k.sifat === 'operasional' ? 'Operasional' : k.sifat ? 'Non operasional' : '-' }}</td>
                        <td class="text-right font-semibold tabular-nums">{{ rupiah(k.total) }}</td>
                        <td class="text-right text-xs tabular-nums">{{ persen(k.total) }}</td>
                    </tr>
                </tbody>
            </table>

            <table v-if="tab === 'akun'" class="tbl">
                <thead><tr><th class="w-24">Akun</th><th>Uraian</th><th class="w-32">Jenis</th><th class="w-44 !text-right">Jumlah</th><th class="w-20 !text-right">%</th></tr></thead>
                <tbody>
                    <tr v-for="a in perAkun" :key="a.kode">
                        <td class="font-mono font-bold text-brand-700">{{ a.kode }}</td>
                        <td>{{ a.uraian }}</td>
                        <td class="text-xs">{{ a.jenis }}</td>
                        <td class="text-right font-semibold tabular-nums">{{ rupiah(a.total) }}</td>
                        <td class="text-right text-xs tabular-nums">{{ persen(a.total) }}</td>
                    </tr>
                </tbody>
            </table>

            <p v-if="!perUnit.length" class="p-10 text-center text-sm text-slate-400">Belum ada RAB untuk pilihan status ini.</p>
        </div>
    </AuthenticatedLayout>
</template>
