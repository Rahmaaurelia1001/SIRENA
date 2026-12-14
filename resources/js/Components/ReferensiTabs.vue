<script setup>
import { Link } from '@inertiajs/vue3';

const tabs = [
    { label: 'Unit', route: 'admin.ref.units.index', match: 'admin.ref.units.*' },
    { label: 'Akun BAS', route: 'admin.ref.akuns.index', match: 'admin.ref.akuns.*' },
    { label: 'Jenis Belanja', route: 'admin.ref.jenis.index', match: 'admin.ref.jenis.*' },
    { label: 'Satuan', route: 'admin.ref.satuans.index', match: 'admin.ref.satuans.*' },
];
</script>

<template>
    <div class="flex flex-wrap gap-2">
        <Link
            v-for="t in tabs"
            :key="t.route"
            :href="route(t.route)"
            class="rounded-full px-4 py-1.5 text-sm font-medium transition"
            :class="route().current(t.match) ? 'bg-teal-600 text-white' : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:text-teal-700'"
        >
            {{ t.label }}
        </Link>
    </div>
</template>
