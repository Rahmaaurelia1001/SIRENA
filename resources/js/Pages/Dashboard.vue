<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Icon from '@/Components/Icon.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    unit: Object,
    stats: Object,
    unitBinaan: Array,
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const ta = computed(() => page.props.tahunAnggaran?.current);

const sapaan = computed(() => {
    const h = new Date().getHours();
    if (h < 11) return 'Selamat pagi';
    if (h < 15) return 'Selamat siang';
    if (h < 18) return 'Selamat sore';
    return 'Selamat malam';
});
const namaDepan = computed(() => user.value.name.split(' ')[0]);

const tugas = {
    admin: 'Periksa dan terima RAB, susun 4 tahap pagu, serta kelola pengguna dan referensi.',
    pic: 'Susun dan revisi RAB unit Anda, lalu ajukan ke Kabid/Kabag untuk disetujui.',
    kabid: 'Periksa RAB unit di bawah Anda, lalu setujui atau kembalikan dengan catatan.',
    pimpinan: 'Pantau rekap dan perkembangan pagu seluruh unit (hanya baca).',
};

// Stepper 4 tahap pagu mengikuti status TA.
const urutan = ['input_rab', 'indikatif', 'anggaran', 'alokasi', 'selesai'];
const tahap = computed(() => {
    const pos = urutan.indexOf(ta.value?.status ?? '');
    return ['Pagu Kebutuhan', 'Pagu Indikatif', 'Pagu Anggaran', 'Pagu Alokasi'].map((nama, i) => ({
        nama,
        state: pos < 0 ? 'todo' : i < pos ? 'done' : i === pos ? 'active' : 'todo',
    }));
});

const kartu = computed(() => {
    const s = page.props.stats;
    if (!s) return [];
    return [
        { label: 'Pengguna aktif', value: s.pengguna, note: 'akun dapat masuk', icon: 'users', color: 'border-t-brand-500', iconBg: 'bg-brand-50 text-brand-700', href: route('admin.users.index') },
        { label: 'Unit pengusul RAB', value: s.unit, note: 'unit kerja aktif', icon: 'building', color: 'border-t-sky-500', iconBg: 'bg-sky-50 text-sky-700', href: route('admin.ref.units.index') },
        { label: 'Akun BAS aktif', value: s.akun, note: 'siap dipakai di RAB', icon: 'tag', color: 'border-t-amber-400', iconBg: 'bg-amber-50 text-amber-700', href: route('admin.ref.akuns.index') },
        { label: 'Status TA ' + (ta.value?.tahun ?? ''), value: ta.value?.status_label ?? '-', note: 'tahap siklus saat ini', icon: 'calendar', color: 'border-t-lime-400', iconBg: 'bg-lime-50 text-lime-700', href: route('admin.ta.index') },
    ];
});
</script>

<template>
    <AuthenticatedLayout title="Beranda">
        <!-- Kartu sapaan -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand-900 via-brand-800 to-brand-950 p-6 text-white shadow-card sm:p-10">
            <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-lime-300/10 blur-2xl" />
            <div class="pointer-events-none absolute bottom-0 right-1/3 h-40 w-40 rounded-full bg-brand-400/20 blur-3xl" />
            <div class="relative flex flex-wrap items-center justify-between gap-8">
                <div class="max-w-xl">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-lime-200 ring-1 ring-white/15">
                        <Icon name="sparkles" class="h-3.5 w-3.5" /> {{ user.role_label }}<template v-if="unit"> · {{ unit.label }}</template>
                    </span>
                    <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl">
                        {{ sapaan }}, {{ namaDepan }}.<br />
                        <span class="text-lime-300">Anggaran {{ ta?.tahun ?? '' }}</span> sedang disusun.
                    </h1>
                    <p class="mt-3 text-sm leading-relaxed text-brand-100/80">{{ tugas[user.role] }}</p>
                </div>
                <div v-if="ta" class="w-full rounded-2xl bg-white/10 p-5 ring-1 ring-white/15 backdrop-blur sm:w-72">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-100/70">Tahap pagu TA {{ ta.tahun }}</p>
                    <ol class="mt-3 space-y-2.5">
                        <li v-for="(t, i) in tahap" :key="t.nama" class="flex items-center gap-3 text-sm">
                            <span
                                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold"
                                :class="{
                                    'bg-lime-300 text-brand-950': t.state === 'active',
                                    'bg-white/80 text-brand-900': t.state === 'done',
                                    'bg-white/10 text-white/50 ring-1 ring-white/20': t.state === 'todo',
                                }"
                            >{{ i + 1 }}</span>
                            <span :class="t.state === 'todo' ? 'text-white/50' : 'font-semibold'">{{ t.nama }}</span>
                            <span v-if="t.state === 'active'" class="ml-auto rounded-full bg-lime-300/20 px-2 py-0.5 text-[10px] font-bold text-lime-200">AKTIF</span>
                        </li>
                    </ol>
                </div>
            </div>
        </section>

        <!-- Kartu ringkasan admin -->
        <section v-if="kartu.length" class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <Link v-for="k in kartu" :key="k.label" :href="k.href" class="card group border-t-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lg" :class="k.color">
                <div class="flex items-start justify-between">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl" :class="k.iconBg"><Icon :name="k.icon" class="h-5 w-5" /></span>
                    <Icon name="arrowRight" class="h-4 w-4 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-brand-600" />
                </div>
                <p class="mt-4 text-sm text-slate-500">{{ k.label }}</p>
                <p class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">{{ k.value }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ k.note }}</p>
            </Link>
        </section>

        <!-- Unit binaan Kabid/Kabag -->
        <section v-if="unitBinaan?.length" class="card mt-6 p-6">
            <h2 class="font-bold text-slate-900">Unit yang RAB-nya Anda setujui</h2>
            <p class="text-sm text-slate-500">RAB dari unit berikut akan masuk ke daftar persetujuan Anda.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="u in unitBinaan" :key="u.id" class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-bold text-brand-700">{{ u.kode }}</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">{{ u.nama }}</p>
                </div>
            </div>
        </section>

        <!-- Info untuk peran tanpa kartu -->
        <section v-if="!kartu.length" class="card mt-6 flex items-center gap-4 p-6">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-lime-50 text-lime-700"><Icon name="clock" class="h-6 w-6" /></span>
            <div>
                <p class="font-semibold text-slate-800">Fitur RAB sedang disiapkan</p>
                <p class="text-sm text-slate-500">Menu bertanda "segera" di sebelah kiri akan aktif pada tahap pembangunan berikutnya.</p>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
