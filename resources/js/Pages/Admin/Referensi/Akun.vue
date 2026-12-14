<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import ReferensiTabs from '@/Components/ReferensiTabs.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusToggle from '@/Components/StatusToggle.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({ akuns: Array, jenisBelanja: Array });
const warna = { Pegawai: 'bg-amber-50 text-amber-700', Barang: 'bg-brand-50 text-brand-700', Modal: 'bg-lime-100 text-lime-800' };

const cari = ref('');
const tampil = computed(() => {
    const t = cari.value.toLowerCase();
    return t ? props.akuns.filter((a) => a.kode.includes(t) || a.uraian.toLowerCase().includes(t)) : props.akuns;
});

const show = ref(false);
const editing = ref(null);
const form = useForm({ kode: '', uraian: '', jenis_belanja_id: '' });

function open(a = null) {
    editing.value = a;
    form.clearErrors();
    form.kode = a?.kode ?? '';
    form.uraian = a?.uraian ?? '';
    form.jenis_belanja_id = a?.jenis_belanja_id ?? '';
    show.value = true;
}

function submit() {
    form.transform((d) => ({ ...d, jenis_belanja_id: d.jenis_belanja_id || null }));
    const opts = { preserveScroll: true, onSuccess: () => (show.value = false) };
    editing.value ? form.put(route('admin.ref.akuns.update', editing.value.id), opts) : form.post(route('admin.ref.akuns.store'), opts);
}
</script>

<template>
    <AuthenticatedLayout title="Referensi">
        <PageHeader eyebrow="Master data" title="Referensi" subtitle="Kelola unit, kode anggaran, akun BAS, jenis belanja, satuan, sumber dana, dan KPPN.">
            <template #actions>
                <button class="btn-primary" @click="open()">+ Akun</button>
            </template>
        </PageHeader>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
                <ReferensiTabs />
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-400">{{ tampil.length }} dari {{ akuns.length }} akun</span>
                    <TextInput v-model="cari" placeholder="Cari kode atau uraian" class="w-64" />
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr><th class="w-28">Kode</th><th>Uraian</th><th class="w-40">Jenis Belanja</th><th class="w-24">Status</th><th class="w-44"></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="a in tampil" :key="a.id" :class="{ 'opacity-50': !a.is_active }">
                            <td class="font-mono font-bold text-brand-700">{{ a.kode }}</td>
                            <td class="text-slate-800">{{ a.uraian }}</td>
                            <td><span class="badge" :class="warna[a.jenis_belanja?.nama] ?? 'bg-slate-100 text-slate-600'">{{ a.jenis_belanja?.nama ?? '-' }}</span></td>
                            <td><span class="badge" :class="a.is_active ? 'bg-brand-50 text-brand-700' : 'bg-red-50 text-red-600'">{{ a.is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="whitespace-nowrap text-right">
                                <button class="link-action" @click="open(a)">Ubah</button>
                                <StatusToggle :active="a.is_active" :href="route('admin.ref.akuns.toggle', a.id)" :name="`akun ${a.kode}`" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal :show="show" @close="show = false">
            <form class="space-y-4 p-7" @submit.prevent="submit">
                <h3 class="text-lg font-bold text-slate-900">{{ editing ? 'Ubah' : 'Tambah' }} Akun BAS</h3>
                <div>
                    <InputLabel value="Kode akun (6 digit)" />
                    <TextInput v-model="form.kode" class="mt-1 block w-40" maxlength="6" required />
                    <InputError :message="form.errors.kode" class="mt-1" />
                </div>
                <div>
                    <InputLabel value="Uraian" />
                    <TextInput v-model="form.uraian" class="mt-1 block w-full" required />
                    <InputError :message="form.errors.uraian" class="mt-1" />
                </div>
                <div>
                    <InputLabel value="Jenis belanja" />
                    <select v-model="form.jenis_belanja_id" class="input">
                        <option value="">Otomatis dari awalan kode</option>
                        <option v-for="j in jenisBelanja" :key="j.id" :value="j.id">{{ j.nama }} (awalan {{ j.awalan }})</option>
                    </select>
                    <InputError :message="form.errors.jenis_belanja_id" class="mt-1" />
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton type="button" @click="show = false">Batal</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">Simpan</PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
