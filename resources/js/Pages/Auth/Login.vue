<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import Icon from '@/Components/Icon.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({ email: '', password: '', remember: false });
const lihat = ref(false);

const submit = () => {
    form.post(route('login'), { onFinish: () => form.reset('password') });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk" />

        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-brand-600">Selamat datang kembali</p>
        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">Masuk ke SIRENA</h2>
        <p class="mt-2 text-sm text-slate-500">Gunakan email atau NIP yang terdaftar untuk melanjutkan.</p>

        <div v-if="status" class="mt-6 rounded-lg bg-brand-50 px-4 py-3 text-sm font-medium text-brand-700">{{ status }}</div>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email atau NIP" />
                <TextInput id="email" v-model="form.email" type="text" class="py-3" required autofocus autocomplete="username" placeholder="nama@ppsdmap.go.id" />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <InputLabel for="password" value="Kata sandi" />
                    <Link v-if="canResetPassword" :href="route('password.request')" class="mb-1.5 text-xs font-semibold text-brand-700 hover:underline">Lupa kata sandi?</Link>
                </div>
                <div class="relative">
                    <TextInput id="password" v-model="form.password" :type="lihat ? 'text' : 'password'" class="py-3 pr-11" required autocomplete="current-password" />
                    <button type="button" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-brand-700" :title="lihat ? 'Sembunyikan' : 'Tampilkan'" @click="lihat = !lihat">
                        <Icon :name="lihat ? 'eyeOff' : 'eye'" class="h-5 w-5" />
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <label class="flex items-center gap-2">
                <Checkbox v-model:checked="form.remember" name="remember" />
                <span class="text-sm text-slate-600">Ingat saya</span>
            </label>

            <button class="btn-primary w-full py-3" :disabled="form.processing">
                Masuk <Icon name="arrowRight" class="h-4 w-4" />
            </button>
        </form>
    </GuestLayout>
</template>
