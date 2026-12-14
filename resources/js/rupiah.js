export const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
export const angka = (n) => Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

export const statusWarna = {
    draft: 'bg-slate-100 text-slate-600',
    diajukan: 'bg-sky-50 text-sky-700',
    dikembalikan: 'bg-red-50 text-red-600',
    disetujui: 'bg-lime-100 text-lime-800',
    diterima: 'bg-brand-900 text-lime-300',
};

// Rumus yang sama dengan App\Services\RabCalculator, hanya untuk pratinjau saat mengetik.
export function hitungVolume(f) {
    const isi = f.filter((v) => v !== null && v !== '' && !isNaN(v));
    return isi.length ? Math.round(isi.reduce((a, b) => a * Number(b), 1) * 100) / 100 : 0;
}
export function hitungJumlah(volume, harga) {
    return Math.floor(Math.round(volume * Number(harga || 0)) / 1000) * 1000;
}
