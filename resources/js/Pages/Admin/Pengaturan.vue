<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({ isian: Object, nilai: Object });
const form = useForm({ ...props.nilai });
</script>

<template>
    <AuthenticatedLayout title="Pengaturan">
        <PageHeader eyebrow="Kelola" title="Pengaturan" subtitle="Kop dan identitas satker yang tampil di laporan PDF dan Excel." />
        <form class="card max-w-3xl space-y-4 p-6" @submit.prevent="form.put(route('admin.pengaturan.update'), { preserveScroll: true })">
            <div v-for="(label, k) in isian" :key="k">
                <InputLabel :value="label" />
                <TextInput v-model="form[k]" />
                <InputError :message="form.errors[k]" class="mt-1" />
            </div>
            <div class="rounded-xl border border-dashed border-slate-300 p-4 text-center">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pratinjau kop</p>
                <p class="mt-2 text-sm font-bold">{{ form.kop_baris_1 }}</p>
                <p class="text-sm font-bold">{{ form.kop_baris_2 }}</p>
                <p class="text-base font-extrabold text-brand-900">{{ form.nama_satker }}</p>
                <p class="text-xs text-slate-500">{{ form.alamat }}</p>
            </div>
            <div class="flex justify-end"><button class="btn-primary" :disabled="form.processing">Simpan</button></div>
        </form>
    </AuthenticatedLayout>
</template>
