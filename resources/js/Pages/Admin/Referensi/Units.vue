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
import { ref } from 'vue';

const props = defineProps({ induk: Array, jenis: Object });

const byRole = (users, role) => users.filter((u) => u.role === role).map((u) => u.name).join(', ') || '-';
const select = 'input';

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
    <AuthenticatedLayout title="Referensi">
        <PageHeader eyebrow="Master data" title="Referensi" subtitle="Kelola unit, kode anggaran, akun BAS, jenis belanja, satuan, sumber dana, dan KPPN.">
            <template #actions>
                <button class="btn-secondary" @click="open({ jenis: 'bidang' })">+ Bidang/Bagian</button>
                <button class="btn-primary" @click="open()">+ Unit</button>
            </template>
        </PageHeader>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
                <ReferensiTabs />
                <p class="text-xs text-slate-400">{{ induk.length }} bidang/bagian · {{ induk.reduce((n, b) => n + b.children.length, 0) }} unit</p>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl table-fixed">
                    <thead>
                        <tr><th class="w-28">Kode</th><th class="w-[32%]">Nama unit</th><th class="w-[18%]">PIC</th><th>Penyetuju RAB</th><th class="w-44"></th></tr>
                    </thead>
                    <tbody v-for="b in induk" :key="b.id">
                        <tr class="bg-brand-50/60" :class="{ 'opacity-60': !b.is_active }">
                            <td colspan="2" class="!py-2.5">
                                <span class="text-xs font-bold uppercase tracking-wider text-brand-800">{{ b.nama }}</span>
                                <span v-if="!b.is_active" class="badge ms-2 bg-red-50 text-red-600">Nonaktif</span>
                            </td>
                            <td colspan="2" class="!py-2.5 text-xs text-slate-500">Pimpinan: <span class="font-semibold text-slate-700">{{ byRole(b.users, 'kabid') }}</span></td>
                            <td class="whitespace-nowrap !py-2.5 text-right">
                                <button class="link-action" @click="open(b)">Ubah</button>
                                <StatusToggle :active="b.is_active" :href="route('admin.ref.units.toggle', b.id)" :name="b.nama" />
                            </td>
                        </tr>
                        <tr v-for="u in b.children" :key="u.id" :class="{ 'opacity-50': !u.is_active }">
                            <td class="font-bold text-brand-700">{{ u.kode }}</td>
                            <td class="text-slate-800">{{ u.nama }}</td>
                            <td>{{ byRole(u.users, 'pic') }}</td>
                            <td>
                                <span :class="u.approver_unit ? 'badge bg-lime-100 text-lime-800' : ''">Pimpinan {{ u.approver_unit ? u.approver_unit.nama : b.nama }}</span>
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <button class="link-action" @click="open(u)">Ubah</button>
                                <StatusToggle :active="u.is_active" :href="route('admin.ref.units.toggle', u.id)" :name="u.nama" />
                            </td>
                        </tr>
                        <tr v-if="!b.children.length">
                            <td colspan="5" class="text-slate-400">Belum ada unit. <button class="link-action" @click="open(null, b.id)">Tambah unit</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal :show="show" @close="show = false">
            <form class="space-y-4 p-7" @submit.prevent="submit">
                <h3 class="text-lg font-bold text-slate-900">{{ editing?.id ? 'Ubah' : 'Tambah' }} {{ form.jenis === 'unit' ? 'Unit Kerja' : 'Bidang/Bagian' }}</h3>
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
