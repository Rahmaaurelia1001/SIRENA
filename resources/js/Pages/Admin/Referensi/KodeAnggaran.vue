<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ReferensiTabs from '@/Components/ReferensiTabs.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusToggle from '@/Components/StatusToggle.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({ ta: Object, items: Array, levels: Object, units: Array, satuans: Array, impor: Object });

const levelKeys = Object.keys(props.levels);
const indent = (level) => levelKeys.indexOf(level);
const levelWarna = {
    program: 'bg-brand-900 text-white',
    kegiatan: 'bg-brand-800 text-white',
    kro: 'bg-brand-700 text-white',
    ro: 'bg-brand-600 text-white',
    komponen: 'bg-lime-100 text-lime-800',
    sub_komponen: 'bg-brand-50 text-brand-700',
};

const q = ref('');
const unitFilter = ref('');
const tutup = ref(new Set());

const byParent = computed(() => {
    const m = {};
    props.items.forEach((i) => (m[i.parent_id ?? 0] ??= []).push(i));
    return m;
});

// Baris yang tampil: pohon dalam urutan, disaring pencarian/unit (induk tetap tampil).
const rows = computed(() => {
    const kata = q.value.trim().toLowerCase();
    const cocok = (i) =>
        (!kata || i.kode.toLowerCase().includes(kata) || i.uraian.toLowerCase().includes(kata)) &&
        (!unitFilter.value || (i.level === 'sub_komponen' && i.unit_id == unitFilter.value));
    const filtering = kata || unitFilter.value;
    const out = [];
    const walk = (parentId) => {
        let ada = false;
        for (const i of byParent.value[parentId] ?? []) {
            const mulai = out.length;
            out.push(i);
            const anakAda = tutup.value.has(i.id) && !filtering ? false : walk(i.id);
            if (filtering && !anakAda && !cocok(i)) {
                out.length = mulai;
            } else {
                ada = true;
            }
        }
        return ada;
    };
    walk(0);
    return out;
});

function lipat(i) {
    const s = new Set(tutup.value);
    s.has(i.id) ? s.delete(i.id) : s.add(i.id);
    tutup.value = s;
}
const punyaAnak = (i) => !!byParent.value[i.id]?.length;
const jumlahSub = computed(() => props.items.filter((i) => i.level === 'sub_komponen').length);

// Tambah / ubah
const show = ref(false);
const editing = ref(null);
const induk = ref(null);
const form = useForm({ parent_id: null, kode: '', uraian: '', satuan: '', unit_id: '', sifat: '' });
const levelForm = computed(() => editing.value?.level ?? levelKeys[induk.value ? indent(induk.value.level) + 1 : 0]);

function open(item = null, parent = null) {
    editing.value = item;
    induk.value = parent;
    form.clearErrors();
    form.parent_id = parent?.id ?? null;
    form.kode = item?.kode ?? '';
    form.uraian = item?.uraian ?? '';
    form.satuan = item?.satuan ?? '';
    form.unit_id = item?.unit_id ?? '';
    form.sifat = item?.sifat ?? '';
    show.value = true;
}

function submit() {
    form.transform((d) => ({ ...d, unit_id: d.unit_id || null, sifat: d.sifat || null, satuan: d.satuan || null }));
    const opts = { preserveScroll: true, onSuccess: () => (show.value = false) };
    editing.value ? form.put(route('admin.ref.kode.update', editing.value.id), opts) : form.post(route('admin.ref.kode.store'), opts);
}

// Impor dua langkah
const showImpor = ref(false);
const fileForm = useForm({ file: null });
const imporForm = useForm({ path: '', sheet: '', nama: '' });
watch(
    () => props.impor,
    (v) => {
        if (v) {
            imporForm.path = v.path;
            imporForm.nama = v.nama;
            imporForm.sheet = v.sheets.find((s) => /pagu|longlist/i.test(s)) ?? v.sheets[0];
            showImpor.value = true;
        }
    },
    { immediate: true },
);
function unggah() {
    fileForm.post(route('admin.ref.kode.impor.cek'), { preserveScroll: true, forceFormData: true });
}
function jalankanImpor() {
    imporForm.post(route('admin.ref.kode.impor'), { preserveScroll: true, onSuccess: () => (showImpor.value = false) });
}
function bukaImpor() {
    fileForm.reset();
    fileForm.clearErrors();
    imporForm.path = '';
    showImpor.value = true;
}
</script>

<template>
    <AuthenticatedLayout title="Referensi">
        <PageHeader eyebrow="Master data" title="Referensi" subtitle="Kelola unit, kode anggaran, akun BAS, jenis belanja, satuan, sumber dana, dan KPPN.">
            <template #actions>
                <button class="btn-secondary" @click="bukaImpor">Impor dari Excel</button>
                <button class="btn-primary" @click="open()">+ Program</button>
            </template>
        </PageHeader>

        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 p-4"><ReferensiTabs /></div>
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <div class="relative">
                    <Icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput v-model="q" placeholder="Cari kode atau uraian" class="w-72 pl-9" />
                </div>
                <select v-model="unitFilter" class="input w-56">
                    <option value="">Semua unit pemilik</option>
                    <option v-for="u in units" :key="u.id" :value="u.id">{{ u.kode }} - {{ u.nama }}</option>
                </select>
                <span class="ms-auto text-xs text-slate-400">TA {{ ta?.tahun }} · {{ items.length }} kode · {{ jumlahSub }} sub komponen</span>
            </div>

            <div v-if="!items.length" class="p-12 text-center">
                <p class="font-semibold text-slate-700">Belum ada kode anggaran untuk TA {{ ta?.tahun }}.</p>
                <p class="mt-1 text-sm text-slate-500">Impor dari file longlist Excel, atau tambah Program secara manual.</p>
                <button class="btn-primary mt-4" @click="bukaImpor">Impor dari Excel</button>
            </div>

            <div v-else class="max-h-[70vh] overflow-auto">
                <table class="tbl">
                    <thead class="sticky top-0 z-10">
                        <tr><th>Kode dan uraian</th><th class="w-28">Satuan</th><th class="w-32">Unit pemilik</th><th class="w-24">Status</th><th class="w-60"></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="i in rows" :key="i.id" :class="{ 'opacity-50': !i.is_active, 'bg-slate-50/70': i.level !== 'sub_komponen' }">
                            <td>
                                <div class="flex items-start gap-2" :style="{ paddingLeft: indent(i.level) * 18 + 'px' }">
                                    <button v-if="punyaAnak(i)" type="button" class="mt-0.5 text-slate-400 hover:text-brand-700" @click="lipat(i)">
                                        <Icon :name="tutup.has(i.id) ? 'chevronRight' : 'chevronDown'" class="h-4 w-4" />
                                    </button>
                                    <span v-else class="w-4"></span>
                                    <span class="badge shrink-0 !px-1.5 text-[10px]" :class="levelWarna[i.level]">{{ levels[i.level] }}</span>
                                    <span class="font-mono font-bold text-brand-700">{{ i.kode }}</span>
                                    <span :class="i.level === 'sub_komponen' ? 'text-slate-700' : 'font-semibold text-slate-900'">{{ i.uraian }}</span>
                                    <span v-if="i.sifat" class="badge shrink-0 bg-amber-50 text-[10px] text-amber-700">{{ i.sifat === 'operasional' ? 'Operasional' : 'Non operasional' }}</span>
                                </div>
                            </td>
                            <td class="text-xs">{{ i.satuan || '-' }}</td>
                            <td><span v-if="i.unit" class="badge bg-brand-50 text-brand-700">{{ i.unit.kode }}</span></td>
                            <td><span class="badge" :class="i.is_active ? 'bg-brand-50 text-brand-700' : 'bg-red-50 text-red-600'">{{ i.is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="whitespace-nowrap text-right">
                                <button v-if="i.level !== 'sub_komponen'" class="link-action" @click="open(null, i)">+ {{ levels[levelKeys[indent(i.level) + 1]] }}</button>
                                <button class="link-action ms-3" @click="open(i)">Ubah</button>
                                <StatusToggle :active="i.is_active" :href="route('admin.ref.kode.toggle', i.id)" :name="`${levels[i.level]} ${i.kode}`" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal :show="show" max-width="lg" @close="show = false">
            <form class="space-y-4 p-7" @submit.prevent="submit">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">{{ editing ? 'Ubah' : 'Tambah' }} {{ levels[levelForm] }}</h3>
                    <p v-if="induk" class="mt-1 text-sm text-slate-500">Di bawah {{ levels[induk.level] }} {{ induk.kode }} {{ induk.uraian }}</p>
                </div>
                <div class="grid grid-cols-4 gap-4">
                    <div>
                        <InputLabel value="Kode" />
                        <TextInput v-model="form.kode" required />
                        <InputError :message="form.errors.kode" class="mt-1" />
                    </div>
                    <div class="col-span-3">
                        <InputLabel value="Uraian" />
                        <TextInput v-model="form.uraian" required />
                        <InputError :message="form.errors.uraian" class="mt-1" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Satuan volume" />
                        <select v-model="form.satuan" class="input">
                            <option value="">-</option>
                            <option v-for="s in satuans" :key="s" :value="s">{{ s }}</option>
                        </select>
                    </div>
                    <div v-if="levelForm === 'komponen'">
                        <InputLabel value="Sifat komponen" />
                        <select v-model="form.sifat" class="input">
                            <option value="">-</option>
                            <option value="operasional">Operasional</option>
                            <option value="non_operasional">Non operasional</option>
                        </select>
                    </div>
                    <div v-if="levelForm === 'sub_komponen'">
                        <InputLabel value="Unit pemilik (PIC pengisi RAB)" />
                        <select v-model="form.unit_id" class="input">
                            <option value="">-</option>
                            <option v-for="u in units" :key="u.id" :value="u.id">{{ u.kode }} - {{ u.nama }}</option>
                        </select>
                        <InputError :message="form.errors.unit_id" class="mt-1" />
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton @click="show = false">Batal</SecondaryButton>
                    <button class="btn-primary" :disabled="form.processing">Simpan</button>
                </div>
            </form>
        </Modal>

        <Modal :show="showImpor" max-width="lg" @close="showImpor = false">
            <div class="space-y-4 p-7">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Impor kode anggaran dari Excel</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Pakai file longlist RKA-K/L (kolom A kode, D uraian, R penanda Prog/KEG/KRO/RO/Komp/sKmp/kode unit). Hasilnya masuk ke TA {{ ta?.tahun }}.
                        Kode yang sudah ada diperbarui, tidak diduplikasi.
                    </p>
                </div>

                <form v-if="!imporForm.path" class="space-y-4" @submit.prevent="unggah">
                    <input type="file" accept=".xlsx,.xls" class="block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-semibold file:text-brand-700" @input="fileForm.file = $event.target.files[0]" />
                    <InputError :message="fileForm.errors.file" />
                    <div class="flex justify-end gap-3">
                        <SecondaryButton @click="showImpor = false">Batal</SecondaryButton>
                        <button class="btn-primary" :disabled="!fileForm.file || fileForm.processing">{{ fileForm.processing ? 'Mengunggah…' : 'Lanjut' }}</button>
                    </div>
                </form>

                <form v-else class="space-y-4" @submit.prevent="jalankanImpor">
                    <p class="rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-800">File: <b>{{ impor?.nama }}</b></p>
                    <div>
                        <InputLabel value="Sheet yang diimpor" />
                        <select v-model="imporForm.sheet" class="input">
                            <option v-for="s in impor?.sheets" :key="s" :value="s">{{ s }}</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-3">
                        <SecondaryButton @click="showImpor = false">Batal</SecondaryButton>
                        <button class="btn-primary" :disabled="imporForm.processing">{{ imporForm.processing ? 'Mengimpor…' : 'Impor sekarang' }}</button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
