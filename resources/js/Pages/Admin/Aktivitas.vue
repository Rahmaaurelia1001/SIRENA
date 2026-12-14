<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({ items: Object, filters: Object, users: Array });

const f = ref({ q: props.filters.q ?? '', user: props.filters.user ?? '', aksi: props.filters.aksi ?? '' });
let t;
watch(f, (v) => {
    clearTimeout(t);
    t = setTimeout(() => router.get(route('admin.aktivitas'), Object.fromEntries(Object.entries(v).filter(([, x]) => x)), { preserveState: true, replace: true }), 300);
}, { deep: true });

const aksiList = { masuk: 'Masuk', tambah: 'Tambah', ubah: 'Ubah', hapus: 'Hapus', ajukan: 'Ajukan', tarik: 'Tarik', setujui: 'Setujui', kembalikan: 'Kembalikan', terima: 'Terima', impor: 'Impor', unduh: 'Unduh' };
const warna = {
    hapus: 'bg-red-50 text-red-600', kembalikan: 'bg-red-50 text-red-600', tambah: 'bg-brand-50 text-brand-700', ubah: 'bg-amber-50 text-amber-700',
    setujui: 'bg-lime-100 text-lime-800', terima: 'bg-brand-900 text-lime-300', ajukan: 'bg-sky-50 text-sky-700',
};
const waktu = (x) => new Date(x).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const nilai = (v) => (v === null || v === '' ? '∅' : typeof v === 'object' ? JSON.stringify(v) : String(v));
</script>

<template>
    <AuthenticatedLayout title="Log Aktivitas">
        <PageHeader eyebrow="Kelola" title="Log Aktivitas" subtitle="Jejak siapa mengubah apa dan kapan: data referensi, pengguna, RAB, dan persetujuan." />

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <div class="relative">
                    <Icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <TextInput v-model="f.q" placeholder="Cari keterangan" class="w-72 pl-9" />
                </div>
                <select v-model="f.user" class="input w-56">
                    <option value="">Semua pengguna</option>
                    <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                </select>
                <select v-model="f.aksi" class="input w-40">
                    <option value="">Semua aksi</option>
                    <option v-for="(l, k) in aksiList" :key="k" :value="k">{{ l }}</option>
                </select>
                <span class="ms-auto text-xs text-slate-400">{{ items.total }} catatan</span>
            </div>
            <table class="tbl">
                <thead><tr><th class="w-44">Waktu</th><th class="w-48">Pengguna</th><th class="w-28">Aksi</th><th>Keterangan</th></tr></thead>
                <tbody>
                    <tr v-for="a in items.data" :key="a.id">
                        <td class="text-xs tabular-nums">{{ waktu(a.created_at) }}</td>
                        <td>
                            <p class="font-medium text-slate-800">{{ a.user?.name ?? 'Sistem' }}</p>
                            <p class="text-[11px] text-slate-400">{{ a.user?.role_label }}</p>
                        </td>
                        <td><span class="badge" :class="warna[a.aksi] ?? 'bg-slate-100 text-slate-600'">{{ aksiList[a.aksi] ?? a.aksi }}</span></td>
                        <td>
                            <p class="text-slate-700">
                                {{ a.keterangan }}
                                <Link v-if="a.rab_id" :href="route('rab.show', a.rab_id)" class="link-action ms-2 text-xs">lihat RAB</Link>
                            </p>
                            <p v-for="(v, k) in a.perubahan" :key="k" class="text-[11px] text-slate-400">
                                {{ k }}: <span class="text-red-400 line-through">{{ nilai(v[0]) }}</span> → <span class="text-brand-700">{{ nilai(v[1]) }}</span>
                            </p>
                        </td>
                    </tr>
                    <tr v-if="!items.data.length"><td colspan="4" class="py-10 text-center text-slate-400">Belum ada aktivitas.</td></tr>
                </tbody>
            </table>
            <div v-if="items.last_page > 1" class="flex flex-wrap gap-1 border-t border-slate-100 p-4">
                <Link v-for="l in items.links" :key="l.label" :href="l.url ?? '#'" class="tab-pill" :class="{ 'tab-pill-active': l.active, 'pointer-events-none opacity-40': !l.url }" preserve-scroll v-html="l.label" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
