<script setup>
defineProps({
    eyebrow: String,
    title: { type: String, required: true },
    subtitle: String,
});
</script>

<template>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div class="border-l-4 border-lime-400 pl-4">
            <p v-if="eyebrow" class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-600">{{ eyebrow }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-slate-500">{{ subtitle }}</p>
        </div>
        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-3">
            <slot name="actions" />
        </div>
    </div>
</template>
