<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ items: Array, statuses: Object });

const show = ref(false);
const editing = ref(null);
const form = useForm({ tahun: '', status: 'persiapan', batas_input: '', is_default: false });

function open(t = null) {
    editing.value = t;
    form.clearErrors();
    form.tahun = t?.tahun ?? new Date().getFullYear() + 2;
    form.status = t?.status ?? 'persiapan';
    form.batas_input = t?.batas_input ?? '';
    form.is_default = t?.is_default ?? false;
    show.value = true;
}

function submit() {
    form.transform((d) => ({ ...d, batas_input: d.batas_input || null }));
    const opts = { preserveScroll: true, onSuccess: () => (show.value = false) };
    editing.value ? form.put(route('admin.ta.update', editing.value.id), opts) : form.post(route('admin.ta.store'), opts);
}

const tgl = (d) => (d ? new Date(d + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-');
const warna = (s) => (s === 'selesai' ? 'bg-slate-100 text-slate-600' : s === 'persiapan' ? 'bg-amber-50 text-amber-700' : 'bg-lime-100 text-lime-800');
</script>

<template>
    <AuthenticatedLayout title="Tahun Anggaran">
        <PageHeader eyebrow="Kelola" title="Tahun Anggaran" subtitle="Buka tahun anggaran baru, atur tahapnya, dan tetapkan tenggat input RAB.">
            <template #actions>
                <button class="btn-primary" @click="open()">+ Tahun Anggaran</button>
            </template>
        </PageHeader>

        <div class="card overflow-hidden">
            <table class="tbl">
                <thead>
                    <tr><th>Tahun anggaran</th><th>Tahap</th><th>Batas input RAB</th><th>Dibuka otomatis</th><th class="w-24"></th></tr>
                </thead>
                <tbody>
                    <tr v-for="t in items" :key="t.id">
                        <td class="text-base font-extrabold text-slate-900">TA {{ t.tahun }}</td>
                        <td><span class="badge" :class="warna(t.status)">{{ t.status_label }}</span></td>
                        <td>{{ tgl(t.batas_input) }}</td>
                        <td>
                            <span v-if="t.is_default" class="badge bg-brand-900 text-lime-300">Ya</span>
                            <span v-else class="text-slate-300">-</span>
                        </td>
                        <td class="text-right"><button class="link-action" @click="open(t)">Ubah</button></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Modal :show="show" max-width="md" @close="show = false">
            <form class="space-y-4 p-7" @submit.prevent="submit">
                <h3 class="text-lg font-bold text-slate-900">{{ editing ? 'Ubah' : 'Tambah' }} Tahun Anggaran</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel value="Tahun" />
                        <TextInput v-model="form.tahun" type="number" required />
                        <InputError :message="form.errors.tahun" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="Tahap" />
                        <select v-model="form.status" class="input">
                            <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <InputLabel value="Batas input RAB (opsional)" />
                    <TextInput v-model="form.batas_input" type="date" />
                    <InputError :message="form.errors.batas_input" class="mt-1" />
                </div>
                <label class="flex items-center gap-2">
                    <Checkbox v-model:checked="form.is_default" />
                    <span class="text-sm text-slate-600">Buka tahun ini otomatis saat pengguna masuk</span>
                </label>
                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton @click="show = false">Batal</SecondaryButton>
                    <button class="btn-primary" :disabled="form.processing">Simpan</button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
