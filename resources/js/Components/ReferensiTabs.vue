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
    <div class="flex flex-wrap gap-1">
        <Link v-for="t in tabs" :key="t.route" :href="route(t.route)" class="tab-pill" :class="{ 'tab-pill-active': route().current(t.match) }">
            {{ t.label }}
        </Link>
    </div>
</template>
