<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ induk: Array });

const byRole = (users, role) => users.filter((u) => u.role === role).map((u) => u.name).join(', ') || '-';
</script>

<template>
    <Head title="Unit" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Unit Organisasi</h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
                <div v-for="b in induk" :key="b.id" class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-lime-300 bg-teal-50 px-5 py-3">
                        <p class="font-semibold text-teal-800">{{ b.nama }}</p>
                        <p class="text-sm text-gray-600">
                            {{ b.jenis === 'bagian' ? 'Kabag' : b.jenis === 'bidang' ? 'Kabid' : 'Ketua' }}:
                            <span class="font-medium">{{ byRole(b.users, 'kabid') }}</span>
                        </p>
                    </div>
                    <table class="w-full table-fixed text-sm">
                        <thead class="text-left text-gray-500">
                            <tr>
                                <th class="w-28 px-5 py-2 font-medium">Kode</th>
                                <th class="w-[42%] px-5 py-2 font-medium">Unit</th>
                                <th class="w-[22%] px-5 py-2 font-medium">PIC</th>
                                <th class="px-5 py-2 font-medium">Disetujui oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="u in b.children" :key="u.id">
                                <td class="px-5 py-2 font-semibold text-teal-700">{{ u.kode }}</td>
                                <td class="px-5 py-2 text-gray-800">{{ u.nama }}</td>
                                <td class="px-5 py-2 text-gray-600">{{ byRole(u.users, 'pic') }}</td>
                                <td class="px-5 py-2 text-gray-600">{{ u.approver_unit ? 'Kabag ' + u.approver_unit.nama.replace('Bagian ', '') : 'Kepala ' + b.nama }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
