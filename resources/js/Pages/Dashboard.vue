<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    unit: Object,
    stats: Object,
    unitBinaan: Array,
});

const user = computed(() => usePage().props.auth.user);

const tugas = {
    admin: 'Memeriksa dan menerima RAB, menyusun 4 tahap pagu, serta mengelola pengguna dan referensi.',
    pic: 'Menginput dan merevisi RAB unit Anda, lalu mengajukannya ke Kabid/Kabag.',
    kabid: 'Memeriksa RAB unit di bawah Anda, lalu menyetujui atau mengembalikannya dengan catatan.',
    pimpinan: 'Melihat rekap dan dasbor pagu (hanya baca).',
};
</script>

<template>
    <Head title="Beranda" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Beranda</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <div class="overflow-hidden border-l-4 border-teal-500 bg-white p-6 shadow-sm sm:rounded-lg">
                    <p class="text-lg font-semibold text-gray-800">Selamat datang, {{ user.name }}</p>
                    <p class="mt-1 text-sm text-gray-600">
                        Peran: <span class="font-medium text-teal-700">{{ user.role_label }}</span>
                        <template v-if="unit">
                            · Unit: <span class="font-medium text-teal-700">{{ unit.label }}</span>
                            <span v-if="unit.induk" class="text-gray-500">({{ unit.induk }})</span>
                        </template>
                    </p>
                    <p class="mt-3 text-sm text-gray-600">{{ tugas[user.role] }}</p>
                </div>

                <div v-if="stats" class="grid gap-4 sm:grid-cols-3">
                    <Link :href="route('admin.users.index')" class="rounded-lg bg-white p-5 shadow-sm hover:ring-2 hover:ring-teal-200">
                        <p class="text-sm text-gray-500">Pengguna aktif</p>
                        <p class="mt-1 text-3xl font-bold text-teal-700">{{ stats.pengguna }}</p>
                    </Link>
                    <Link :href="route('admin.ref.units.index')" class="rounded-lg bg-white p-5 shadow-sm hover:ring-2 hover:ring-teal-200">
                        <p class="text-sm text-gray-500">Unit pengusul RAB</p>
                        <p class="mt-1 text-3xl font-bold text-teal-700">{{ stats.unit }}</p>
                    </Link>
                    <Link :href="route('admin.ref.akuns.index')" class="rounded-lg bg-white p-5 shadow-sm hover:ring-2 hover:ring-teal-200">
                        <p class="text-sm text-gray-500">Akun BAS aktif</p>
                        <p class="mt-1 text-3xl font-bold text-teal-700">{{ stats.akun }}</p>
                    </Link>
                </div>

                <div v-if="unitBinaan?.length" class="rounded-lg bg-white p-6 shadow-sm">
                    <p class="font-semibold text-gray-800">Unit yang RAB-nya Anda setujui</p>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        <li v-for="u in unitBinaan" :key="u.id" class="rounded-full bg-teal-50 px-3 py-1 text-sm text-teal-800">
                            {{ u.kode }} · {{ u.nama }}
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
