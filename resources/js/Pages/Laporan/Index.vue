<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Icon from '@/Components/Icon.vue';
import MultiPilih from '@/Components/MultiPilih.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TextInput from '@/Components/TextInput.vue';
import axios from 'axios';
import { computed, reactive, ref, watch } from 'vue';
import { rupiah, statusWarna } from '@/rupiah';

const props = defineProps({
    ta: Object, jenisLaporan: Object, levelList: Object, sumberList: Object, units: Array, bidang: Array, kode: Array,
    akuns: Array, jenisBelanja: Array, sumberDana: Array, rabs: Array, semuaUnit: Boolean,
});

const f = reactive({
    jenis: 'longlist',
    sumber: Object.keys(props.sumberList).filter((k) => k.startsWith('versi:')).at(-1) ?? 'rab_diajukan',
    unit: [], bidang: null, kode: null, akun: [], jenis_belanja: [], sd: [], level: 'item',
});
const format = ref('excel');

const tanpaSumber = computed(() => ['perbandingan', 'semua_tahap'].includes(f.jenis));
const opsiUnit = computed(() => props.units.map((u) => ({ value: u.id, label: u.kode, sub: u.nama })));
const opsiBidang = computed(() => props.bidang.map((b) => ({ value: b.id, label: b.nama })));
// Filter kode bertingkat seperti SAKTI: Program > Kegiatan > KRO > RO > Komponen > Sub Komponen.
const tingkat = [
    ['program', 'Program'], ['kegiatan', 'Kegiatan'], ['kro', 'Klasifikasi Rincian Output (KRO)'],
    ['ro', 'Rincian Output (RO)'], ['komponen', 'Komponen'], ['sub_komponen', 'Sub Komponen'],
];
const pilihKode = reactive(Object.fromEntries(tingkat.map(([l]) => [l, ''])));
const induk = computed(() => Object.fromEntries(props.kode.map((k) => [k.id, k.parent_id])));
const keturunanDari = (id, leluhur) => {
    for (let p = id; p; p = induk.value[p]) if (p === leluhur) return true;
    return false;
};
function opsiTingkat(i) {
    const atas = tingkat.slice(0, i).map(([l]) => pilihKode[l]).filter(Boolean).at(-1);
    return props.kode.filter((k) => k.level === tingkat[i][0] && (!atas || keturunanDari(k.id, atas)));
}
function ubahTingkat(i) {
    // Pilihan di bawahnya dikosongkan karena induknya berubah.
    tingkat.slice(i + 1).forEach(([l]) => (pilihKode[l] = ''));
    f.kode = tingkat.map(([l]) => pilihKode[l]).filter(Boolean).at(-1) ?? null;
}
const pakaiLevel = computed(() => ['longlist', 'perbandingan', 'semua_tahap'].includes(f.jenis));
const opsiAkun = computed(() => props.akuns.map((a) => ({ value: a.id, label: a.kode, sub: a.uraian })));
const opsiJenis = computed(() => props.jenisBelanja.map((j) => ({ value: j.id, label: j.nama })));
const opsiSd = computed(() => props.sumberDana.map((s) => ({ value: s.id, label: s.kode })));

const jumlahFilter = computed(() => f.unit.length + (f.bidang ? 1 : 0) + (f.kode ? 1 : 0) + f.akun.length + f.jenis_belanja.length + f.sd.length);
function resetFilter() {
    Object.assign(f, { unit: [], bidang: null, kode: null, akun: [], jenis_belanja: [], sd: [] });
    tingkat.forEach(([l]) => (pilihKode[l] = ''));
}

const params = computed(() => {
    const p = new URLSearchParams({ jenis: f.jenis, sumber: f.sumber });
    if (f.bidang) p.append('bidang', f.bidang);
    if (f.kode) p.append('kode', f.kode);
    if (pakaiLevel.value && f.level !== 'item') p.append('level', f.level);
    for (const k of ['unit', 'akun', 'jenis_belanja', 'sd']) f[k].forEach((v) => p.append(`${k}[]`, v));
    return p;
});
const urlUnduh = computed(() => `${route('laporan.unduh')}?${params.value}&format=${format.value}`);

const pratinjau = ref(null);
const memuat = ref(false);
let timer;
watch(params, () => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        memuat.value = true;
        try {
            pratinjau.value = (await axios.get(`${route('laporan.pratinjau')}?${params.value}`)).data;
        } finally {
            memuat.value = false;
        }
    }, 250);
}, { immediate: true });

const ikon = { longlist: 'layers', per_akun: 'tag', per_kegiatan: 'doc', per_unit: 'building', semua: 'database', perbandingan: 'scale', semua_tahap: 'layers', ringkasan: 'chart', rab_unit: 'doc' };
const deskripsi = {
    longlist: 'Pohon kode seperti longlist, total di tiap tingkat.',
    per_akun: 'Total per akun, dikelompokkan per jenis belanja.',
    per_kegiatan: 'Total per kegiatan, KRO, RO, dan komponen.',
    per_unit: 'Per bidang/bagian dan unit, dipecah per jenis belanja.',
    semua: 'Satu baris per item dengan kode lengkap. Cocok untuk input SAKTI.',
    perbandingan: 'Kebutuhan, Indikatif, Anggaran, Alokasi per item beserta selisihnya.',
    semua_tahap: 'Satu sheet per versi pagu.',
    ringkasan: 'Operasional/non operasional dan sumber dana × jenis belanja.',
    rab_unit: 'Rekap komponen dan rincian per sub komponen, dengan kop dan tanda tangan.',
};

// Unduh cepat per RAB
const q = ref('');
const rabTampil = computed(() => props.rabs.filter((r) => !q.value || `${r.unit} ${r.kode} ${r.uraian}`.toLowerCase().includes(q.value.toLowerCase())));
</script>

<template>
    <AuthenticatedLayout title="Laporan & Unduh">
        <PageHeader eyebrow="Ruang kerja" :title="`Laporan & Unduh · TA ${ta?.tahun ?? ''}`" subtitle="Pilih jenis laporan, sumber data, dan filter. Hasilnya bisa diunduh sebagai Excel atau PDF untuk bahan SAKTI/SAKIP." />

        <div class="grid gap-5 xl:grid-cols-[1fr_340px]">
            <div class="space-y-5">
                <!-- 1. Jenis laporan -->
                <div class="card p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">1 · Jenis laporan</p>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        <button v-for="(l, k) in jenisLaporan" :key="k" type="button" class="flex gap-3 rounded-xl border p-3 text-left transition" :class="f.jenis === k ? 'border-brand-700 bg-brand-50 ring-1 ring-brand-700' : 'border-slate-200 hover:border-brand-300'" @click="f.jenis = k">
                            <Icon :name="ikon[k]" class="mt-0.5 h-5 w-5 shrink-0" :class="f.jenis === k ? 'text-brand-700' : 'text-slate-400'" />
                            <span>
                                <span class="block text-sm font-bold text-slate-800">{{ l }}</span>
                                <span class="block text-[11px] leading-snug text-slate-500">{{ deskripsi[k] }}</span>
                            </span>
                        </button>
                    </div>
                </div>

                <div v-if="pakaiLevel" class="card flex flex-wrap items-center gap-3 p-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Pilih level</p>
                        <p class="text-xs text-slate-500">Sampai tingkat mana rinciannya ditampilkan.</p>
                    </div>
                    <select v-model="f.level" class="input ms-auto !w-64">
                        <option v-for="(l, k) in levelList" :key="k" :value="k">{{ l }}</option>
                    </select>
                </div>

                <!-- 2. Sumber data -->
                <div class="card p-5" :class="{ 'opacity-50': tanpaSumber }">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">2 · Sumber data <span v-if="tanpaSumber" class="normal-case">(laporan ini memakai semua versi pagu)</span></p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button v-for="(l, k) in sumberList" :key="k" type="button" class="tab-pill border" :class="f.sumber === k ? 'tab-pill-active' : 'border-slate-200'" :disabled="tanpaSumber" @click="f.sumber = k">{{ l }}</button>
                    </div>
                </div>

                <!-- 3. Filter -->
                <div class="card p-5">
                    <div class="flex items-center">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">3 · Filter <span v-if="jumlahFilter" class="ms-1 rounded-full bg-brand-700 px-2 py-0.5 text-[10px] text-white">{{ jumlahFilter }}</span></p>
                        <button v-if="jumlahFilter" class="ms-auto text-xs font-semibold text-red-600 hover:underline" @click="resetFilter">Hapus semua filter</button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Kosongkan untuk semua data{{ semuaUnit ? '' : ' unit Anda' }}. Filter bisa digabung, mis. bidang tertentu + akun 521211.</p>
                    <div class="mt-4 space-y-2 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kode anggaran</p>
                        <div v-for="([lv, nama], i) in tingkat" :key="lv" class="grid items-center gap-1 md:grid-cols-[220px_1fr] md:gap-3">
                            <label class="text-sm font-semibold text-slate-700">{{ nama }}</label>
                            <select v-model="pilihKode[lv]" class="input" :class="{ '!border-brand-500 !bg-brand-50/40 font-semibold text-brand-800': pilihKode[lv] }" @change="ubahTingkat(i)">
                                <option value="">Semua {{ nama.split(' (')[0].toLowerCase() }}</option>
                                <option v-for="k in opsiTingkat(i)" :key="k.id" :value="k.id">{{ k.kode }} - {{ k.uraian }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        <MultiPilih v-if="opsiBidang.length > 1" v-model="f.bidang" :options="opsiBidang" label="Bidang / bagian" placeholder="Semua bidang" single />
                        <MultiPilih v-model="f.unit" :options="opsiUnit" label="Unit" placeholder="Semua unit" />
                        <MultiPilih v-model="f.akun" :options="opsiAkun" label="Akun" placeholder="Semua akun" />
                        <MultiPilih v-model="f.jenis_belanja" :options="opsiJenis" label="Jenis belanja" placeholder="Semua jenis" />
                        <MultiPilih v-model="f.sd" :options="opsiSd" label="Sumber dana" placeholder="Semua sumber dana" />
                    </div>
                </div>
            </div>

            <!-- Pratinjau dan unduh -->
            <div class="space-y-5">
                <div class="sticky top-20 space-y-5">
                    <div class="rounded-2xl bg-gradient-to-br from-brand-900 to-brand-700 p-6 text-white shadow-card">
                        <p class="text-xs font-semibold uppercase tracking-wider text-brand-200">{{ jenisLaporan[f.jenis] }}</p>
                        <template v-if="!tanpaSumber">
                            <p class="mt-2 text-3xl font-extrabold tabular-nums" :class="{ 'opacity-50': memuat }">{{ rupiah(pratinjau?.total) }}</p>
                            <p class="mt-1 text-sm text-brand-200">{{ pratinjau?.item ?? 0 }} item · {{ pratinjau?.subKomponen ?? 0 }} sub komponen · {{ pratinjau?.unit ?? 0 }} unit</p>
                            <div v-if="pratinjau?.perJenis?.length" class="mt-4 space-y-1 border-t border-white/15 pt-3 text-sm">
                                <div v-for="j in pratinjau.perJenis" :key="j.nama" class="flex justify-between">
                                    <span class="text-brand-100">{{ j.nama }}</span><span class="tabular-nums">{{ rupiah(j.total) }}</span>
                                </div>
                            </div>
                        </template>
                        <p v-else class="mt-2 text-sm text-brand-100">Memakai versi terakhir setiap tahap pagu, dengan filter yang sama.</p>
                        <div v-if="pratinjau?.keterangan?.length > 1 || tanpaSumber" class="mt-3 space-y-0.5 text-[11px] text-lime-200">
                            <p v-for="k in (pratinjau?.keterangan ?? []).slice(tanpaSumber ? 1 : 1)" :key="k">{{ k }}</p>
                        </div>
                    </div>

                    <div class="card p-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">4 · Format</p>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <button v-for="x in [['excel', 'Excel (.xlsx)'], ['pdf', 'PDF']]" :key="x[0]" type="button" class="rounded-xl border px-3 py-2.5 text-sm font-semibold" :class="format === x[0] ? 'border-brand-700 bg-brand-50 text-brand-800 ring-1 ring-brand-700' : 'border-slate-200 text-slate-600'" @click="format = x[0]">{{ x[1] }}</button>
                        </div>
                        <a :href="urlUnduh" class="btn-primary mt-4 w-full justify-center" :class="{ 'pointer-events-none opacity-50': !tanpaSumber && pratinjau && !pratinjau.item }">Unduh {{ format === 'pdf' ? 'PDF' : 'Excel' }}</a>
                        <p v-if="!tanpaSumber && pratinjau && !pratinjau.item" class="mt-2 text-center text-xs text-amber-600">Tidak ada data untuk filter ini.</p>
                        <p v-if="format === 'pdf' && ['semua', 'semua_tahap', 'longlist'].includes(f.jenis)" class="mt-2 text-center text-[11px] text-slate-400">PDF untuk data besar bisa butuh beberapa detik.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- RAB satuan -->
        <div class="card mt-5 overflow-hidden">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <p class="font-bold text-slate-800">Unduh cepat per RAB</p>
                <div class="relative ms-auto">
                    <Icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput v-model="q" placeholder="Cari unit atau sub komponen" class="w-72 pl-9" />
                </div>
            </div>
            <div class="max-h-96 overflow-y-auto">
                <table class="tbl">
                    <thead class="sticky top-0"><tr><th class="w-24">Unit</th><th>Sub komponen</th><th class="w-36">Status</th><th class="w-40 !text-right">Jumlah</th><th class="w-32 !text-right">Unduh</th></tr></thead>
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
        </div>
    </AuthenticatedLayout>
</template>
