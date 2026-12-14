<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import ReferensiTabs from '@/Components/ReferensiTabs.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps({ items: Array });
const errors = computed(() => usePage().props.errors);

const show = ref(false);
const editing = ref(null);
const form = useForm({ nama: '', awalan: '', urutan: 0 });

function open(j = null) {
    editing.value = j;
    form.clearErrors();
    form.nama = j?.nama ?? '';
    form.awalan = j?.awalan ?? '';
    form.urutan = j?.urutan ?? 0;
    show.value = true;
}

function submit() {
    const opts = { preserveScroll: true, onSuccess: () => (show.value = false) };
    editing.value ? form.put(route('admin.ref.jenis.update', editing.value.id), opts) : form.post(route('admin.ref.jenis.store'), opts);
}

function hapus(j) {
    if (confirm(`Hapus jenis belanja ${j.nama}?`)) router.delete(route('admin.ref.jenis.destroy', j.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Referensi Jenis Belanja" />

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
                    <p class="text-sm text-gray-600">Akun baru otomatis masuk jenis belanja yang awalannya cocok dengan kode akun.</p>
                    <PrimaryButton @click="open()">+ Tambah</PrimaryButton>
                </div>
                <div v-if="errors.hapus" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ errors.hapus }}</div>

                <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-teal-600 text-left text-white">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Jenis belanja</th>
                                <th class="px-4 py-3 font-semibold">Awalan kode akun</th>
                                <th class="px-4 py-3 font-semibold">Jumlah akun</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="j in items" :key="j.id">
                                <td class="px-4 py-2 font-medium text-gray-800">{{ j.nama }}</td>
                                <td class="px-4 py-2 font-mono text-teal-700">{{ j.awalan }}xxxx</td>
                                <td class="px-4 py-2 text-gray-600">{{ j.akuns_count }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right">
                                    <button class="text-teal-700 hover:underline" @click="open(j)">Ubah</button>
                                    <button class="ms-3 text-red-600 hover:underline" @click="hapus(j)">Hapus</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <Modal :show="show" @close="show = false" max-width="md">
            <form class="space-y-4 p-6" @submit.prevent="submit">
                <h3 class="text-lg font-semibold text-gray-800">{{ editing ? 'Ubah' : 'Tambah' }} Jenis Belanja</h3>
                <div>
                    <InputLabel value="Nama" />
                    <TextInput v-model="form.nama" class="mt-1 block w-full" required />
                    <InputError :message="form.errors.nama" class="mt-1" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Awalan kode akun" />
                        <TextInput v-model="form.awalan" class="mt-1 block w-full" placeholder="mis. 52" required />
                        <InputError :message="form.errors.awalan" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="Urutan tampil" />
                        <TextInput v-model="form.urutan" type="number" min="0" class="mt-1 block w-full" />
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
