<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    users: Array,
    units: Array,
    roles: Object,
    filters: Object,
});

const me = computed(() => usePage().props.auth.user);
const errors = computed(() => usePage().props.errors);

const q = ref(props.filters.q ?? '');
const role = ref(props.filters.role ?? '');
let timer;
watch([q, role], () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(route('admin.users.index'), { q: q.value || undefined, role: role.value || undefined }, { preserveState: true, replace: true });
    }, 300);
});

const showModal = ref(false);
const editing = ref(null);
const form = useForm({ name: '', nip: '', email: '', role: 'pic', unit_id: '', password: '' });

// PIC memilih unit kerja; Kabid/Kabag memilih bidang/bagian yang dipimpin.
const unitPilihan = computed(() => {
    if (form.role === 'pic') return props.units.filter((u) => u.jenis === 'unit');
    if (form.role === 'kabid') return props.units.filter((u) => u.jenis !== 'unit');
    return props.units;
});
const unitWajib = computed(() => ['pic', 'kabid'].includes(form.role));

watch(() => form.role, () => {
    if (!unitPilihan.value.some((u) => u.id === form.unit_id)) form.unit_id = '';
});

function unitLabel(u) {
    return u.kode ? `${u.kode} - ${u.nama}` : u.nama;
}

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
}

function openEdit(user) {
    editing.value = user;
    form.clearErrors();
    form.name = user.name;
    form.nip = user.nip ?? '';
    form.email = user.email;
    form.role = user.role;
    form.unit_id = user.unit_id ?? '';
    form.password = '';
    showModal.value = true;
}

function submit() {
    const opts = { preserveScroll: true, onSuccess: () => (showModal.value = false) };
    form.transform((d) => ({ ...d, unit_id: d.unit_id || null, nip: d.nip || null }));
    if (editing.value) form.put(route('admin.users.update', editing.value.id), opts);
    else form.post(route('admin.users.store'), opts);
}

function toggle(user) {
    const aksi = user.is_active ? 'menonaktifkan' : 'mengaktifkan';
    if (confirm(`Yakin ${aksi} akun ${user.name}?`)) {
        router.patch(route('admin.users.toggle', user.id), {}, { preserveScroll: true });
    }
}

const roleColor = {
    admin: 'bg-teal-100 text-teal-800',
    kabid: 'bg-lime-100 text-lime-800',
    pic: 'bg-gray-100 text-gray-700',
    pimpinan: 'bg-amber-100 text-amber-800',
};
</script>

<template>
    <Head title="Kelola Pengguna" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Kelola Pengguna</h2>
                <PrimaryButton @click="openCreate">+ Tambah Pengguna</PrimaryButton>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div v-if="errors.status || errors.role" class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ errors.status || errors.role }}
                </div>

                <div class="mb-4 flex flex-wrap gap-3">
                    <TextInput v-model="q" placeholder="Cari nama, email, atau NIP" class="w-72" />
                    <select v-model="role" class="rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                        <option value="">Semua peran</option>
                        <option v-for="(label, key) in roles" :key="key" :value="key">{{ label }}</option>
                    </select>
                </div>

                <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-teal-600 text-left text-white">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Nama</th>
                                <th class="px-4 py-3 font-semibold">NIP</th>
                                <th class="px-4 py-3 font-semibold">Email</th>
                                <th class="px-4 py-3 font-semibold">Peran</th>
                                <th class="px-4 py-3 font-semibold">Unit</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="u in users" :key="u.id" :class="{ 'opacity-50': !u.is_active }">
                                <td class="px-4 py-3 font-medium text-gray-800">{{ u.name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ u.nip || '-' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ u.email }}</td>
                                <td class="px-4 py-3">
                                    <span class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="roleColor[u.role]">{{ roles[u.role] }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ u.unit ? unitLabel(u.unit) : '-' }}</td>
                                <td class="px-4 py-3">
                                    <span :class="u.is_active ? 'text-teal-700' : 'text-red-600'">{{ u.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <button class="text-teal-700 hover:underline" @click="openEdit(u)">Ubah</button>
                                    <button v-if="u.id !== me.id" class="ms-3 hover:underline" :class="u.is_active ? 'text-red-600' : 'text-teal-700'" @click="toggle(u)">
                                        {{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!users.length">
                                <td colspan="7" class="px-4 py-6 text-center text-gray-500">Tidak ada pengguna yang cocok.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <Modal :show="showModal" @close="showModal = false">
            <form class="space-y-4 p-6" @submit.prevent="submit">
                <h3 class="text-lg font-semibold text-gray-800">{{ editing ? 'Ubah Pengguna' : 'Tambah Pengguna' }}</h3>

                <div>
                    <InputLabel for="name" value="Nama lengkap" />
                    <TextInput id="name" v-model="form.name" class="mt-1 block w-full" required />
                    <InputError :message="form.errors.name" class="mt-1" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="nip" value="NIP (opsional)" />
                        <TextInput id="nip" v-model="form.nip" class="mt-1 block w-full" />
                        <InputError :message="form.errors.nip" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="email" value="Email" />
                        <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" required />
                        <InputError :message="form.errors.email" class="mt-1" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="role" value="Peran" />
                        <select id="role" v-model="form.role" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            <option v-for="(label, key) in roles" :key="key" :value="key">{{ label }}</option>
                        </select>
                        <InputError :message="form.errors.role" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="unit" :value="form.role === 'kabid' ? 'Bidang/Bagian yang dipimpin' : unitWajib ? 'Unit kerja' : 'Unit (opsional)'" />
                        <select id="unit" v-model="form.unit_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            <option value="">- Pilih -</option>
                            <option v-for="u in unitPilihan" :key="u.id" :value="u.id">{{ unitLabel(u) }}</option>
                        </select>
                        <InputError :message="form.errors.unit_id" class="mt-1" />
                    </div>
                </div>
                <div>
                    <InputLabel for="password" :value="editing ? 'Kata sandi baru (kosongkan jika tidak diubah)' : 'Kata sandi awal'" />
                    <TextInput id="password" v-model="form.password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                    <InputError :message="form.errors.password" class="mt-1" />
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton type="button" @click="showModal = false">Batal</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">Simpan</PrimaryButton>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
