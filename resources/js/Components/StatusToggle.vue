<script setup>
import { router } from '@inertiajs/vue3';

const props = defineProps({ active: Boolean, href: String, name: String });

function toggle() {
    const aksi = props.active ? 'menonaktifkan' : 'mengaktifkan';
    if (confirm(`Yakin ${aksi} ${props.name}?`)) {
        router.patch(props.href, {}, { preserveScroll: true });
    }
}
</script>

<template>
    <button type="button" class="ms-3 text-sm font-medium hover:underline" :class="active ? 'text-red-600' : 'text-brand-700'" @click="toggle">
        {{ active ? 'Nonaktifkan' : 'Aktifkan' }}
    </button>
</template>
