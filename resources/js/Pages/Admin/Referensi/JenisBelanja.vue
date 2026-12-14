<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import ReferensiTabs from '@/Components/ReferensiTabs.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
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
    <AuthenticatedLayout title="Referensi">
        <PageHeader eyebrow="Master data" title="Referensi" subtitle="Kelola unit, kode anggaran, akun BAS, jenis belanja, satuan, sumber dana, dan KPPN.">
            <template #actions>
                <button class="btn-primary" @click="open()">+ Jenis Belanja</button>
            </template>
        </PageHeader>

        <div v-if="errors.hapus" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ errors.hapus }}</div>
        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
                <ReferensiTabs />
                <p class="text-xs text-slate-400">Akun baru otomatis masuk jenis belanja yang awalannya cocok dengan kode akun.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Jenis belanja</th><th>Awalan kode akun</th><th>Jumlah akun</th><th class="w-44"></th></tr></thead>
                    <tbody>
                        <tr v-for="j in items" :key="j.id">
                            <td class="font-semibold text-slate-800">{{ j.nama }}</td>
                            <td><span class="font-mono font-bold text-brand-700">{{ j.awalan }}</span><span class="font-mono text-slate-300">xxxx</span></td>
                            <td>{{ j.akuns_count }} akun</td>
                            <td class="whitespace-nowrap text-right">
                                <button class="link-action" @click="open(j)">Ubah</button>
                                <button class="ms-3 text-sm font-medium text-red-600 hover:underline" @click="hapus(j)">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal :show="show" @close="show = false" max-width="md">
            <form class="space-y-4 p-7" @submit.prevent="submit">
                <h3 class="text-lg font-bold text-slate-900">{{ editing ? 'Ubah' : 'Tambah' }} Jenis Belanja</h3>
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
