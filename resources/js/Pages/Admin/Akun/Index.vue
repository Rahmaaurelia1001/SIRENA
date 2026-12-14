<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({ akuns: Array });

const cari = ref('');
const tampil = computed(() => {
    const t = cari.value.toLowerCase();
    return t ? props.akuns.filter((a) => a.kode.includes(t) || a.uraian.toLowerCase().includes(t)) : props.akuns;
});

const form = useForm({ kode: '', uraian: '' });
function simpan() {
    form.post(route('admin.akuns.store'), { preserveScroll: true, onSuccess: () => form.reset() });
}

const warna = { Pegawai: 'bg-amber-100 text-amber-800', Barang: 'bg-teal-100 text-teal-800', Modal: 'bg-lime-100 text-lime-800' };
</script>

<template>
    <Head title="Akun BAS" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Referensi Akun BAS</h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
                <form class="flex flex-wrap items-start gap-3 rounded-lg bg-white p-4 shadow-sm" @submit.prevent="simpan">
                    <div>
                        <TextInput v-model="form.kode" placeholder="Kode (6 digit)" class="w-40" maxlength="6" />
                        <InputError :message="form.errors.kode" class="mt-1" />
                    </div>
                    <div class="flex-1">
                        <TextInput v-model="form.uraian" placeholder="Uraian akun" class="w-full" />
                        <InputError :message="form.errors.uraian" class="mt-1" />
                    </div>
                    <PrimaryButton :disabled="form.processing">+ Tambah Akun</PrimaryButton>
                </form>

                <div class="flex items-center justify-between">
                    <TextInput v-model="cari" placeholder="Cari kode atau uraian" class="w-72" />
                    <p class="text-sm text-gray-500">{{ tampil.length }} dari {{ akuns.length }} akun</p>
                </div>

                <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-teal-600 text-left text-white">
                            <tr>
                                <th class="w-28 px-4 py-3 font-semibold">Kode</th>
                                <th class="px-4 py-3 font-semibold">Uraian</th>
                                <th class="w-36 px-4 py-3 font-semibold">Jenis Belanja</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="a in tampil" :key="a.id">
                                <td class="px-4 py-2 font-mono font-semibold text-teal-700">{{ a.kode }}</td>
                                <td class="px-4 py-2 text-gray-800">{{ a.uraian }}</td>
                                <td class="px-4 py-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="warna[a.jenis_belanja]">{{ a.jenis_belanja }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
