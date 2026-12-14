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

const props = defineProps({ items: Array });

const cari = ref('');
const tampil = computed(() => {
    const t = cari.value.toLowerCase();
    return t ? props.items.filter((s) => s.kode.toLowerCase().includes(t) || s.nama.toLowerCase().includes(t)) : props.items;
});

const show = ref(false);
const editing = ref(null);
const form = useForm({ kode: '', nama: '' });

function open(s = null) {
    editing.value = s;
    form.clearErrors();
    form.kode = s?.kode ?? '';
    form.nama = s?.nama ?? '';
    show.value = true;
}

function submit() {
    const opts = { preserveScroll: true, onSuccess: () => (show.value = false) };
    editing.value ? form.put(route('admin.ref.satuans.update', editing.value.id), opts) : form.post(route('admin.ref.satuans.store'), opts);
}
</script>

<template>
    <AuthenticatedLayout title="Referensi">
        <PageHeader eyebrow="Master data" title="Referensi" subtitle="Kelola unit, kode anggaran, akun BAS, jenis belanja, satuan, sumber dana, dan KPPN.">
            <template #actions>
                <button class="btn-primary" @click="open()">+ Satuan</button>
            </template>
        </PageHeader>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
                <ReferensiTabs />
                <TextInput v-model="cari" placeholder="Cari satuan" class="w-64" />
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th class="w-32">Kode</th><th>Nama</th><th class="w-24">Status</th><th class="w-44"></th></tr></thead>
                    <tbody>
                        <tr v-for="s in tampil" :key="s.id" :class="{ 'opacity-50': !s.is_active }">
                            <td class="font-mono font-bold text-brand-700">{{ s.kode }}</td>
                            <td class="text-slate-800">{{ s.nama }}</td>
                            <td><span class="badge" :class="s.is_active ? 'bg-brand-50 text-brand-700' : 'bg-red-50 text-red-600'">{{ s.is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="whitespace-nowrap text-right">
                                <button class="link-action" @click="open(s)">Ubah</button>
                                <StatusToggle :active="s.is_active" :href="route('admin.ref.satuans.toggle', s.id)" :name="`satuan ${s.kode}`" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal :show="show" @close="show = false" max-width="md">
            <form class="space-y-4 p-7" @submit.prevent="submit">
                <h3 class="text-lg font-bold text-slate-900">{{ editing ? 'Ubah' : 'Tambah' }} Satuan</h3>
                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <InputLabel value="Kode" />
                        <TextInput v-model="form.kode" class="mt-1 block w-full" placeholder="OH" required />
                        <InputError :message="form.errors.kode" class="mt-1" />
                    </div>
                    <div class="col-span-2">
                        <InputLabel value="Nama" />
                        <TextInput v-model="form.nama" class="mt-1 block w-full" placeholder="Orang Hari" required />
                        <InputError :message="form.errors.nama" class="mt-1" />
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton type="button" @click="show = false">Batal</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">Simpan</PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
