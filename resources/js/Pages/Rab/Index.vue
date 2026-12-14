<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TextInput from '@/Components/TextInput.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { rupiah, statusWarna } from '@/rupiah';

const props = defineProps({ ta: Object, items: Array, statuses: Object });

const q = ref('');
const status = ref('');

const filtered = computed(() => {
    const kata = q.value.trim().toLowerCase();
    return props.items.filter(
        (i) =>
            (!kata || `${i.kode} ${i.uraian} ${i.komponen?.uraian}`.toLowerCase().includes(kata)) &&
            (!status.value || (status.value === 'belum' ? !i.rab : i.rab?.status === status.value)),
    );
});

// Kelompokkan per komponen agar mirip urutan di longlist.
const groups = computed(() => {
    const out = [];
    filtered.value.forEach((i) => {
        const key = `${i.ro?.kode}.${i.komponen?.kode}`;
        let g = out.find((x) => x.key === key);
        if (!g) out.push((g = { key, ro: i.ro, komponen: i.komponen, items: [] }));
        g.items.push(i);
    });
    return out;
});

const ringkas = computed(() => ({
    total: props.items.reduce((n, i) => n + (i.rab?.total ?? 0), 0),
    terisi: props.items.filter((i) => i.rab && i.rab.total > 0).length,
    diajukan: props.items.filter((i) => i.rab && i.rab.status !== 'draft' && i.rab.status !== 'dikembalikan').length,
}));

const buka = (i) => (i.rab ? router.get(route('rab.show', i.rab.id)) : router.post(route('rab.buka', i.id)));
</script>

<template>
    <AuthenticatedLayout title="RAB Saya">
        <PageHeader eyebrow="Ruang kerja" :title="`RAB Saya · TA ${ta?.tahun ?? ''}`" subtitle="Daftar sub komponen milik unit Anda. Klik salah satu untuk mengisi rincian anggarannya." />

        <div class="mb-5 grid gap-4 sm:grid-cols-3">
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total usulan unit</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ rupiah(ringkas.total) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sub komponen terisi</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ ringkas.terisi }} <span class="text-base font-semibold text-slate-400">/ {{ items.length }}</span></p>
                <div class="mt-3 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-brand-600" :style="{ width: (items.length ? (ringkas.terisi / items.length) * 100 : 0) + '%' }"></div></div>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sudah diajukan</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ ringkas.diajukan }} <span class="text-base font-semibold text-slate-400">/ {{ items.length }}</span></p>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <div class="relative">
                    <Icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput v-model="q" placeholder="Cari sub komponen" class="w-72 pl-9" />
                </div>
                <select v-model="status" class="input w-48">
                    <option value="">Semua status</option>
                    <option value="belum">Belum dibuat</option>
                    <option v-for="(l, k) in statuses" :key="k" :value="k">{{ l }}</option>
                </select>
            </div>

            <div v-if="!items.length" class="p-12 text-center text-slate-500">
                Belum ada sub komponen untuk unit Anda di TA ini. Hubungi Admin Umper.
            </div>

            <table v-else class="tbl">
                <thead>
                    <tr><th class="w-20">Kode</th><th>Sub komponen</th><th class="w-28">Satuan</th><th class="w-40">Status</th><th class="w-48 !text-right">Jumlah</th><th class="w-24"></th></tr>
                </thead>
                <tbody v-for="g in groups" :key="g.key">
                    <tr class="bg-slate-50/80">
                        <td colspan="6" class="!py-2 text-xs">
                            <span class="font-semibold text-slate-400">RO {{ g.ro?.kode }}</span>
                            <span class="mx-2 text-slate-300">/</span>
                            <span class="font-bold text-brand-800">Komponen {{ g.komponen?.kode }} {{ g.komponen?.uraian }}</span>
                        </td>
                    </tr>
                    <tr v-for="i in g.items" :key="i.id" class="cursor-pointer hover:bg-brand-50/40" @click="buka(i)">
                        <td class="font-mono font-bold text-brand-700">{{ i.kode }}</td>
                        <td class="font-medium text-slate-800">{{ i.uraian }}</td>
                        <td class="text-xs">{{ i.satuan }}</td>
                        <td>
                            <span v-if="i.rab" class="badge" :class="statusWarna[i.rab.status]">{{ i.rab.status_label }}</span>
                            <span v-else class="badge bg-amber-50 text-amber-700">Belum dibuat</span>
                        </td>
                        <td class="text-right font-semibold tabular-nums text-slate-900">{{ i.rab ? rupiah(i.rab.total) : '-' }}</td>
                        <td class="text-right"><span class="link-action">{{ i.rab ? 'Buka' : 'Mulai' }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AuthenticatedLayout>
</template>
