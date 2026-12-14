<script setup>
import { computed } from 'vue';

// Isian rupiah: titik ribuan tampil otomatis, nilai yang disimpan hanya angka.
// Mengetik "50.000" atau "50000" sama-sama menjadi 50000.
const model = defineModel({ type: [Number, String], default: '' });

const tampil = computed(() => {
    const n = String(model.value ?? '').replace(/\D/g, '');
    return n === '' ? '' : Number(n).toLocaleString('id-ID');
});

function ketik(e) {
    const n = e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
    model.value = n === '' ? '' : Number(n);
    e.target.value = n === '' ? '' : Number(n).toLocaleString('id-ID');
}
</script>

<template>
    <input type="text" inputmode="numeric" autocomplete="off" class="input text-right tabular-nums" :value="tampil" @input="ketik" />
</template>
