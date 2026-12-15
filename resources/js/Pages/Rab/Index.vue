<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TextInput from '@/Components/TextInput.vue';
import Modal from '@/Components/Modal.vue';
import InputError from '@/Components/InputError.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { rupiah, statusWarna } from '@/rupiah';

const props = defineProps({ ta: Object, items: Array, statuses: Object, komponens: { type: Array, default: () => [] }, satuans: { type: Array, default: () => [] } });

const q = ref('');
const status = ref('');

const filtered = computed(() => {
    const kata = q.value.trim().toLowerCase();
    return props.items.filter(
        (i) =>
            (!kata || `${i.kode} ${i.uraian} ${i.komponen?.uraian}`.toLowerCase().includes(kata)) &&
            (!status.value || (status.value === 'belum' ? !i.rab : i.rab?.status === status.value)),
    );
});

// Kelompokkan per komponen agar mirip urutan di longlist.
const groups = computed(() => {
    const out = [];
    filtered.value.forEach((i) => {
        const key = `${i.ro?.kode}.${i.komponen?.kode}`;
        let g = out.find((x) => x.key === key);
        if (!g) out.push((g = { key, ro: i.ro, komponen: i.komponen, items: [] }));
        g.items.push(i);
    });
    return out;
});

const ringkas = computed(() => ({
    total: props.items.reduce((n, i) => n + (i.rab?.total ?? 0), 0),
    terisi: props.items.filter((i) => i.rab && i.rab.total > 0).length,
    diajukan: props.items.filter((i) => i.rab && i.rab.status !== 'draft' && i.rab.status !== 'dikembalikan').length,
}));

const buka = (i) => (i.rab ? router.get(route('rab.show', i.rab.id)) : router.post(route('rab.buka', i.id)));

// PIC mengelola sub komponen unitnya sendiri.
const bolehKelola = computed(() => props.komponens.length > 0);
const bisaDiubah = (i) => !i.rab || ['draft', 'dikembalikan'].includes(i.rab.status);
const bisaDihapus = (i) => i.buatan_pic && (!i.rab || (bisaDiubah(i) && !i.rab.total));

const roList = computed(() => {
    const out = [];
    props.komponens.forEach((k) => {
        let g = out.find((x) => x.ro === k.ro);
        if (!g) out.push((g = { ro: k.ro, items: [] }));
        g.items.push(k);
    });
    return out;
});

const showSub = ref(false);
const editing = ref(null);
const form = useForm({ komponen_id: '', kode: '', uraian: '', satuan: '' });

const kodeBerikut = (k) => {
    const pakai = new Set((k?.terpakai ?? []).map((x) => String(x).toUpperCase()));
    for (let c = 65; c <= 90; c++) if (!pakai.has(String.fromCharCode(c))) return String.fromCharCode(c);
    return '';
};
watch(
    () => form.komponen_id,
    (id) => {
        if (!editing.value) form.kode = kodeBerikut(props.komponens.find((k) => k.id === Number(id)));
    },
);

const tambahSub = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    showSub.value = true;
};
const ubahSub = (i) => {
    editing.value = i;
    form.clearErrors();
    Object.assign(form, { komponen_id: '', kode: i.kode, uraian: i.uraian, satuan: i.satuan ?? '' });
    showSub.value = true;
};
const simpanSub = () => {
    const opsi = { preserveScroll: true, onSuccess: () => (showSub.value = false) };
    editing.value ? form.put(route('subkomponen.update', editing.value.id), opsi) : form.post(route('subkomponen.store'), opsi);
};
const hapusSub = (i) => {
    if (confirm(`Hapus sub komponen ${i.kode} ${i.uraian}?`)) router.delete(route('subkomponen.destroy', i.id), { preserveScroll: true });
};
const galat = computed(() => usePage().props.errors?.sub);
</script>

<template>
    <AuthenticatedLayout title="RAB Saya">
        <PageHeader eyebrow="Ruang kerja" :title="`RAB Saya · TA ${ta?.tahun ?? ''}`" subtitle="Daftar sub komponen milik unit Anda. Klik salah satu untuk mengisi rincian anggarannya." />

        <div class="mb-5 grid gap-4 sm:grid-cols-3">
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total usulan unit</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ rupiah(ringkas.total) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sub komponen terisi</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ ringkas.terisi }} <span class="text-base font-semibold text-slate-400">/ {{ items.length }}</span></p>
                <div class="mt-3 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-brand-600" :style="{ width: (items.length ? (ringkas.terisi / items.length) * 100 : 0) + '%' }"></div></div>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sudah diajukan</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ ringkas.diajukan }} <span class="text-base font-semibold text-slate-400">/ {{ items.length }}</span></p>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <div class="relative">
                    <Icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput v-model="q" placeholder="Cari sub komponen" class="w-72 pl-9" />
                </div>
                <select v-model="status" class="input w-48">
                    <option value="">Semua status</option>
                    <option value="belum">Belum dibuat</option>
                    <option v-for="(l, k) in statuses" :key="k" :value="k">{{ l }}</option>
                </select>
                <button v-if="bolehKelola" type="button" class="btn-primary ml-auto" @click="tambahSub">+ Sub komponen</button>
            </div>
            <div v-if="galat" class="border-b border-red-100 bg-red-50 px-4 py-2 text-sm text-red-700">{{ galat }}</div>

            <div v-if="!items.length" class="p-12 text-center text-slate-500">
                Belum ada sub komponen untuk unit Anda di TA ini.
                <template v-if="bolehKelola">Klik <b>+ Sub komponen</b> untuk menambahkan.</template>
                <template v-else>Hubungi Admin Umper.</template>
            </div>

            <table v-else class="tbl">
                <thead>
                    <tr><th class="w-20">Kode</th><th>Sub komponen</th><th class="w-28">Satuan</th><th class="w-40">Status</th><th class="w-48 !text-right">Jumlah</th><th class="w-40"></th></tr>
                </thead>
                <tbody v-for="g in groups" :key="g.key">
                    <tr class="bg-slate-50/80">
                        <td colspan="6" class="!py-2 text-xs">
                            <span class="font-semibold text-slate-400">RO {{ g.ro?.kode }}</span>
                            <span class="mx-2 text-slate-300">/</span>
                            <span class="font-bold text-brand-800">Komponen {{ g.komponen?.kode }} {{ g.komponen?.uraian }}</span>
                        </td>
                    </tr>
                    <tr v-for="i in g.items" :key="i.id" class="cursor-pointer hover:bg-brand-50/40" @click="buka(i)">
                        <td class="font-mono font-bold text-brand-700">{{ i.kode }}</td>
                        <td class="font-medium text-slate-800">{{ i.uraian }}</td>
                        <td class="text-xs">{{ i.satuan }}</td>
                        <td>
                            <span v-if="i.rab" class="badge" :class="statusWarna[i.rab.status]">{{ i.rab.status_label }}</span>
                            <span v-else class="badge bg-amber-50 text-amber-700">Belum dibuat</span>
                        </td>
                        <td class="text-right font-semibold tabular-nums text-slate-900">{{ i.rab ? rupiah(i.rab.total) : '-' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <template v-if="bolehKelola">
                                <button v-if="bisaDiubah(i)" type="button" class="mr-3 text-xs font-semibold text-slate-500 hover:text-brand-700" @click.stop="ubahSub(i)">Ubah</button>
                                <button v-if="bisaDihapus(i)" type="button" class="mr-3 text-xs font-semibold text-red-500 hover:text-red-700" @click.stop="hapusSub(i)">Hapus</button>
                            </template>
                            <span class="link-action">{{ i.rab ? 'Buka' : 'Mulai' }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Modal :show="showSub" max-width="lg" @close="showSub = false">
            <form class="space-y-4 p-7" @submit.prevent="simpanSub">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">{{ editing ? 'Ubah sub komponen' : 'Tambah sub komponen' }}</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ editing ? `Komponen ${groups.find((g) => g.items.includes(editing))?.komponen?.kode ?? ''}` : 'Sub komponen baru otomatis menjadi milik unit Anda.' }}
                    </p>
                </div>
                <div v-if="!editing">
                    <label class="label">Komponen</label>
                    <select v-model="form.komponen_id" class="input w-full">
                        <option value="" disabled>Pilih komponen</option>
                        <optgroup v-for="g in roList" :key="g.ro" :label="`RO ${g.ro}`">
                            <option v-for="k in g.items" :key="k.id" :value="k.id">{{ k.kode }} - {{ k.uraian }}</option>
                        </optgroup>
                    </select>
                    <InputError :message="form.errors.komponen_id" class="mt-1" />
                </div>
                <div class="grid grid-cols-4 gap-3">
                    <div>
                        <label class="label">Kode</label>
                        <input v-model="form.kode" class="input w-full uppercase" maxlength="30" placeholder="P" />
                    </div>
                    <div class="col-span-3">
                        <label class="label">Nama sub komponen</label>
                        <input v-model="form.uraian" class="input w-full" maxlength="255" placeholder="mis. Penyusunan Laporan Keuangan" />
                    </div>
                </div>
                <InputError :message="form.errors.kode || form.errors.uraian" />
                <div>
                    <label class="label">Satuan keluaran (opsional)</label>
                    <select v-model="form.satuan" class="input w-full">
                        <option value="">-</option>
                        <option v-for="s in satuans" :key="s.kode" :value="s.kode">{{ s.kode }}{{ s.nama && s.nama !== s.kode ? ` - ${s.nama}` : '' }}</option>
                    </select>
                    <InputError :message="form.errors.satuan" class="mt-1" />
                </div>
                <InputError :message="form.errors.sub" />
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn-secondary" @click="showSub = false">Batal</button>
                    <button type="submit" class="btn-primary" :disabled="form.processing">Simpan</button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
