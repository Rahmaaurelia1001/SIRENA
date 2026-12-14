<script setup>
import { computed, ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Icon from '@/Components/Icon.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps({
    title: { type: String, default: 'Beranda' },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash ?? {});
const ta = computed(() => page.props.tahunAnggaran ?? { current: null, list: [] });
const sidebarOpen = ref(false);

const initials = computed(() =>
    user.value.name
        .split(' ')
        .filter((w) => /^[A-Za-z]/.test(w))
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join(''),
);

// Menu per peran. Item "segera" adalah fitur pada hari-hari berikutnya.
const sections = computed(() => {
    const role = user.value.role;
    const kerja = [{ label: 'Beranda', icon: 'home', route: 'dashboard', match: 'dashboard' }];
    if (role === 'pic') kerja.push({ label: 'RAB Saya', icon: 'doc', route: 'rab.index', match: 'rab.*' });
    if (role === 'kabid') kerja.push({ label: 'Persetujuan', icon: 'check', route: 'persetujuan.index', match: 'persetujuan.*' });
    if (role === 'admin') kerja.push({ label: 'Pemeriksaan RAB', icon: 'search', route: 'pemeriksaan.index', match: 'pemeriksaan.*' }, { label: 'Semua sub komponen', icon: 'doc', route: 'rab.index', match: 'rab.*' });
    if (role === 'admin' || role === 'pimpinan') kerja.push({ label: 'Rekap Usulan', icon: 'chart', route: 'rekap.index', match: 'rekap.*' });
    kerja.push({ label: 'Tahap Pagu', icon: 'layers', route: 'pagu.index', match: 'pagu.*' }, { label: 'Laporan & Unduh', icon: 'doc', route: 'laporan.index', match: 'laporan.*' });

    const out = [{ title: 'Ruang Kerja', items: kerja }];
    if (role === 'admin') {
        out.push({
            title: 'Kelola',
            items: [
                { label: 'Pengguna', icon: 'users', route: 'admin.users.index', match: 'admin.users.*' },
                { label: 'Referensi', icon: 'database', route: 'admin.ref.units.index', match: 'admin.ref.*' },
                { label: 'Tahun Anggaran', icon: 'calendar', route: 'admin.ta.index', match: 'admin.ta.*' },
                { label: 'Pengaturan', icon: 'tag', route: 'admin.pengaturan', match: 'admin.pengaturan*' },
                { label: 'Log Aktivitas', icon: 'activity', route: 'admin.aktivitas', match: 'admin.aktivitas' },
            ],
        });
    }
    out.push({ title: 'Akun', items: [{ label: 'Profil & Kata Sandi', icon: 'user', route: 'profile.edit', match: 'profile.*' }] });
    return out;
});

const tenggat = computed(() => {
    const batas = ta.value.current?.batas_input;
    if (!batas) return null;
    const d = new Date(batas + 'T23:59:59');
    const sisa = Math.ceil((d - new Date()) / 86400000);
    return {
        tanggal: d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }),
        sisa,
        persen: Math.max(4, Math.min(100, 100 - (sisa / 90) * 100)),
    };
});

// ---------- Notifikasi ----------
const notif = computed(() => page.props.notifikasi ?? { belum: 0, daftar: [] });
const notifBuka = ref(false);
function toggleNotif() {
    notifBuka.value = !notifBuka.value;
    if (notifBuka.value && notif.value.belum) router.post(route('notifikasi.baca'), {}, { preserveScroll: true, preserveState: true, only: ['notifikasi'] });
}
const warnaNotif = { ajukan: 'bg-sky-500', setujui: 'bg-brand-600', kembalikan: 'bg-red-500', terima: 'bg-lime-500', catatan: 'bg-amber-500' };
const sejak = (t) => {
    const m = Math.round((Date.now() - new Date(t)) / 60000);
    if (m < 1) return 'baru saja';
    if (m < 60) return `${m} menit lalu`;
    if (m < 1440) return `${Math.round(m / 60)} jam lalu`;
    return new Date(t).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
};

function pilihTa(e) {
    router.post(route('ta.pilih'), { tahun_anggaran_id: e.target.value }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-brand-50/40">
        <!-- Latar gelap saat sidebar terbuka di layar kecil -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-30 bg-brand-950/40 lg:hidden" @click="sidebarOpen = false" />

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200/70 bg-white transition-transform lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex items-center gap-3 px-5 pb-4 pt-5">
                <ApplicationLogo class="h-10 w-10" />
                <div>
                    <p class="text-lg font-extrabold leading-none tracking-tight text-brand-950">SIRENA</p>
                    <p class="mt-1 text-[10px] font-bold uppercase tracking-[0.2em] text-lime-600">PPSDM Aparatur</p>
                </div>
            </div>

            <div v-if="ta.current" class="mx-4 mb-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <label class="text-[10px] font-bold uppercase tracking-[0.15em] text-slate-400">Tahun Anggaran</label>
                <select
                    :value="ta.current.id"
                    class="mt-0.5 block w-full border-0 bg-transparent p-0 pr-8 text-sm font-bold text-slate-800 focus:ring-0"
                    @change="pilihTa"
                >
                    <option v-for="t in ta.list" :key="t.id" :value="t.id">TA {{ t.tahun }}</option>
                </select>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-3">
                <div v-for="s in sections" :key="s.title">
                    <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ s.title }}</p>
                    <template v-for="item in s.items" :key="item.label">
                        <span
                            v-if="item.soon"
                            class="flex cursor-default items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-400"
                            title="Sedang dibangun"
                        >
                            <Icon :name="item.icon" class="h-5 w-5" />
                            <span class="flex-1 truncate">{{ item.label }}</span>
                            <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400">segera</span>
                        </span>
                        <Link
                            v-else
                            :href="route(item.route)"
                            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition"
                            :class="route().current(item.match) ? 'bg-brand-50 font-semibold text-brand-800 ring-1 ring-brand-100' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-800'"
                            @click="sidebarOpen = false"
                        >
                            <Icon :name="item.icon" class="h-5 w-5" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </template>
                </div>
            </nav>

            <div v-if="tenggat" class="mx-4 mb-3 rounded-xl bg-gradient-to-br from-brand-50 to-lime-50 p-4 ring-1 ring-brand-100">
                <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[0.15em] text-brand-700">
                    <Icon name="calendar" class="h-3.5 w-3.5" /> Tenggat Input RAB
                </p>
                <p class="mt-1.5 text-sm font-bold text-slate-800">{{ tenggat.tanggal }}</p>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white">
                    <div class="h-full rounded-full bg-gradient-to-r from-brand-600 to-lime-400" :style="{ width: tenggat.persen + '%' }" />
                </div>
                <p class="mt-1.5 text-[11px] text-slate-500">
                    {{ tenggat.sisa >= 0 ? `${tenggat.sisa} hari tersisa` : 'Tenggat sudah lewat' }}
                </p>
            </div>

            <div class="flex items-center gap-3 border-t border-slate-100 px-4 py-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-900 text-xs font-bold text-lime-300">{{ initials }}</div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-800">{{ user.name }}</p>
                    <p class="truncate text-xs text-slate-400">{{ user.role_label }}</p>
                </div>
                <Link :href="route('logout')" method="post" as="button" class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Keluar">
                    <Icon name="logout" class="h-5 w-5" />
                </Link>
            </div>
        </aside>

        <!-- Konten -->
        <div class="lg:pl-64">
            <header class="sticky top-0 z-20 border-b border-slate-200/70 bg-white/80 backdrop-blur">
                <div class="flex h-16 items-center gap-4 px-4 sm:px-8">
                    <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" @click="sidebarOpen = true">
                        <Icon name="menu" class="h-6 w-6" />
                    </button>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] text-slate-400">
                            SIRENA <span class="mx-1">/</span> <span class="font-medium text-brand-700">{{ title }}</span>
                        </p>
                        <p class="truncate text-base font-bold text-slate-900">{{ title }}</p>
                    </div>
                    <div class="relative">
                        <button class="relative rounded-xl border border-slate-200 bg-white p-2.5 text-slate-500 hover:text-brand-800" title="Notifikasi" @click="toggleNotif">
                            <Icon name="bell" class="h-5 w-5" />
                            <span v-if="notif.belum" class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ notif.belum > 9 ? '9+' : notif.belum }}</span>
                        </button>
                        <div v-if="notifBuka" class="fixed inset-0 z-30" @click="notifBuka = false" />
                        <div v-if="notifBuka" class="absolute right-0 z-40 mt-2 w-[22rem] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                            <p class="border-b border-slate-100 px-4 py-3 text-sm font-bold text-slate-800">Notifikasi</p>
                            <div class="max-h-[26rem] overflow-y-auto">
                                <Link v-for="n in notif.daftar" :key="n.kunci" :href="route('rab.show', n.rab_id)" class="flex gap-3 border-b border-slate-50 px-4 py-3 text-sm hover:bg-brand-50/60" :class="{ 'bg-lime-50/50': n.baru }" @click="notifBuka = false">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="warnaNotif[n.jenis] ?? 'bg-slate-300'"></span>
                                    <span class="min-w-0">
                                        <span class="block text-slate-700">{{ n.teks }}</span>
                                        <span v-if="n.kutipan" class="mt-0.5 block truncate text-xs italic text-slate-500">“{{ n.kutipan }}”</span>
                                        <span class="mt-0.5 block text-[11px] text-slate-400">{{ sejak(n.waktu) }}</span>
                                    </span>
                                </Link>
                                <p v-if="!notif.daftar.length" class="px-4 py-10 text-center text-sm text-slate-400">Belum ada notifikasi.</p>
                            </div>
                        </div>
                    </div>
                    <div class="hidden items-center gap-3 border-l border-slate-200 pl-4 sm:flex">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-900 text-xs font-bold text-lime-300">{{ initials }}</div>
                        <div class="leading-tight">
                            <p class="text-sm font-semibold text-slate-800">{{ user.name }}</p>
                            <p class="text-xs text-slate-400">{{ user.role_label }}<template v-if="user.unit"> · {{ user.unit }}</template></p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="px-4 py-8 sm:px-8">
                <Transition
                    enter-active-class="transition duration-300"
                    enter-from-class="opacity-0 -translate-y-2"
                    leave-active-class="transition duration-200"
                    leave-to-class="opacity-0"
                >
                    <div v-if="flash.success" :key="flash.success" class="mb-6 flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">
                        <Icon name="check" class="h-5 w-5 text-brand-600" /> {{ flash.success }}
                    </div>
                </Transition>
                <slot />
            </main>
        </div>
    </div>
</template>
