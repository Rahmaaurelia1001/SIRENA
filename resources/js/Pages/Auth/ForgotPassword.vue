<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import Icon from '@/Components/Icon.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Kata Sandi" />

        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-lime-50 text-lime-700"><Icon name="user" class="h-6 w-6" /></span>
        <h2 class="mt-5 text-2xl font-extrabold tracking-tight text-slate-900">Lupa kata sandi?</h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">
            Kata sandi SIRENA diatur oleh Admin Umper. Hubungi Subbag Umum Perencanaan, admin akan membuatkan kata sandi baru untuk akun Anda.
        </p>
        <Link :href="route('login')" class="btn-secondary mt-8 w-full">Kembali ke halaman masuk</Link>
    </GuestLayout>
</template>
