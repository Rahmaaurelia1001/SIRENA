<script setup>
import { Link } from '@inertiajs/vue3';

const tabs = [
    { label: 'Unit', href: () => route('admin.ref.units.index'), active: () => route().current('admin.ref.units.*') },
    { label: 'Kode Anggaran', href: () => route('admin.ref.kode.index'), active: () => route().current('admin.ref.kode.*') },
    { label: 'Akun BAS', href: () => route('admin.ref.akuns.index'), active: () => route().current('admin.ref.akuns.*') },
    { label: 'Jenis Belanja', href: () => route('admin.ref.jenis.index'), active: () => route().current('admin.ref.jenis.*') },
    { label: 'Satuan', href: () => route('admin.ref.satuans.index'), active: () => route().current('admin.ref.satuans.*') },
    { label: 'Sumber Dana', href: () => route('admin.ref.lookup.index', 'sumber-dana'), active: () => route().current('admin.ref.lookup.index', { jenis: 'sumber-dana' }) },
    { label: 'KPPN', href: () => route('admin.ref.lookup.index', 'kppn'), active: () => route().current('admin.ref.lookup.index', { jenis: 'kppn' }) },
];
</script>

<template>
    <div class="flex flex-wrap gap-1">
        <Link v-for="t in tabs" :key="t.label" :href="t.href()" class="tab-pill" :class="{ 'tab-pill-active': t.active() }">
            {{ t.label }}
        </Link>
    </div>
</template>
