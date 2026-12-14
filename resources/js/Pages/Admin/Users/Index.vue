<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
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

const inisial = (n) => n.split(' ').filter((w) => /^[A-Za-z]/.test(w)).slice(0, 2).map((w) => w[0]).join('').toUpperCase();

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
    admin: 'bg-brand-900 text-lime-300',
    kabid: 'bg-lime-100 text-lime-800',
    pic: 'bg-brand-50 text-brand-700',
    pimpinan: 'bg-amber-50 text-amber-700',
};
</script>

<template>
    <AuthenticatedLayout title="Pengguna">
        <PageHeader eyebrow="Kelola" title="Pengguna" subtitle="Buat akun PIC, Kabid/Kabag, Admin Umper, dan Pimpinan, lalu atur peran dan unitnya.">
            <template #actions>
                <button class="btn-primary" @click="openCreate">+ Pengguna</button>
            </template>
        </PageHeader>

        <div v-if="errors.status || errors.role" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ errors.status || errors.role }}
        </div>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <div class="relative">
                    <Icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput v-model="q" placeholder="Cari nama, email, atau NIP" class="w-72 pl-9" />
                </div>
                <select v-model="role" class="input w-48">
                    <option value="">Semua peran</option>
                    <option v-for="(label, key) in roles" :key="key" :value="key">{{ label }}</option>
                </select>
                <span class="ms-auto text-xs text-slate-400">{{ users.length }} pengguna</span>
            </div>

            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr><th>Nama</th><th>NIP</th><th>Email</th><th>Peran</th><th>Unit</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="u in users" :key="u.id" :class="{ 'opacity-50': !u.is_active }">
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[11px] font-bold text-brand-700">
                                        {{ inisial(u.name) }}
                                    </span>
                                    <span class="font-semibold text-slate-800">{{ u.name }}</span>
                                </div>
                            </td>
                            <td>{{ u.nip || '-' }}</td>
                            <td>{{ u.email }}</td>
                            <td><span class="badge" :class="roleColor[u.role]">{{ roles[u.role] }}</span></td>
                            <td>{{ u.unit ? unitLabel(u.unit) : '-' }}</td>
                            <td><span class="badge" :class="u.is_active ? 'bg-brand-50 text-brand-700' : 'bg-red-50 text-red-600'">{{ u.is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="whitespace-nowrap text-right">
                                <button class="link-action" @click="openEdit(u)">Ubah</button>
                                <button v-if="u.id !== me.id" class="ms-3 text-sm font-medium hover:underline" :class="u.is_active ? 'text-red-600' : 'text-brand-700'" @click="toggle(u)">
                                    {{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!users.length">
                            <td colspan="7" class="py-10 text-center text-slate-400">Tidak ada pengguna yang cocok.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal :show="showModal" @close="showModal = false">
            <form class="space-y-4 p-7" @submit.prevent="submit">
                <h3 class="text-lg font-bold text-slate-900">{{ editing ? 'Ubah Pengguna' : 'Tambah Pengguna' }}</h3>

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
                        <select id="role" v-model="form.role" class="input">
                            <option v-for="(label, key) in roles" :key="key" :value="key">{{ label }}</option>
                        </select>
                        <InputError :message="form.errors.role" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="unit" :value="form.role === 'kabid' ? 'Bidang/Bagian yang dipimpin' : unitWajib ? 'Unit kerja' : 'Unit (opsional)'" />
                        <select id="unit" v-model="form.unit_id" class="input">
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
