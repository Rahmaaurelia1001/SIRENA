<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-gradient-to-b from-teal-50 to-white pt-6 sm:justify-center sm:pt-0">
        <div class="flex flex-col items-center">
            <ApplicationLogo class="h-16 w-16" />
            <h1 class="mt-3 text-2xl font-bold tracking-wide text-teal-700">SIRENA</h1>
            <p class="text-sm text-gray-500">Sistem Informasi Rencana Anggaran PPSDMAP</p>
        </div>

        <div class="mt-6 w-full overflow-hidden border-t-4 border-lime-400 bg-white px-6 py-5 shadow-md sm:max-w-md sm:rounded-lg">
            <slot />
        </div>
    </div>
</template>
