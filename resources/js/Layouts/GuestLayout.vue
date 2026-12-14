<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const tahun = computed(() => usePage().props.tahunDefault);
</script>

<template>
    <div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">
        <!-- Panel kiri -->
        <div class="relative hidden overflow-hidden bg-brand-900 p-12 text-white lg:flex lg:flex-col">
            <div class="pointer-events-none absolute -right-40 -top-40 h-[34rem] w-[34rem] rounded-full border-[70px] border-white/5" />
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgba(255,255,255,0.08)_1px,transparent_1px)] [background-size:28px_28px]" />

            <div class="relative flex items-center gap-3">
                <ApplicationLogo class="h-11 w-11 rounded-xl ring-1 ring-white/25" />
                <div>
                    <p class="text-xl font-extrabold leading-none">SIRENA</p>
                    <p class="mt-1 text-[10px] font-bold uppercase tracking-[0.2em] text-lime-300">PPSDM Aparatur</p>
                </div>
            </div>

            <div class="relative my-auto max-w-lg">
                <span v-if="tahun" class="rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-lime-200 ring-1 ring-white/15">TA {{ tahun }}</span>
                <h1 class="mt-6 text-5xl font-extrabold leading-[1.1] tracking-tight">
                    Penyusunan Pagu Kebutuhan <span class="text-lime-300">PPSDMAP.</span>
                </h1>
                <p class="mt-6 text-base leading-relaxed text-brand-100/80">
                    Satu ruang kerja untuk menyusun RAB, memberikan persetujuan, dan mengelola setiap tahap pagu secara transparan.
                </p>
            </div>

            <div class="relative flex items-center gap-4 text-xs text-brand-100/70">
                <span>Terstruktur</span><span class="h-1 w-1 rounded-full bg-lime-300" />
                <span>Akuntabel</span><span class="h-1 w-1 rounded-full bg-lime-300" />
                <span>Terintegrasi</span>
            </div>
        </div>

        <!-- Panel kanan -->
        <div class="flex flex-col items-center justify-center bg-white px-6 py-12">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <ApplicationLogo class="h-10 w-10" />
                <p class="text-xl font-extrabold text-brand-950">SIRENA</p>
            </div>
            <div class="w-full max-w-sm">
                <slot />
            </div>
            <p class="mt-12 text-center text-xs leading-relaxed text-slate-400">
                Subbag Umum Perencanaan<br />PPSDMAP Kementerian Perhubungan
            </p>
        </div>
    </div>
</template>
