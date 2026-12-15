<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputRupiah from '@/Components/InputRupiah.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import { angka, hitungJumlah, hitungVolume, rupiah, statusWarna } from '@/rupiah';

const props = defineProps({
    rab: Object,
    jalur: Array,
    rows: Array,
    bisaEdit: Boolean,
    akuns: Array,
    satuans: Array,
    sumberDanas: Array,
    kppns: Array,
    aksi: Array,
    riwayat: Array,
    catatans: Array,
    bolehMencatat: Boolean,
    lampirans: Array,
    bolehLampir: Boolean,
    salinTersedia: Object,
});

const user = computed(() => usePage().props.auth.user);
const kolomAksi = computed(() => props.bisaEdit || props.bolehMencatat);

// ---------- Catatan pemeriksa per baris ----------
const catatanPerBaris = computed(() => {
    const m = {};
    props.catatans.forEach((c) => (m[c.rab_rincian_id ?? 0] ??= []).push(c));
    return m;
});
const catatanTerbuka = computed(() => props.catatans.filter((c) => !c.selesai).length);
const catForm = useForm({ rab_rincian_id: null, isi: '' });
const catBaris = ref(undefined); // undefined = tertutup, null = catatan umum, objek = baris
function bukaCatatan(r = null) {
    catForm.reset();
    catForm.clearErrors();
    catForm.rab_rincian_id = r?.id ?? null;
    catBaris.value = r;
}
function simpanCatatan() {
    catForm.post(route('rab.catatan.store', props.rab.id), { preserveScroll: true, onSuccess: () => (catBaris.value = undefined) });
}
const bolehTandai = computed(() => props.bolehMencatat || (user.value.role === 'pic' && user.value.unit_id === props.rab.unit_id));
const tandaiCatatan = (c) => router.patch(route('rab.catatan.selesai', [props.rab.id, c.id]), {}, { preserveScroll: true });
const hapusCatatan = (c) => confirm('Hapus catatan ini?') && router.delete(route('rab.catatan.destroy', [props.rab.id, c.id]), { preserveScroll: true });
const labelBaris = (r) => (r.jenis === 'akun' ? `akun ${r.akun?.kode} ${r.akun?.uraian}` : `"${r.uraian}"`);

// ---------- Lampiran ----------
const unggah = ref(null);
const lampForm = useForm({ berkas: [] });
function kirimLampiran(e) {
    lampForm.berkas = Array.from(e.target.files);
    if (!lampForm.berkas.length) return;
    lampForm.post(route('rab.lampiran.store', props.rab.id), { preserveScroll: true, forceFormData: true, onFinish: () => (unggah.value.value = '') });
}
const hapusLampiran = (l) => confirm(`Hapus lampiran "${l.nama}"?`) && router.delete(route('rab.lampiran.destroy', [props.rab.id, l.id]), { preserveScroll: true });
const ukuran = (b) => (b > 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(b / 1024))} KB`);

// ---------- Salin tahun lalu ----------
const menyalin = ref(false);
function salinTahunLalu() {
    if (!confirm(`Salin ${props.salinTersedia.item} item dari ${props.salinTersedia.label} ke RAB ini?`)) return;
    menyalin.value = true;
    router.post(route('rab.salin', props.rab.id), {}, { preserveScroll: true, onFinish: () => (menyalin.value = false) });
}

// ---------- Alur persetujuan ----------
const alurForm = useForm({ catatan: '' });
const showAlur = ref(null); // 'ajukan' | 'tarik' | 'setujui' | 'kembalikan'
const alurTeks = {
    ajukan: { judul: 'Ajukan RAB ke atasan?', tombol: 'Ajukan', info: 'Setelah diajukan, RAB terkunci sampai disetujui atau dikembalikan.', kelas: 'btn-primary' },
    tarik: { judul: 'Tarik kembali pengajuan?', tombol: 'Tarik kembali', info: 'RAB kembali menjadi Draft dan bisa diubah lagi.', kelas: 'btn-secondary' },
    setujui: { judul: 'Setujui RAB ini?', tombol: 'Setujui', info: 'RAB diteruskan ke Admin Umper untuk diperiksa.', kelas: 'btn-primary' },
    terima: { judul: 'Terima RAB ini?', tombol: 'Terima', info: 'RAB masuk kompilasi usulan Umper dan terkunci.', kelas: 'btn-primary' },
    kembalikan: { judul: 'Kembalikan RAB ke PIC', tombol: 'Kembalikan', info: 'Tulis apa yang perlu diperbaiki. PIC akan melihat catatan ini.', kelas: 'btn-danger' },
    buka: { judul: 'Buka kembali RAB ini?', tombol: 'Buka kembali', info: 'Status kembali ke Disetujui atasan sehingga Admin bisa mengoreksi, lalu menerima lagi. Bisa dilakukan selama Pagu Kebutuhan belum ditetapkan.', kelas: 'btn-primary' },
};
function bukaAlur(a) {
    alurForm.reset();
    alurForm.clearErrors();
    showAlur.value = a;
}
function jalankanAlur() {
    alurForm.post(route('rab.aksi', [props.rab.id, showAlur.value]), { preserveScroll: true, onSuccess: () => (showAlur.value = null) });
}
const catatanKembali = computed(() => (props.rab.status === 'dikembalikan' ? props.riwayat.find((r) => r.kode_aksi === 'kembalikan') : null));
const waktu = (t) => new Date(t).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const ikonAksi = { ajukan: 'bg-sky-500', tarik: 'bg-slate-400', setujui: 'bg-brand-600', kembalikan: 'bg-red-500', terima: 'bg-lime-500', buka: 'bg-amber-500' };

// ---------- Pohon baris ----------
const anak = computed(() => {
    const m = {};
    props.rows.forEach((r) => (m[r.parent_id ?? 0] ??= []).push(r));
    return m;
});
const flat = computed(() => {
    const out = [];
    const walk = (pid, depth) => (anak.value[pid] ?? []).forEach((r) => {
        out.push({ ...r, depth });
        walk(r.id, depth + 1);
    });
    walk(0, 0);
    return out;
});
const akunTerpakai = computed(() => new Set(props.rows.filter((r) => r.jenis === 'akun').map((r) => r.akun_id)));

const perJenis = computed(() => {
    const m = {};
    props.rows.filter((r) => r.jenis === 'akun').forEach((r) => {
        const jb = props.akuns.find((a) => a.id === r.akun_id)?.jenis_belanja?.nama ?? 'Lainnya';
        m[jb] = (m[jb] ?? 0) + r.jumlah;
    });
    return m;
});

const faktorTeks = (r) =>
    [1, 2, 3, 4]
        .filter((i) => r[`f${i}_vol`])
        .map((i) => `${angka(r[`f${i}_vol`])} ${r[`f${i}_sat`]}`)
        .join(' × ');

// ---------- Volume keluaran ----------
const outForm = useForm({ volume: props.rab.volume, satuan: props.rab.satuan });
const simpanOutput = () => outForm.put(route('rab.update', props.rab.id), { preserveScroll: true });

// ---------- Tambah akun ----------
const showAkun = ref(false);
const cariAkun = ref('');
const akunForm = useForm({ jenis: 'akun', akun_id: null });
const akunPilihan = computed(() => {
    const k = cariAkun.value.toLowerCase();
    return props.akuns.filter((a) => !akunTerpakai.value.has(a.id) && (!k || `${a.kode} ${a.uraian}`.toLowerCase().includes(k)));
});
function pilihAkun(a) {
    akunForm.akun_id = a.id;
    akunForm.post(route('rab.baris.store', props.rab.id), {
        preserveScroll: true,
        onSuccess: () => {
            showAkun.value = false;
            cariAkun.value = '';
        },
    });
}

// ---------- Kelompok ----------
const showKel = ref(false);
const kelEdit = ref(null);
const kelForm = useForm({ jenis: 'kelompok', parent_id: null, uraian: '' });
function bukaKelompok(parent, row = null) {
    kelEdit.value = row;
    kelForm.clearErrors();
    kelForm.parent_id = parent?.id ?? null;
    kelForm.uraian = row?.uraian ?? '';
    showKel.value = true;
}
function simpanKelompok() {
    const opts = { preserveScroll: true, onSuccess: () => (showKel.value = false) };
    kelEdit.value
        ? kelForm.transform((d) => ({ uraian: d.uraian })).put(route('rab.baris.update', [props.rab.id, kelEdit.value.id]), opts)
        : kelForm.transform((d) => d).post(route('rab.baris.store', props.rab.id), opts);
}

// ---------- Item (edit di baris) ----------
const kppnDefault = props.kppns.find((k) => k.is_default)?.id ?? null;
const sdDefault = props.sumberDanas.find((s) => s.is_default)?.id ?? props.sumberDanas[0]?.id;
const item = useForm({
    jenis: 'item', parent_id: null, uraian: '',
    f1_vol: '', f1_sat: '', f2_vol: '', f2_sat: '', f3_vol: '', f3_sat: '', f4_vol: '', f4_sat: '',
    satuan: '', harga_satuan: '', sumber_dana_id: sdDefault, kppn_id: kppnDefault, peran: 'utama', catatan: '',
});
const editId = ref(null); // id baris yang diedit, atau 'baru-<parentId>'

// Satuan hasil: otomatis dari huruf awal tiap satuan faktor (9 ORG x 2 HARI = OH), boleh diganti.
const satuanAuto = (r) => {
    const sat = [1, 2, 3, 4].map((i) => r[`f${i}_sat`]).filter(Boolean);
    return sat.length === 1 ? sat[0] : sat.map((x) => x.charAt(0).toUpperCase()).join('');
};
const satuanOtomatis = computed(() => satuanAuto(item));
const faktorTampil = ref(1);

function mulaiItem(parent, row = null) {
    item.clearErrors();
    item.parent_id = parent?.id ?? null;
    for (const k of ['uraian', 'satuan', 'catatan', 'harga_satuan']) item[k] = row?.[k] ?? '';
    for (const i of [1, 2, 3, 4]) {
        item[`f${i}_vol`] = row?.[`f${i}_vol`] ?? '';
        item[`f${i}_sat`] = row?.[`f${i}_sat`] ?? '';
    }
    item.sumber_dana_id = row?.sumber_dana_id ?? sdDefault;
    item.kppn_id = row?.kppn_id ?? kppnDefault;
    item.peran = row?.peran ?? 'utama';
    // Kosong = ikut otomatis; terisi hanya bila sebelumnya diganti manual.
    item.satuan = row && row.satuan && row.satuan !== satuanAuto(row) ? row.satuan : '';
    faktorTampil.value = row ? Math.max(1, [1, 2, 3, 4].filter((i) => row[`f${i}_vol`]).length) : 1;
    editId.value = row ? row.id : `baru-${parent.id}`;
    nextTick(() => document.getElementById('item-uraian')?.focus());
}
const batalItem = () => (editId.value = null);

const pratinjau = computed(() => {
    const vol = hitungVolume([item.f1_vol, item.f2_vol, item.f3_vol, item.f4_vol]);
    return { vol, jumlah: hitungJumlah(vol, item.harga_satuan) };
});

function simpanItem() {
    const kosong = (v) => (v === '' ? null : v);
    item.transform((d) => {
        const out = { ...d };
        for (const i of [1, 2, 3, 4]) {
            out[`f${i}_vol`] = kosong(d[`f${i}_vol`]);
            out[`f${i}_sat`] = kosong(d[`f${i}_sat`]);
        }
        out.satuan = kosong(d.satuan);
        if (typeof editId.value === 'number') {
            delete out.jenis;
            delete out.parent_id;
        }
        return out;
    });
    const opts = { preserveScroll: true, onSuccess: () => (editId.value = null) };
    typeof editId.value === 'number'
        ? item.put(route('rab.baris.update', [props.rab.id, editId.value]), opts)
        : item.post(route('rab.baris.store', props.rab.id), opts);
}

function hapus(r) {
    const pesan = r.jenis === 'item' ? `Hapus "${r.uraian}"?` : `Hapus ${r.jenis === 'akun' ? 'akun ' + r.akun?.kode : 'kelompok "' + r.uraian + '"'} beserta semua isinya?`;
    if (confirm(pesan)) router.delete(route('rab.baris.destroy', [props.rab.id, r.id]), { preserveScroll: true });
}

// Baris "tambah item" muncul tepat setelah anak terakhir dari induknya.
const posisiBaru = computed(() => {
    if (typeof editId.value !== 'string') return null;
    const pid = Number(editId.value.split('-')[1]);
    const idx = flat.value.findIndex((r) => r.id === pid);
    let akhir = idx;
    for (let i = idx + 1; i < flat.value.length && flat.value[i].depth > flat.value[idx].depth; i++) akhir = i;
    return { setelah: flat.value[akhir]?.id, depth: flat.value[idx].depth + 1 };
});
</script>

<template>
    <AuthenticatedLayout title="RAB">
        <!-- Kepala -->
        <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <Link :href="{ kabid: route('persetujuan.index'), admin: route('pemeriksaan.index'), pimpinan: route('rekap.index') }[$page.props.auth.user.role] ?? route('rab.index')" class="text-xs font-semibold text-brand-700 hover:underline">← Kembali ke daftar</Link>
                <div class="mt-2 flex flex-wrap items-center gap-1 text-[11px] text-slate-400">
                    <template v-for="(j, i) in jalur.slice(0, -1)" :key="i">
                        <span :title="j.uraian"><b class="text-slate-500">{{ j.level }}</b> {{ j.kode }}</span>
                        <Icon name="chevronRight" class="h-3 w-3" />
                    </template>
                </div>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">
                    <span class="font-mono text-brand-700">{{ jalur.at(-1)?.kode }}</span> {{ jalur.at(-1)?.uraian }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">Komponen {{ jalur.at(-2)?.kode }} {{ jalur.at(-2)?.uraian }} · {{ rab.unit.kode }} · TA {{ rab.tahun_anggaran.tahun }}</p>
            </div>
            <div class="card flex items-center gap-5 px-5 py-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total RAB</p>
                    <p class="text-2xl font-extrabold tabular-nums text-slate-900">{{ rupiah(rab.total) }}</p>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <span class="badge" :class="statusWarna[rab.status]">{{ rab.status_label }}</span>
                    <div class="flex gap-3 text-xs">
                        <a :href="route('unduh.rab.excel', rab.id)" class="link-action">Excel ↓</a>
                        <a :href="route('unduh.rab.pdf', rab.id)" class="link-action">PDF ↓</a>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="catatanKembali" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-5 py-4">
            <p class="text-sm font-bold text-red-700">Dikembalikan oleh {{ catatanKembali.oleh }} · {{ waktu(catatanKembali.waktu) }}</p>
            <p class="mt-1 whitespace-pre-line text-sm text-red-800">{{ catatanKembali.catatan }}</p>
        </div>

        <div v-if="aksi.length" class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-brand-200 bg-brand-50 px-5 py-3">
            <p class="text-sm text-brand-900">
                <template v-if="aksi.includes('ajukan')">Sudah selesai mengisi? Ajukan RAB ini ke atasan untuk disetujui.</template>
                <template v-else-if="aksi.includes('setujui')">RAB ini menunggu keputusan Anda.<span v-if="$page.props.auth.user.role === 'admin'"> Unit ini tidak punya Kabid/Kabag aktif, jadi Admin memutuskan sebagai pengganti.</span></template>
                <template v-else-if="aksi.includes('terima')">RAB sudah disetujui atasan. Periksa, koreksi bila perlu, lalu terima atau kembalikan ke PIC.</template>
                <template v-else-if="aksi.includes('buka')">RAB sudah diterima. Bila masih ada yang salah, buka kembali untuk dikoreksi Admin atau kembalikan ke PIC.</template>
                <template v-else>RAB sedang menunggu persetujuan atasan.</template>
            </p>
            <div class="ms-auto flex gap-2">
                <button v-if="aksi.includes('tarik')" class="btn-secondary" @click="bukaAlur('tarik')">Tarik kembali</button>
                <button v-if="aksi.includes('buka')" class="btn-secondary" @click="bukaAlur('buka')">Buka kembali</button>
                <button v-if="aksi.includes('kembalikan')" class="btn-danger" @click="bukaAlur('kembalikan')">Kembalikan</button>
                <button v-if="aksi.includes('setujui')" class="btn-primary" @click="bukaAlur('setujui')">Setujui</button>
                <button v-if="aksi.includes('terima')" class="btn-primary" @click="bukaAlur('terima')">Terima</button>
                <button v-if="aksi.includes('ajukan')" class="btn-primary" @click="bukaAlur('ajukan')">Ajukan ke atasan</button>
            </div>
        </div>
        <div v-else-if="!bisaEdit" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            RAB ini hanya bisa dilihat. PIC unit hanya dapat mengubah RAB berstatus Draft atau Dikembalikan.
        </div>

        <div class="grid gap-5 xl:grid-cols-[1fr_280px]">
            <!-- Tabel rincian -->
            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                    <p class="text-sm font-bold text-slate-800">Rincian anggaran</p>
                    <span class="text-xs text-slate-400">VOL dan jumlah dihitung otomatis.</span>
                    <button v-if="bisaEdit" class="btn-primary ms-auto" @click="showAkun = true">+ Akun</button>
                </div>

                <div v-if="!rows.length" class="p-12 text-center">
                    <p class="font-semibold text-slate-700">RAB masih kosong.</p>
                    <p class="mt-1 text-sm text-slate-500">Mulai dengan menambah akun belanja, lalu isi item di bawahnya.</p>
                    <button v-if="bisaEdit" class="btn-primary mt-4" @click="showAkun = true">+ Akun</button>
                    <div v-if="salinTersedia" class="mx-auto mt-6 max-w-md rounded-xl border border-lime-300 bg-lime-50 p-4 text-left">
                        <p class="text-sm font-bold text-brand-900">Mulai dari tahun lalu?</p>
                        <p class="mt-1 text-xs text-slate-600">Ada {{ salinTersedia.label }} untuk sub komponen ini: {{ salinTersedia.item }} item, total {{ rupiah(salinTersedia.total) }}. Rinciannya bisa disalin lalu disesuaikan.</p>
                        <button class="btn-secondary mt-3" :disabled="menyalin" @click="salinTahunLalu">Salin rincian tahun lalu</button>
                    </div>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="tbl text-[13px]">
                        <thead>
                            <tr>
                                <th>Uraian</th>
                                <th class="w-52">Rincian volume</th>
                                <th class="w-24 !text-right">Vol</th>
                                <th class="w-32 !text-right">Harga satuan</th>
                                <th class="w-36 !text-right">Jumlah</th>
                                <th class="w-14">SD</th>
                                <th v-if="kolomAksi" class="w-40"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="r in flat" :key="r.id">
                                <!-- Baris tampil -->
                                <tr v-if="editId !== r.id" :class="{ 'bg-brand-50/70': r.jenis === 'akun', 'bg-slate-50/70': r.jenis === 'kelompok' }">
                                    <td :style="{ paddingLeft: 16 + r.depth * 22 + 'px' }">
                                        <template v-if="r.jenis === 'akun'">
                                            <span class="font-mono font-bold text-brand-700">{{ r.akun?.kode }}</span>
                                            <span class="ms-2 font-bold text-slate-900">{{ r.akun?.uraian }}</span>
                                        </template>
                                        <span v-else-if="r.jenis === 'kelompok'" class="font-semibold text-slate-800">{{ r.uraian }}</span>
                                        <template v-else>
                                            <span class="text-slate-700">- {{ r.uraian }}</span>
                                            <span v-if="r.peran === 'pendukung'" class="ms-1.5 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500" title="Pendukung">P</span>
                                            <span v-if="r.catatan" class="block text-[11px] text-slate-400">{{ r.catatan }}</span>
                                        </template>
                                    </td>
                                    <td class="text-xs text-slate-500">{{ r.jenis === 'item' ? faktorTeks(r) : '' }}</td>
                                    <td class="text-right tabular-nums">{{ r.jenis === 'item' ? `${angka(r.volume)} ${r.satuan}` : '' }}</td>
                                    <td class="text-right tabular-nums">{{ r.jenis === 'item' ? angka(r.harga_satuan) : '' }}</td>
                                    <td class="text-right font-semibold tabular-nums" :class="r.jenis === 'item' ? 'text-slate-800' : 'text-slate-900'">{{ angka(r.jumlah) }}</td>
                                    <td class="text-xs">{{ r.jenis === 'item' ? sumberDanas.find((s) => s.id === r.sumber_dana_id)?.kode : '' }}</td>
                                    <td v-if="kolomAksi" class="whitespace-nowrap text-right text-xs">
                                        <button v-if="bolehMencatat" class="me-2 font-semibold text-amber-600 hover:underline" @click="bukaCatatan(r)">Catat</button>
                                        <template v-if="!bisaEdit" />
                                        <template v-else-if="r.jenis !== 'item'">
                                            <button class="link-action" @click="mulaiItem(r)">+ Item</button>
                                            <button class="link-action ms-2" @click="bukaKelompok(r)">+ Kelompok</button>
                                            <button v-if="r.jenis === 'kelompok'" class="link-action ms-2" @click="bukaKelompok(null, r)">Ubah</button>
                                        </template>
                                        <button v-else class="link-action" @click="mulaiItem(null, r)">Ubah</button>
                                        <button v-if="bisaEdit" class="ms-2 font-medium text-red-600 hover:underline" @click="hapus(r)">Hapus</button>
                                    </td>
                                </tr>

                                <!-- Catatan pemeriksa untuk baris ini -->
                                <tr v-if="catatanPerBaris[r.id]?.length && editId !== r.id">
                                    <td :colspan="kolomAksi ? 7 : 6" class="!py-1.5" :style="{ paddingLeft: 16 + r.depth * 22 + 'px' }">
                                        <div v-for="c in catatanPerBaris[r.id]" :key="c.id" class="mb-1 flex items-start gap-2 rounded-lg px-3 py-1.5 text-xs" :class="c.selesai ? 'bg-slate-50 text-slate-400' : 'bg-amber-50 text-amber-900 ring-1 ring-amber-200'">
                                            <Icon name="chat" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                            <span class="min-w-0 flex-1" :class="{ 'line-through': c.selesai }"><b>{{ c.oleh }}</b>: <span class="whitespace-pre-line">{{ c.isi }}</span></span>
                                            <span class="shrink-0 text-[10px] opacity-70">{{ waktu(c.waktu) }}</span>
                                            <button v-if="bolehTandai" class="shrink-0 font-semibold hover:underline" @click="tandaiCatatan(c)">{{ c.selesai ? 'Buka lagi' : 'Tandai selesai' }}</button>
                                            <button v-if="c.user_id === user.id" class="shrink-0 text-red-600 hover:underline" @click="hapusCatatan(c)">Hapus</button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Baris sunting (ubah item) -->
                                <tr v-if="editId === r.id || posisiBaru?.setelah === r.id" class="bg-lime-50/60">
                                    <td :colspan="kolomAksi ? 7 : 6" class="!p-0">
                                        <form class="space-y-3 border-y-2 border-lime-300 p-4" :style="{ paddingLeft: 16 + (editId === r.id ? r.depth : posisiBaru.depth) * 22 + 'px' }" @submit.prevent="simpanItem" @keydown.esc="batalItem">
                                            <div class="grid gap-3 md:grid-cols-[1fr_160px_150px_110px]">
                                                <div>
                                                    <InputLabel value="Uraian item" />
                                                    <TextInput id="item-uraian" v-model="item.uraian" placeholder="mis. Honor narasumber eselon II" />
                                                    <InputError :message="item.errors.uraian" class="mt-1" />
                                                </div>
                                                <div>
                                                    <InputLabel value="Harga satuan (Rp)" />
                                                    <InputRupiah v-model="item.harga_satuan" placeholder="mis. 50.000" />
                                                    <InputError :message="item.errors.harga_satuan" class="mt-1" />
                                                </div>
                                                <div>
                                                    <InputLabel value="Sumber dana" />
                                                    <select v-model="item.sumber_dana_id" class="input">
                                                        <option v-for="s in sumberDanas" :key="s.id" :value="s.id">{{ s.kode }}</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <InputLabel value="KPPN" />
                                                    <select v-model="item.kppn_id" class="input">
                                                        <option v-for="k in kppns" :key="k.id" :value="k.id">{{ k.kode }}</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap items-end gap-2">
                                                <template v-for="i in faktorTampil" :key="i">
                                                    <span v-if="i > 1" class="pb-2.5 font-bold text-slate-400">×</span>
                                                    <div class="w-36">
                                                        <InputLabel :value="`Faktor ${i}`" />
                                                        <div class="flex">
                                                            <input v-model="item[`f${i}_vol`]" type="number" step="any" min="0" class="input !w-16 rounded-r-none text-right" />
                                                            <select v-model="item[`f${i}_sat`]" class="input rounded-l-none border-l-0 !px-2">
                                                                <option value="">sat</option>
                                                                <option v-for="s in satuans" :key="s" :value="s">{{ s }}</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </template>
                                                <button v-if="faktorTampil < 4" type="button" class="pb-2.5 text-xs font-semibold text-brand-700 hover:underline" @click="faktorTampil++">+ faktor</button>
                                                <div class="ms-auto flex items-end gap-4 text-right">
                                                    <div>
                                                        <p class="text-[11px] font-semibold uppercase text-slate-400">Vol</p>
                                                        <p class="font-bold tabular-nums">{{ angka(pratinjau.vol) }}</p>
                                                    </div>
                                                    <div class="w-24 text-left">
                                                        <p class="text-[11px] font-semibold uppercase text-slate-400" title="Kosongkan agar dibuat otomatis dari satuan faktor">Satuan hasil</p>
                                                        <input v-model="item.satuan" maxlength="20" class="input !py-1 text-sm uppercase" :placeholder="satuanOtomatis || 'otomatis'" @input="item.satuan = item.satuan.toUpperCase()" />
                                                    </div>
                                                    <div>
                                                        <p class="text-[11px] font-semibold uppercase text-slate-400">Jumlah</p>
                                                        <p class="text-lg font-extrabold tabular-nums text-brand-800">{{ rupiah(pratinjau.jumlah) }}</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <InputError :message="item.errors.f1_vol || item.errors.f1_sat || item.errors.f2_vol || item.errors.f2_sat || item.errors.f3_vol || item.errors.f3_sat || item.errors.f4_vol || item.errors.f4_sat" />
                                            <div class="flex items-center gap-3">
                                                <select v-model="item.peran" class="input !w-32 text-xs" title="Utama atau pendukung (kolom U/P di RKA)">
                                                    <option value="utama">Utama</option>
                                                    <option value="pendukung">Pendukung</option>
                                                </select>
                                                <TextInput v-model="item.catatan" placeholder="Catatan (opsional), mis. dasar SBM" class="max-w-md text-xs" />
                                                <span class="ms-auto text-[11px] text-slate-400">Enter untuk simpan, Esc untuk batal</span>
                                                <SecondaryButton @click="batalItem">Batal</SecondaryButton>
                                                <button class="btn-primary" :disabled="item.processing">Simpan item</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot>
                            <tr class="bg-brand-900 text-white">
                                <td colspan="4" class="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider">Total</td>
                                <td class="px-4 py-3 text-right font-extrabold tabular-nums">{{ angka(rab.total) }}</td>
                                <td :colspan="kolomAksi ? 2 : 1"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Panel samping -->
            <div class="space-y-5">
                <div class="card p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Volume keluaran</p>
                    <form class="mt-3 flex gap-2" @submit.prevent="simpanOutput">
                        <TextInput v-model="outForm.volume" type="number" step="any" min="0" class="w-24 text-right" :disabled="!bisaEdit" />
                        <select v-model="outForm.satuan" class="input" :disabled="!bisaEdit">
                            <option :value="null">-</option>
                            <option v-for="s in satuans" :key="s" :value="s">{{ s }}</option>
                        </select>
                        <button v-if="bisaEdit && outForm.isDirty" class="btn-primary !px-3">Simpan</button>
                    </form>
                </div>
                <div v-if="catatans.length || bolehMencatat" class="card p-5">
                    <div class="flex items-center">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Catatan pemeriksa</p>
                        <span v-if="catatanTerbuka" class="ms-2 rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-bold text-white">{{ catatanTerbuka }} terbuka</span>
                        <button v-if="bolehMencatat" class="ms-auto text-xs font-semibold text-brand-700 hover:underline" @click="bukaCatatan(null)">+ Catatan umum</button>
                    </div>
                    <p v-if="!catatans.length" class="mt-3 text-xs text-slate-400">Belum ada catatan. Klik "Catat" di baris mana pun untuk memberi catatan per item.</p>
                    <ul class="mt-3 space-y-2">
                        <li v-for="c in catatans" :key="c.id" class="rounded-lg px-3 py-2 text-xs" :class="c.selesai ? 'bg-slate-50 text-slate-400' : 'bg-amber-50 text-amber-900'">
                            <p class="font-semibold">{{ c.oleh }} · {{ c.rab_rincian_id ? labelBaris(rows.find((r) => r.id === c.rab_rincian_id) ?? {}) : 'umum' }}</p>
                            <p class="mt-0.5 whitespace-pre-line" :class="{ 'line-through': c.selesai }">{{ c.isi }}</p>
                            <p class="mt-1 flex gap-3 text-[10px]">
                                <span class="opacity-70">{{ waktu(c.waktu) }}<template v-if="c.selesai"> · selesai oleh {{ c.selesai_oleh }}</template></span>
                                <button v-if="bolehTandai" class="ms-auto font-semibold hover:underline" @click="tandaiCatatan(c)">{{ c.selesai ? 'Buka lagi' : 'Tandai selesai' }}</button>
                            </p>
                        </li>
                    </ul>
                </div>
                <div class="card p-5">
                    <div class="flex items-center">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Lampiran</p>
                        <span class="ms-1 text-[10px] text-slate-400">(opsional)</span>
                        <label v-if="bolehLampir" class="ms-auto cursor-pointer text-xs font-semibold text-brand-700 hover:underline">
                            {{ lampForm.processing ? 'Mengunggah…' : '+ Unggah' }}
                            <input ref="unggah" type="file" multiple class="hidden" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.zip" @change="kirimLampiran" />
                        </label>
                    </div>
                    <InputError :message="lampForm.errors.berkas || Object.entries(lampForm.errors).find(([k]) => k.startsWith('berkas.'))?.[1]" class="mt-2" />
                    <ul v-if="lampirans.length" class="mt-3 space-y-2">
                        <li v-for="l in lampirans" :key="l.id" class="flex items-center gap-2 text-sm">
                            <Icon name="doc" class="h-4 w-4 shrink-0 text-slate-400" />
                            <a :href="route('rab.lampiran.show', [rab.id, l.id])" class="min-w-0 flex-1 truncate font-medium text-brand-700 hover:underline" :title="l.nama">{{ l.nama }}</a>
                            <span class="shrink-0 text-[11px] text-slate-400">{{ ukuran(l.ukuran) }}</span>
                            <button v-if="bolehLampir" class="shrink-0 text-xs text-red-600 hover:underline" @click="hapusLampiran(l)">✕</button>
                        </li>
                    </ul>
                    <p v-else class="mt-3 text-xs text-slate-400">TOR, surat penawaran, atau dokumen pendukung lain. PDF, Office, gambar, atau ZIP, maksimal 10 MB per berkas.</p>
                </div>
                <div class="card p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Per jenis belanja</p>
                    <div v-for="(n, jb) in perJenis" :key="jb" class="mt-3 flex justify-between text-sm">
                        <span class="text-slate-600">{{ jb }}</span>
                        <span class="font-semibold tabular-nums">{{ rupiah(n) }}</span>
                    </div>
                    <p v-if="!Object.keys(perJenis).length" class="mt-3 text-sm text-slate-400">Belum ada akun.</p>
                </div>
                <div class="card p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Riwayat</p>
                    <ol v-if="riwayat.length" class="mt-3 space-y-4">
                        <li v-for="r in riwayat" :key="r.id" class="flex gap-3">
                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" :class="ikonAksi[r.kode_aksi] ?? 'bg-slate-300'"></span>
                            <div class="min-w-0 text-sm">
                                <p><b class="text-slate-800">{{ r.oleh }}</b> <span class="text-slate-500">{{ r.aksi.toLowerCase() }}</span></p>
                                <p class="text-[11px] text-slate-400">{{ waktu(r.waktu) }} · {{ rupiah(r.total) }}</p>
                                <p v-if="r.catatan" class="mt-1 whitespace-pre-line rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ r.catatan }}</p>
                            </div>
                        </li>
                    </ol>
                    <p v-else class="mt-3 text-sm text-slate-400">Belum pernah diajukan.</p>
                </div>
                <div v-if="bisaEdit && $page.props.auth.user.role === 'pic'" class="rounded-2xl bg-brand-900 p-5 text-sm text-brand-100">
                    <p class="font-bold text-lime-300">Cara mengisi</p>
                    <ol class="mt-2 list-decimal space-y-1 ps-4 text-xs leading-relaxed">
                        <li>Tambah akun belanja (mis. 521211 Belanja Bahan).</li>
                        <li>Pakai kelompok bila perlu, mis. "Konsumsi rapat".</li>
                        <li>Isi item: faktor volume × harga. Contoh 9 ORG × 2 HR.</li>
                        <li>Jumlah dan total terhitung sendiri.</li>
                    </ol>
                </div>
            </div>
        </div>

        <!-- Modal pilih akun -->
        <Modal :show="showAkun" max-width="xl" @close="showAkun = false">
            <div class="p-7">
                <h3 class="text-lg font-bold text-slate-900">Pilih akun belanja</h3>
                <div class="relative mt-4">
                    <Icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput v-model="cariAkun" placeholder="Cari kode atau nama akun" class="pl-9" autofocus />
                </div>
                <div class="mt-3 max-h-80 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200">
                    <button v-for="a in akunPilihan" :key="a.id" type="button" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm hover:bg-brand-50" :disabled="akunForm.processing" @click="pilihAkun(a)">
                        <span class="font-mono font-bold text-brand-700">{{ a.kode }}</span>
                        <span class="flex-1 text-slate-700">{{ a.uraian }}</span>
                        <span class="text-xs text-slate-400">{{ a.jenis_belanja?.nama }}</span>
                    </button>
                    <p v-if="!akunPilihan.length" class="p-4 text-center text-sm text-slate-400">Tidak ada akun yang cocok.</p>
                </div>
                <InputError :message="akunForm.errors.akun_id" class="mt-2" />
            </div>
        </Modal>

        <!-- Modal alur -->
        <Modal :show="!!showAlur" max-width="md" @close="showAlur = null">
            <form v-if="showAlur" class="space-y-4 p-7" @submit.prevent="jalankanAlur">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">{{ alurTeks[showAlur].judul }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ alurTeks[showAlur].info }}</p>
                </div>
                <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm">
                    <span class="font-mono font-bold text-brand-700">{{ jalur.at(-1)?.kode }}</span> {{ jalur.at(-1)?.uraian }}
                    <b class="float-right tabular-nums">{{ rupiah(rab.total) }}</b>
                </p>
                <div v-if="showAlur !== 'tarik'">
                    <InputLabel :value="showAlur === 'kembalikan' ? 'Catatan perbaikan (wajib)' : 'Catatan (opsional)'" />
                    <textarea v-model="alurForm.catatan" rows="4" class="input" :required="showAlur === 'kembalikan'"></textarea>
                    <InputError :message="alurForm.errors.catatan" class="mt-1" />
                </div>
                <InputError :message="alurForm.errors.alur" />
                <div class="flex justify-end gap-3">
                    <SecondaryButton @click="showAlur = null">Batal</SecondaryButton>
                    <button :class="alurTeks[showAlur].kelas" :disabled="alurForm.processing">{{ alurTeks[showAlur].tombol }}</button>
                </div>
            </form>
        </Modal>

        <!-- Modal catatan pemeriksa -->
        <Modal :show="catBaris !== undefined" max-width="md" @close="catBaris = undefined">
            <form class="space-y-4 p-7" @submit.prevent="simpanCatatan">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Catatan untuk PIC</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ catBaris ? 'Pada ' + labelBaris(catBaris) : 'Catatan umum untuk RAB ini' }}</p>
                </div>
                <div>
                    <textarea v-model="catForm.isi" rows="4" class="input" placeholder="mis. Harga satuan melebihi SBM, mohon disesuaikan" required autofocus></textarea>
                    <InputError :message="catForm.errors.isi" class="mt-1" />
                </div>
                <p class="text-xs text-slate-400">Catatan langsung terlihat oleh PIC. Untuk mengembalikan RAB, tetap pakai tombol Kembalikan.</p>
                <div class="flex justify-end gap-3">
                    <SecondaryButton @click="catBaris = undefined">Batal</SecondaryButton>
                    <button class="btn-primary" :disabled="catForm.processing">Simpan catatan</button>
                </div>
            </form>
        </Modal>

        <!-- Modal kelompok -->
        <Modal :show="showKel" max-width="md" @close="showKel = false">
            <form class="space-y-4 p-7" @submit.prevent="simpanKelompok">
                <h3 class="text-lg font-bold text-slate-900">{{ kelEdit ? 'Ubah' : 'Tambah' }} kelompok</h3>
                <div>
                    <InputLabel value="Nama kelompok" />
                    <TextInput v-model="kelForm.uraian" placeholder="mis. Konsumsi rapat" required autofocus />
                    <InputError :message="kelForm.errors.uraian" class="mt-1" />
                </div>
                <div class="flex justify-end gap-3">
                    <SecondaryButton @click="showKel = false">Batal</SecondaryButton>
                    <button class="btn-primary" :disabled="kelForm.processing">Simpan</button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
