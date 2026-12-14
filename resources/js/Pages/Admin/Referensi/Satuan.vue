<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import ReferensiTabs from '@/Components/ReferensiTabs.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import StatusToggle from '@/Components/StatusToggle.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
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
    <Head title="Referensi Satuan" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Referensi</h2>
                <ReferensiTabs />
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-4xl space-y-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TextInput v-model="cari" placeholder="Cari satuan" class="w-64" />
                    <PrimaryButton @click="open()">+ Tambah Satuan</PrimaryButton>
                </div>

                <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-teal-600 text-left text-white">
                            <tr>
                                <th class="w-32 px-4 py-3 font-semibold">Kode</th>
                                <th class="px-4 py-3 font-semibold">Nama</th>
                                <th class="w-44 px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="s in tampil" :key="s.id" :class="{ 'opacity-50': !s.is_active }">
                                <td class="px-4 py-2 font-mono font-semibold text-teal-700">{{ s.kode }}</td>
                                <td class="px-4 py-2 text-gray-800">{{ s.nama }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right">
                                    <button class="text-teal-700 hover:underline" @click="open(s)">Ubah</button>
                                    <StatusToggle :active="s.is_active" :href="route('admin.ref.satuans.toggle', s.id)" :name="`satuan ${s.kode}`" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <Modal :show="show" @close="show = false" max-width="md">
            <form class="space-y-4 p-6" @submit.prevent="submit">
                <h3 class="text-lg font-semibold text-gray-800">{{ editing ? 'Ubah' : 'Tambah' }} Satuan</h3>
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
