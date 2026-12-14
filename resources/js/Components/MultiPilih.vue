<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

// Pilihan ganda dengan pencarian. options: [{ value, label, sub? }]
const props = defineProps({ options: Array, placeholder: { type: String, default: 'Semua' }, label: String, single: Boolean });
const model = defineModel({ default: () => [] });

const buka = ref(false);
const q = ref('');
const root = ref(null);
const tampil = computed(() => {
    const k = q.value.toLowerCase();
    return props.options.filter((o) => !k || `${o.label} ${o.sub ?? ''}`.toLowerCase().includes(k)).slice(0, 300);
});
const terpilih = computed(() => (props.single ? props.options.filter((o) => o.value === model.value) : props.options.filter((o) => model.value.includes(o.value))));
const ringkas = computed(() => {
    if (!terpilih.value.length) return props.placeholder;
    if (terpilih.value.length <= 2) return terpilih.value.map((o) => o.label).join(', ');
    return `${terpilih.value.length} dipilih`;
});

function pilih(o) {
    if (props.single) {
        model.value = model.value === o.value ? null : o.value;
        buka.value = false;
        return;
    }
    model.value = model.value.includes(o.value) ? model.value.filter((v) => v !== o.value) : [...model.value, o.value];
}
const kosongkan = () => (model.value = props.single ? null : []);
const tutup = (e) => root.value && !root.value.contains(e.target) && (buka.value = false);
onMounted(() => document.addEventListener('click', tutup));
onBeforeUnmount(() => document.removeEventListener('click', tutup));
</script>

<template>
    <div ref="root" class="relative">
        <p v-if="label" class="label">{{ label }}</p>
        <button type="button" class="input flex items-center justify-between text-left" :class="{ '!border-brand-500 !bg-brand-50/40': terpilih.length }" @click="buka = !buka">
            <span class="truncate" :class="terpilih.length ? 'font-semibold text-brand-800' : 'text-slate-400'">{{ ringkas }}</span>
            <span v-if="terpilih.length" class="ms-2 text-xs text-slate-400 hover:text-red-600" @click.stop="kosongkan">✕</span>
        </button>
        <div v-if="buka" class="absolute z-30 mt-1 w-full min-w-72 rounded-xl border border-slate-200 bg-white shadow-xl">
            <input v-model="q" class="w-full rounded-t-xl border-0 border-b border-slate-100 px-3 py-2 text-sm focus:ring-0" placeholder="Cari…" autofocus />
            <div class="max-h-64 overflow-y-auto py-1">
                <button v-for="o in tampil" :key="o.value" type="button" class="flex w-full items-start gap-2 px-3 py-1.5 text-left text-sm hover:bg-brand-50" :style="{ paddingLeft: 12 + (o.indent ?? 0) * 14 + 'px' }" @click="pilih(o)">
                    <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded border" :class="(single ? model === o.value : model.includes(o.value)) ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-300'">
                        <svg v-if="single ? model === o.value : model.includes(o.value)" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 111.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd" /></svg>
                    </span>
                    <span class="min-w-0"><span class="font-semibold text-slate-800">{{ o.label }}</span> <span class="text-slate-500">{{ o.sub }}</span></span>
                </button>
                <p v-if="!tampil.length" class="px-3 py-3 text-center text-xs text-slate-400">Tidak ada yang cocok.</p>
            </div>
        </div>
    </div>
</template>
