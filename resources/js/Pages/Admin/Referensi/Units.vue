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
import { ref } from 'vue';

const props = defineProps({ induk: Array, jenis: Object });

const byRole = (users, role) => users.filter((u) => u.role === role).map((u) => u.name).join(', ') || '-';
const select = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500';

const show = ref(false);
const editing = ref(null);
const form = useForm({ kode: '', nama: '', jenis: 'unit', parent_id: '', approver_unit_id: '' });

function open(unit = null, parentId = '') {
    editing.value = unit;
    form.clearErrors();
    form.kode = unit?.kode ?? '';
    form.nama = unit?.nama ?? '';
    form.jenis = unit?.jenis ?? 'unit';
    form.parent_id = unit?.parent_id ?? parentId;
    form.approver_unit_id = unit?.approver_unit_id ?? '';
    show.value = true;
}

function submit() {
    form.transform((d) => ({ ...d, parent_id: d.parent_id || null, approver_unit_id: d.approver_unit_id || null, kode: d.kode || null }));
    const opts = { preserveScroll: true, onSuccess: () => (show.value = false) };
    editing.value ? form.put(route('admin.ref.units.update', editing.value.id), opts) : form.post(route('admin.ref.units.store'), opts);
}
</script>

<template>
    <Head title="Referensi Unit" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Referensi</h2>
                <ReferensiTabs />
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
                <div class="flex justify-end gap-3">
                    <SecondaryButton @click="open({ jenis: 'bidang' })">+ Bidang/Bagian</SecondaryButton>
                    <PrimaryButton @click="open()">+ Unit Kerja</PrimaryButton>
                </div>

                <div v-for="b in induk" :key="b.id" class="overflow-hidden bg-white shadow-sm sm:rounded-lg" :class="{ 'opacity-60': !b.is_active }">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-lime-300 bg-teal-50 px-5 py-3">
                        <p class="font-semibold text-teal-800">
                            {{ b.nama }} <span v-if="!b.is_active" class="text-xs font-normal text-red-600">(nonaktif)</span>
                        </p>
                        <div class="flex items-center text-sm text-gray-600">
                            <span>Pimpinan: <span class="font-medium">{{ byRole(b.users, 'kabid') }}</span></span>
                            <button class="ms-4 text-teal-700 hover:underline" @click="open(b)">Ubah</button>
                            <StatusToggle :active="b.is_active" :href="route('admin.ref.units.toggle', b.id)" :name="b.nama" />
                        </div>
                    </div>
                    <table class="w-full table-fixed text-sm">
                        <thead class="text-left text-gray-500">
                            <tr>
                                <th class="w-24 px-5 py-2 font-medium">Kode</th>
                                <th class="w-[34%] px-5 py-2 font-medium">Unit</th>
                                <th class="w-[18%] px-5 py-2 font-medium">PIC</th>
                                <th class="px-5 py-2 font-medium">Disetujui oleh</th>
                                <th class="w-44 px-5 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="u in b.children" :key="u.id" :class="{ 'opacity-50': !u.is_active }">
                                <td class="px-5 py-2 font-semibold text-teal-700">{{ u.kode }}</td>
                                <td class="px-5 py-2 text-gray-800">{{ u.nama }}</td>
                                <td class="px-5 py-2 text-gray-600">{{ byRole(u.users, 'pic') }}</td>
                                <td class="px-5 py-2 text-gray-600">Pimpinan {{ u.approver_unit ? u.approver_unit.nama : b.nama }}</td>
                                <td class="whitespace-nowrap px-5 py-2 text-right">
                                    <button class="text-teal-700 hover:underline" @click="open(u)">Ubah</button>
                                    <StatusToggle :active="u.is_active" :href="route('admin.ref.units.toggle', u.id)" :name="u.nama" />
                                </td>
                            </tr>
                            <tr v-if="!b.children.length">
                                <td colspan="5" class="px-5 py-3 text-gray-400">
                                    Belum ada unit. <button class="text-teal-700 hover:underline" @click="open(null, b.id)">Tambah unit</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <Modal :show="show" @close="show = false">
            <form class="space-y-4 p-6" @submit.prevent="submit">
                <h3 class="text-lg font-semibold text-gray-800">{{ editing?.id ? 'Ubah' : 'Tambah' }} {{ form.jenis === 'unit' ? 'Unit Kerja' : 'Bidang/Bagian' }}</h3>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <InputLabel value="Kode unit" />
                        <TextInput v-model="form.kode" class="mt-1 block w-full" placeholder="mis. SF 1" />
                        <InputError :message="form.errors.kode" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <InputLabel value="Nama" />
                        <TextInput v-model="form.nama" class="mt-1 block w-full" required />
                        <InputError :message="form.errors.nama" class="mt-1" />
                    </div>
                </div>
                <div>
                    <InputLabel value="Jenis" />
                    <select v-model="form.jenis" :class="select">
                        <option v-for="(label, key) in jenis" :key="key" :value="key">{{ label }}</option>
                    </select>
                </div>
                <template v-if="form.jenis === 'unit'">
                    <div>
                        <InputLabel value="Induk (bidang/bagian)" />
                        <select v-model="form.parent_id" :class="select">
                            <option value="">- Pilih -</option>
                            <option v-for="b in induk" :key="b.id" :value="b.id">{{ b.nama }}</option>
                        </select>
                        <InputError :message="form.errors.parent_id" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="RAB disetujui oleh (kosongkan jika sama dengan induk)" />
                        <select v-model="form.approver_unit_id" :class="select">
                            <option value="">Sama dengan induk</option>
                            <option v-for="b in induk" :key="b.id" :value="b.id">Pimpinan {{ b.nama }}</option>
                        </select>
                        <InputError :message="form.errors.approver_unit_id" class="mt-1" />
                    </div>
                </template>
                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton type="button" @click="show = false">Batal</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">Simpan</PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
