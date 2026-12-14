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

const props = defineProps({ akuns: Array, jenisBelanja: Array });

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
    <Head title="Referensi Akun BAS" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Referensi</h2>
                <ReferensiTabs />
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TextInput v-model="cari" placeholder="Cari kode atau uraian" class="w-72" />
                    <div class="flex items-center gap-4">
                        <p class="text-sm text-gray-500">{{ tampil.length }} dari {{ akuns.length }} akun</p>
                        <PrimaryButton @click="open()">+ Tambah Akun</PrimaryButton>
                    </div>
                </div>

                <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-teal-600 text-left text-white">
                            <tr>
                                <th class="w-28 px-4 py-3 font-semibold">Kode</th>
                                <th class="px-4 py-3 font-semibold">Uraian</th>
                                <th class="w-36 px-4 py-3 font-semibold">Jenis Belanja</th>
                                <th class="w-44 px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="a in tampil" :key="a.id" :class="{ 'opacity-50': !a.is_active }">
                                <td class="px-4 py-2 font-mono font-semibold text-teal-700">{{ a.kode }}</td>
                                <td class="px-4 py-2 text-gray-800">{{ a.uraian }}</td>
                                <td class="px-4 py-2 text-gray-600">{{ a.jenis_belanja?.nama ?? '-' }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right">
                                    <button class="text-teal-700 hover:underline" @click="open(a)">Ubah</button>
                                    <StatusToggle :active="a.is_active" :href="route('admin.ref.akuns.toggle', a.id)" :name="`akun ${a.kode}`" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <Modal :show="show" @close="show = false">
            <form class="space-y-4 p-6" @submit.prevent="submit">
                <h3 class="text-lg font-semibold text-gray-800">{{ editing ? 'Ubah' : 'Tambah' }} Akun BAS</h3>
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
                    <select v-model="form.jenis_belanja_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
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
