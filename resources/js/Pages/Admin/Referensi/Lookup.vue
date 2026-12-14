<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ReferensiTabs from '@/Components/ReferensiTabs.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusToggle from '@/Components/StatusToggle.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ jenis: String, judul: String, contoh: String, punyaDefault: Boolean, items: Array });

const show = ref(false);
const editing = ref(null);
const form = useForm({ kode: '', nama: '', is_default: false });

function open(i = null) {
    editing.value = i;
    form.clearErrors();
    form.kode = i?.kode ?? '';
    form.nama = i?.nama ?? '';
    form.is_default = i?.is_default ?? false;
    show.value = true;
}

function submit() {
    const opts = { preserveScroll: true, onSuccess: () => (show.value = false) };
    editing.value
        ? form.put(route('admin.ref.lookup.update', [props.jenis, editing.value.id]), opts)
        : form.post(route('admin.ref.lookup.store', props.jenis), opts);
}
</script>

<template>
    <AuthenticatedLayout title="Referensi">
        <PageHeader eyebrow="Master data" title="Referensi" subtitle="Kelola unit, kode anggaran, akun BAS, jenis belanja, satuan, sumber dana, dan KPPN.">
            <template #actions>
                <button class="btn-primary" @click="open()">+ {{ judul }}</button>
            </template>
        </PageHeader>

        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 p-4"><ReferensiTabs /></div>
            <table class="tbl">
                <thead>
                    <tr><th class="w-32">Kode</th><th>Nama</th><th v-if="punyaDefault" class="w-32">Bawaan</th><th class="w-24">Status</th><th class="w-44"></th></tr>
                </thead>
                <tbody>
                    <tr v-for="i in items" :key="i.id" :class="{ 'opacity-50': !i.is_active }">
                        <td class="font-mono font-bold text-brand-700">{{ i.kode }}</td>
                        <td class="text-slate-800">{{ i.nama }}</td>
                        <td v-if="punyaDefault"><span v-if="i.is_default" class="badge bg-brand-900 text-lime-300">Bawaan</span></td>
                        <td><span class="badge" :class="i.is_active ? 'bg-brand-50 text-brand-700' : 'bg-red-50 text-red-600'">{{ i.is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="whitespace-nowrap text-right">
                            <button class="link-action" @click="open(i)">Ubah</button>
                            <StatusToggle :active="i.is_active" :href="route('admin.ref.lookup.toggle', [jenis, i.id])" :name="`${judul} ${i.kode}`" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Modal :show="show" max-width="md" @close="show = false">
            <form class="space-y-4 p-7" @submit.prevent="submit">
                <h3 class="text-lg font-bold text-slate-900">{{ editing ? 'Ubah' : 'Tambah' }} {{ judul }}</h3>
                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <InputLabel value="Kode" />
                        <TextInput v-model="form.kode" :placeholder="contoh" required />
                        <InputError :message="form.errors.kode" class="mt-1" />
                    </div>
                    <div class="col-span-2">
                        <InputLabel value="Nama" />
                        <TextInput v-model="form.nama" required />
                        <InputError :message="form.errors.nama" class="mt-1" />
                    </div>
                </div>
                <label v-if="punyaDefault" class="flex items-center gap-2">
                    <Checkbox v-model:checked="form.is_default" />
                    <span class="text-sm text-slate-600">Jadikan pilihan bawaan di form RAB</span>
                </label>
                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton @click="show = false">Batal</SecondaryButton>
                    <button class="btn-primary" :disabled="form.processing">Simpan</button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
