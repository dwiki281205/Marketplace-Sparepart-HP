<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    location: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Daftar Akun - RePart" />

        <div class="mb-6">
            <h1 class="text-xl font-black text-white">Daftar Akun RePart</h1>
            <p class="mt-1 text-xs text-slate-400">
                Buat akun gratis untuk jual atau beli suku cadang HP secara COD.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <InputLabel for="name" value="Nama Lengkap" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1.5 block w-full text-sm"
                    v-model="form.name"
                    placeholder="Nama lengkap atau nama toko"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-1.5" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1.5 block w-full text-sm"
                    v-model="form.email"
                    placeholder="nama@email.com"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <InputLabel for="location" value="Lokasi Area" />
                    <span class="text-[11px] text-slate-400">Opsional</span>
                </div>

                <TextInput
                    id="location"
                    type="text"
                    class="mt-1.5 block w-full text-sm"
                    v-model="form.location"
                    placeholder="Contoh: Padang Timur / Kec. Kuranji"
                    autocomplete="address-level2"
                />

                <InputError class="mt-1.5" :message="form.errors.location" />
            </div>

            <div>
                <InputLabel for="password" value="Kata Sandi" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-1.5 block w-full text-sm"
                    v-model="form.password"
                    placeholder="Minimal 8 karakter"
                    required
                    autocomplete="new-password"
                />

                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" value="Konfirmasi Kata Sandi" />

                <TextInput
                    id="password_confirmation"
                    type="password"
                    class="mt-1.5 block w-full text-sm"
                    v-model="form.password_confirmation"
                    placeholder="Ulangi kata sandi"
                    required
                    autocomplete="new-password"
                />

                <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
            </div>

            <div class="pt-1">
                <PrimaryButton
                    class="w-full"
                    :class="{ 'opacity-60 cursor-not-allowed': form.processing }"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Mendaftarkan...' : 'Daftar Akun' }}
                </PrimaryButton>
            </div>
        </form>

        <div class="mt-6 border-t border-slate-700/70 pt-5 text-center text-sm text-slate-400">
            Sudah punya akun?
            <Link
                :href="route('login')"
                class="font-bold text-indigo-400 transition-colors hover:text-indigo-300 hover:underline"
            >
                Masuk di sini
            </Link>
        </div>
    </GuestLayout>
</template>
