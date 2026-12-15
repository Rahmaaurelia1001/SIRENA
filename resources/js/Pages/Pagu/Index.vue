<script setup>
import InputRupiah from '@/Components/InputRupiah.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { angka, hitungJumlah, hitungVolume, rupiah } from '@/rupiah';

const props = defineProps({
    ta: Object, tahapList: Object, versis: Array, versi: Object, pembanding: Object, total: Number, totalLama: Number,
    ringkas: Array, units: Array, unitDipilih: Number, items: Array, bisaUbah: Boolean, satuans: Array, isAdmin: Boolean,
    rabProses: Object, rabBelumMasuk: Object,
});
const jumlahProses = computed(() => Object.values(props.rabProses ?? {}).reduce((a, b) => a + b, 0));

const tahapKeys = Object.keys(props.tahapList);
const versiPerTahap = computed(() => Object.fromEntries(tahapKeys.map((t) => [t, props.versis.filter((v) => v.tahap === t)])));
const adaTerbuka = computed(() => props.versis.some((v) => v.status === 'terbuka'));
const tahapAktif = computed(() => [...tahapKeys].reverse().find((t) => versiPerTahap.value[t].length) ?? null);

const pilih = (params) => router.get(route('pagu.index'), { versi: props.versi?.id, unit: props.unitDipilih, ...params }, { preserveScroll: true, preserveState: true });

const selisih = (baru, lama) => (lama === null || lama === undefined ? null : baru - lama);
const kelasSelisih = (d) => (d > 0 ? 'text-sky-700' : d < 0 ? 'text-red-600' : 'text-slate-400');
const tandaSelisih = (d) => (d === null ? '' : (d > 0 ? '+' : d < 0 ? '−' : '') + angka(Math.abs(d)));
const tglPendek = (t) => (t ? new Date(t).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '');

// ----- Buat versi -----
const showBuat = ref(false);
const buatForm = useForm({ tahap: '', label: '', alasan: '', pagu_batas: '' });
const pilihanBuat = computed(() => {
    const out = [];
    if (!tahapAktif.value) return [{ tahap: 'kebutuhan', jenis: 'mulai' }];
    out.push({ tahap: tahapAktif.value, jenis: 'revisi' });
    const next = tahapKeys[tahapKeys.indexOf(tahapAktif.value) + 1];
    if (next) out.push({ tahap: next, jenis: 'mulai' });
    return out;
});
function bukaBuat(p) {
    buatForm.reset();
    buatForm.clearErrors();
    buatForm.tahap = p.tahap;
    showBuat.value = true;
}
const buatJenis = computed(() => pilihanBuat.value.find((p) => p.tahap === buatForm.tahap)?.jenis);
function simpanBuat() {
    buatForm.transform((d) => ({ ...d, pagu_batas: d.pagu_batas === '' ? null : d.pagu_batas })).post(route('pagu.versi.store'), { onSuccess: () => (showBuat.value = false) });
}

// ----- Ubah info versi -----
const showInfo = ref(false);
const infoForm = useForm({ label: '', alasan: '', pagu_batas: '' });
function bukaInfo() {
    infoForm.label = props.versi.label;
    infoForm.alasan = props.versi.alasan ?? '';
    infoForm.pagu_batas = props.versi.pagu_batas ?? '';
    showInfo.value = true;
}
function simpanInfo() {
    infoForm.transform((d) => ({ ...d, pagu_batas: d.pagu_batas === '' ? null : d.pagu_batas })).put(route('pagu.versi.update', props.versi.id), { preserveScroll: true, onSuccess: () => (showInfo.value = false) });
}
function tetapkan() {
    if (confirm(`Tetapkan ${props.versi.tahap_label} ${props.versi.label}? Setelah ditetapkan, perubahan berikutnya harus lewat versi revisi baru.`))
        router.post(route('pagu.versi.tetapkan', props.versi.id), {}, { preserveScroll: true });
}
function hapusVersi() {
    if (confirm(`Hapus versi ${props.versi.label} yang masih terbuka? Semua perubahan di versi ini hilang.`)) router.delete(route('pagu.versi.destroy', props.versi.id));
}

// ----- Item -----
const grup = computed(() => {
    const out = [];
    props.items.forEach((i) => {
        let g = out.find((x) => x.sub === i.sub_komponen_id);
        if (!g) out.push((g = { sub: i.sub_komponen_id, kode: i.sub_kode, uraian: i.sub_uraian, komp: i.komp_kode, akun: [] }));
        let a = g.akun.find((x) => x.id === i.akun_id);
        if (!a) g.akun.push((a = { id: i.akun_id, kode: i.akun?.kode, uraian: i.akun?.uraian, items: [] }));
        a.items.push(i);
    });
    out.forEach((g) => g.akun.forEach((a) => (a.total = a.items.reduce((n, i) => n + i.jumlah, 0))));
    return out;
});
const editId = ref(null);
const itemForm = useForm({ f1_vol: '', f2_vol: '', f3_vol: '', f4_vol: '', harga_satuan: '', catatan: '' });
function mulaiEdit(i) {
    editId.value = i.id;
    for (const k of ['f1_vol', 'f2_vol', 'f3_vol', 'f4_vol', 'harga_satuan', 'catatan']) itemForm[k] = i[k] ?? '';
    itemForm.clearErrors();
}
const editItem = computed(() => props.items.find((i) => i.id === editId.value));
const pratinjau = computed(() => {
    const v = hitungVolume([itemForm.f1_vol, itemForm.f2_vol, itemForm.f3_vol, itemForm.f4_vol]);
    return { v, j: hitungJumlah(v, itemForm.harga_satuan) };
});
function simpanItem() {
    itemForm.transform((d) => Object.fromEntries(Object.entries(d).map(([k, v]) => [k, v === '' ? null : v]))).put(route('pagu.item.update', editId.value), {
        preserveScroll: true,
        onSuccess: () => (editId.value = null),
    });
}
const faktorTeks = (r) => [1, 2, 3, 4].filter((i) => r[`f${i}_sat`]).map((i) => `${angka(r[`f${i}_vol`])} ${r[`f${i}_sat`]}`).join(' × ');
const me = usePage().props.auth.user;
</script>

<template>
    <AuthenticatedLayout title="Tahap Pagu">
        <PageHeader eyebrow="Penganggaran" :title="`Tahap Pagu · TA ${ta?.tahun ?? ''}`" subtitle="Kebutuhan menjadi dasar. Indikatif, Anggaran, dan Alokasi hanya menyesuaikan volume dan harga item yang sudah ada.">
            <template v-if="isAdmin" #actions>
                <button v-for="p in pilihanBuat" :key="p.tahap + p.jenis" :class="p.jenis === 'mulai' ? 'btn-primary' : 'btn-secondary'" :disabled="adaTerbuka" :title="adaTerbuka ? 'Tetapkan versi yang terbuka dulu' : ''" @click="bukaBuat(p)">
                    {{ p.jenis === 'mulai' ? `Mulai ${tahapList[p.tahap]}` : `Revisi ${tahapList[p.tahap]}` }}
                </button>
            </template>
        </PageHeader>

        <!-- Stepper tahap dan versi -->
        <div class="mb-5 grid gap-3 md:grid-cols-4">
            <div v-for="(t, idx) in tahapKeys" :key="t" class="card p-4" :class="{ 'ring-2 ring-brand-600': versi?.tahap === t }">
                <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold" :class="versiPerTahap[t].length ? 'bg-brand-900 text-lime-300' : 'bg-slate-100 text-slate-400'">{{ idx + 1 }}</span>
                    <p class="font-bold" :class="versiPerTahap[t].length ? 'text-slate-900' : 'text-slate-400'">{{ tahapList[t] }}</p>
                </div>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <button v-for="v in versiPerTahap[t]" :key="v.id" class="rounded-lg border px-2 py-1 text-xs font-semibold" :class="versi?.id === v.id ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 text-slate-600 hover:border-brand-400'" @click="pilih({ versi: v.id })">
                        {{ v.label }}<span v-if="v.status === 'terbuka'" class="ms-1 text-lime-400">●</span>
                    </button>
                    <span v-if="!versiPerTahap[t].length" class="text-xs text-slate-400">Belum dimulai</span>
                </div>
            </div>
        </div>

        <div v-if="!versi" class="card p-12 text-center">
            <p class="font-semibold text-slate-700">Tahap pagu TA {{ ta?.tahun }} belum dimulai.</p>
            <p class="mt-1 text-sm text-slate-500">Pagu Kebutuhan disusun dari RAB yang sudah diterima Umper.</p>
            <button v-if="isAdmin" class="btn-primary mt-4" @click="bukaBuat({ tahap: 'kebutuhan', jenis: 'mulai' })">Mulai Pagu Kebutuhan</button>
        </div>

        <template v-else>
            <!-- Info versi -->
            <div class="mb-5 grid gap-4 lg:grid-cols-[1fr_auto]">
                <div class="rounded-2xl bg-gradient-to-br from-brand-900 to-brand-700 p-6 text-white shadow-card">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-lg font-extrabold">{{ versi.tahap_label }} · {{ versi.label }}</p>
                        <span class="badge" :class="versi.status === 'terbuka' ? 'bg-lime-300 text-brand-900' : 'bg-white/15 text-white'">{{ versi.status === 'terbuka' ? 'Terbuka, bisa diubah' : 'Ditetapkan ' + tglPendek(versi.ditetapkan_at) }}</span>
                    </div>
                    <p v-if="versi.alasan" class="mt-1 text-sm text-brand-100">Alasan: {{ versi.alasan }}</p>
                    <p class="mt-1 text-xs text-brand-200">Dibuat {{ versi.pembuat?.name }} · {{ tglPendek(versi.created_at) }}<template v-if="pembanding"> · dibandingkan dengan {{ pembanding.tahap_label }} {{ pembanding.label }}</template></p>
                    <div class="mt-4 flex flex-wrap gap-8">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-brand-200">Total</p>
                            <p class="text-2xl font-extrabold tabular-nums">{{ rupiah(total) }}</p>
                        </div>
                        <div v-if="totalLama !== null">
                            <p class="text-[11px] uppercase tracking-wider text-brand-200">Selisih dari {{ pembanding.label }}</p>
                            <p class="text-2xl font-extrabold tabular-nums">{{ tandaSelisih(total - totalLama) || '0' }}</p>
                        </div>
                        <div v-if="versi.pagu_batas">
                            <p class="text-[11px] uppercase tracking-wider text-brand-200">Pagu batas</p>
                            <p class="text-2xl font-extrabold tabular-nums">{{ rupiah(versi.pagu_batas) }}</p>
                            <p class="text-xs font-semibold" :class="total > versi.pagu_batas ? 'text-red-300' : 'text-lime-300'">
                                {{ total > versi.pagu_batas ? 'Lebih ' + rupiah(total - versi.pagu_batas) : 'Sisa ' + rupiah(versi.pagu_batas - total) }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="card flex flex-col gap-2 p-5">
                    <a :href="route('unduh.pagu.excel', versi.id)" class="btn-secondary">Unduh Excel</a>
                    <template v-if="isAdmin">
                    <button class="btn-secondary" @click="bukaInfo">Ubah label / pagu batas</button>
                    <button v-if="versi.status === 'terbuka'" class="btn-primary" @click="tetapkan">Tetapkan versi ini</button>
                    <button v-if="versi.status === 'terbuka'" class="text-xs font-semibold text-red-600 hover:underline" @click="hapusVersi">Hapus versi terbuka</button>
                    </template>
                </div>
            </div>

            <!-- Ringkas per unit -->
            <div class="card mb-5 overflow-hidden">
                <table class="tbl">
                    <thead><tr><th class="w-28">Unit</th><th class="w-20 !text-right">Item</th><th class="!text-right">{{ pembanding ? pembanding.label + ' (' + pembanding.tahap_label + ')' : '' }}</th><th class="!text-right">{{ versi.label }}</th><th class="w-40 !text-right">Selisih</th><th class="w-20"></th></tr></thead>
                    <tbody>
                        <tr v-for="u in ringkas" :key="u.id" class="cursor-pointer hover:bg-brand-50/40" :class="{ 'bg-brand-50': unitDipilih === u.id }" @click="pilih({ unit: u.id })">
                            <td class="font-bold text-brand-700">{{ u.kode }}</td>
                            <td class="text-right tabular-nums">{{ u.n }}</td>
                            <td class="text-right tabular-nums text-slate-500">{{ u.lama !== null ? angka(u.lama) : '' }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ angka(u.total) }}</td>
                            <td class="text-right font-semibold tabular-nums" :class="kelasSelisih(selisih(u.total, u.lama))">{{ tandaSelisih(selisih(u.total, u.lama)) }}</td>
                            <td class="text-right"><span class="link-action">Rincian</span></td>
                        </tr>
                        <tr v-if="!ringkas.length"><td colspan="6" class="py-8 text-center text-slate-400">Tidak ada item untuk unit Anda di versi ini.</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Rincian unit -->
            <div v-if="unitDipilih" class="card overflow-hidden">
                <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                    <p class="font-bold text-slate-800">Rincian {{ units.find((u) => u.id === unitDipilih)?.kode }}</p>
                    <span v-if="bisaUbah" class="text-xs text-slate-400">Klik Ubah untuk menyesuaikan volume atau harga. Item, akun, dan sub komponen baru tidak bisa ditambahkan di tahap pagu.</span>
                    <span v-else class="text-xs text-slate-400">Hanya lihat{{ versi.status === 'final' ? ': versi sudah ditetapkan' : versi.tahap === 'kebutuhan' && me.role === 'pic' ? ': Pagu Kebutuhan diubah lewat RAB' : '' }}.</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl text-[13px]">
                        <thead>
                            <tr><th>Uraian</th><th class="w-52">Rincian volume</th><th class="w-32 !text-right">Harga satuan</th><th class="w-32 !text-right">{{ pembanding?.label ?? '' }}</th><th class="w-32 !text-right">Jumlah</th><th class="w-28 !text-right">Selisih</th><th v-if="bisaUbah" class="w-16"></th></tr>
                        </thead>
                        <tbody v-for="g in grup" :key="g.sub">
                            <tr class="bg-slate-100/80">
                                <td :colspan="bisaUbah ? 7 : 6" class="!py-2 text-xs font-bold text-brand-900">Komp {{ g.komp }} · <span class="font-mono">{{ g.kode }}</span> {{ g.uraian }}</td>
                            </tr>
                            <template v-for="a in g.akun" :key="a.id">
                                <tr class="bg-brand-50/60">
                                    <td colspan="4" class="!py-2 ps-6"><span class="font-mono font-bold text-brand-700">{{ a.kode }}</span> <span class="font-semibold">{{ a.uraian }}</span></td>
                                    <td class="!py-2 text-right font-bold tabular-nums">{{ angka(a.total) }}</td>
                                    <td :colspan="bisaUbah ? 2 : 1"></td>
                                </tr>
                                <template v-for="i in a.items" :key="i.id">
                                    <tr v-if="editId !== i.id">
                                        <td class="ps-10">
                                            <span v-if="i.kelompok" class="block text-[11px] text-slate-400">{{ i.kelompok }}</span>
                                            {{ i.uraian }}
                                            <span v-if="i.catatan" class="block text-[11px] text-amber-600">{{ i.catatan }}</span>
                                        </td>
                                        <td class="text-xs text-slate-500">{{ faktorTeks(i) }}</td>
                                        <td class="text-right tabular-nums">{{ angka(i.harga_satuan) }}</td>
                                        <td class="text-right tabular-nums text-slate-400">{{ i.lama ? angka(i.lama.jumlah) : '' }}</td>
                                        <td class="text-right font-semibold tabular-nums">{{ angka(i.jumlah) }}</td>
                                        <td class="text-right text-xs font-semibold tabular-nums" :class="kelasSelisih(selisih(i.jumlah, i.lama?.jumlah))">{{ i.lama ? tandaSelisih(i.jumlah - i.lama.jumlah) : '' }}</td>
                                        <td v-if="bisaUbah" class="text-right"><button class="link-action text-xs" @click="mulaiEdit(i)">Ubah</button></td>
                                    </tr>
                                    <tr v-else class="bg-lime-50/60">
                                        <td colspan="7" class="!p-0">
                                            <form class="flex flex-wrap items-end gap-3 border-y-2 border-lime-300 p-4 ps-10" @submit.prevent="simpanItem" @keydown.esc="editId = null">
                                                <div class="min-w-48 flex-1">
                                                    <p class="text-sm font-semibold text-slate-800">{{ i.uraian }}</p>
                                                    <TextInput v-model="itemForm.catatan" placeholder="Catatan perubahan, mis. diblokir / tbbtb" class="mt-1 text-xs" />
                                                </div>
                                                <template v-for="n in [1, 2, 3, 4]" :key="n">
                                                    <div v-if="i[`f${n}_sat`]" class="w-28">
                                                        <InputLabel :value="i[`f${n}_sat`]" />
                                                        <input v-model="itemForm[`f${n}_vol`]" type="number" step="any" min="0" class="input text-right" />
                                                    </div>
                                                </template>
                                                <div class="w-36">
                                                    <InputLabel value="Harga satuan" />
                                                    <InputRupiah v-model="itemForm.harga_satuan" />
                                                </div>
                                                <div class="text-right">
                                                    <p class="text-[11px] font-semibold uppercase text-slate-400">Jumlah</p>
                                                    <p class="text-lg font-extrabold tabular-nums text-brand-800">{{ rupiah(pratinjau.j) }}</p>
                                                </div>
                                                <SecondaryButton @click="editId = null">Batal</SecondaryButton>
                                                <button class="btn-primary" :disabled="itemForm.processing">Simpan</button>
                                                <InputError class="w-full" :message="Object.values(itemForm.errors)[0]" />
                                            </form>
                                        </td>
                                    </tr>
                                </template>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            <p v-else class="text-center text-sm text-slate-400">Pilih unit di tabel atas untuk melihat rinciannya.</p>
        </template>

        <!-- Modal buat versi -->
        <Modal :show="showBuat" max-width="md" @close="showBuat = false">
            <form class="space-y-4 p-7" @submit.prevent="simpanBuat">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">{{ buatJenis === 'revisi' ? 'Revisi' : 'Mulai' }} {{ tahapList[buatForm.tahap] }}</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        <template v-if="buatForm.tahap === 'kebutuhan' && buatJenis === 'mulai'">Semua item dari RAB berstatus Diterima disalin sebagai dasar pagu.</template>
                        <template v-else-if="buatJenis === 'revisi'">Versi baru disalin dari versi terakhir tahap ini. Versi lama tetap tersimpan untuk perbandingan.</template>
                        <template v-else>Item disalin dari versi terakhir tahap sebelumnya. Nilainya bisa disesuaikan setelah dibuat.</template>
                    </p>
                </div>
                <div v-if="buatForm.tahap === 'kebutuhan' && buatJenis === 'revisi' && rabBelumMasuk" class="rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                    <template v-if="rabBelumMasuk.baru || rabBelumMasuk.diperbarui || rabBelumMasuk.dilepas">
                        Revisi ini juga mengambil perubahan RAB:
                        <b>{{ rabBelumMasuk.baru }}</b> RAB baru diterima ikut masuk,
                        <b>{{ rabBelumMasuk.diperbarui }}</b> RAB yang diterima ulang disalin ulang,
                        <b>{{ rabBelumMasuk.dilepas }}</b> RAB yang dibuka kembali dikeluarkan.
                    </template>
                    <template v-else>Tidak ada RAB baru sejak versi terakhir. Isi revisi sama dengan versi terakhir.</template>
                </div>
                <div v-if="buatForm.tahap === 'kebutuhan' && jumlahProses" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <b>Perhatian:</b> masih ada {{ jumlahProses }} RAB yang belum diterima Umper
                    ({{ Object.entries(rabProses).map(([k, n]) => `${n} ${k}`).join(', ') }}). RAB itu tidak ikut masuk versi ini.
                    Setelah diterima, buat revisi Pagu Kebutuhan agar ikut masuk.
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Label versi" />
                        <TextInput v-model="buatForm.label" :placeholder="buatJenis === 'revisi' ? 'mis. Rev 2, Simulasi' : 'Awal'" />
                    </div>
                    <div>
                        <InputLabel value="Pagu batas (opsional)" />
                        <TextInput v-model="buatForm.pagu_batas" type="number" min="0" placeholder="Rp" />
                    </div>
                </div>
                <div>
                    <InputLabel :value="buatJenis === 'revisi' ? 'Alasan revisi (wajib)' : 'Catatan (opsional)'" />
                    <textarea v-model="buatForm.alasan" rows="3" class="input" :required="buatJenis === 'revisi'"></textarea>
                    <InputError :message="buatForm.errors.alasan || buatForm.errors.versi" class="mt-1" />
                </div>
                <div class="flex justify-end gap-3">
                    <SecondaryButton @click="showBuat = false">Batal</SecondaryButton>
                    <button class="btn-primary" :disabled="buatForm.processing">{{ buatForm.processing ? 'Menyalin…' : 'Buat versi' }}</button>
                </div>
            </form>
        </Modal>

        <!-- Modal info versi -->
        <Modal :show="showInfo" max-width="md" @close="showInfo = false">
            <form class="space-y-4 p-7" @submit.prevent="simpanInfo">
                <h3 class="text-lg font-bold text-slate-900">Ubah info versi</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Label" />
                        <TextInput v-model="infoForm.label" required />
                    </div>
                    <div>
                        <InputLabel value="Pagu batas" />
                        <TextInput v-model="infoForm.pagu_batas" type="number" min="0" />
                    </div>
                </div>
                <div>
                    <InputLabel value="Alasan / catatan" />
                    <textarea v-model="infoForm.alasan" rows="3" class="input"></textarea>
                </div>
                <div class="flex justify-end gap-3">
                    <SecondaryButton @click="showInfo = false">Batal</SecondaryButton>
                    <button class="btn-primary" :disabled="infoForm.processing">Simpan</button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
