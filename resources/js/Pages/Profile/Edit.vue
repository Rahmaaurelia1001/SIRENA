<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps({
    mustVerifyEmail: Boolean,
    status: String,
});
</script>

<template>
    <AuthenticatedLayout title="Profil & Kata Sandi">
        <PageHeader eyebrow="Akun" title="Profil & Kata Sandi" subtitle="Kelola data diri dan keamanan akun Anda." />

        <div class="grid gap-6 xl:grid-cols-2">
            <div class="card p-6 sm:p-8">
                <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" />
            </div>
            <div class="card p-6 sm:p-8">
                <UpdatePasswordForm />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
