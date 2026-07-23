<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ShieldAlert, User, Lock, ArrowRight, ShieldCheck, HatGlasses } from '@lucide/vue';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const fastLogin = (role) => {
    if (role === 'admin') {
        form.email = 'admin@evakuasi.id';
        form.password = 'password';
    } else {
        form.email = 'petugas@evakuasi.id';
        form.password = 'password';
    }
    submit();
};
</script>

<template>
    <div class="flex min-h-screen bg-slate-50 items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
        <Head title="Masuk ke Sistem" />

        <div class="w-full max-w-lg space-y-8">
            <!-- Brand & Heading -->
            <div class="text-center">
                <div class="inline-flex h-24 w-24 items-center justify-center rounded-3xl overflow-hidden shadow-md border border-slate-150 mb-4 bg-white">
                    <img src="/images/logo.jpg" alt="SPK Evakuasi Logo" class="h-full w-full object-cover" />
                </div>
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">
                    SPK Prioritas Evakuasi
                </h2>
                <p class="mt-2 text-sm text-slate-500 max-w-md mx-auto">
                    Sistem Pendukung Keputusan Penentuan Prioritas Evakuasi Korban Bencana menggunakan Metode AHP - TOPSIS
                </p>
            </div>

            <!-- Login Card -->
            <div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-100">
                <div v-if="status" class="mb-4 text-sm font-medium text-emerald-600 bg-emerald-50 p-3 rounded-lg border border-emerald-100">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <div>
                        <InputLabel for="email" value="Alamat Email" class="text-slate-700 font-medium" />
                        <div class="mt-1 relative rounded-md shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <User class="h-5 w-5" />
                            </div>
                            <TextInput
                                id="email"
                                type="email"
                                class="pl-10 block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm"
                                v-model="form.email"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="nama@email.com"
                            />
                        </div>
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div>
                        <InputLabel for="password" value="Kata Sandi" class="text-slate-700 font-medium" />
                        <div class="mt-1 relative rounded-md shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <Lock class="h-5 w-5" />
                            </div>
                            <TextInput
                                id="password"
                                type="password"
                                class="pl-10 block w-full border-slate-200 focus:border-blue-500 focus:ring-blue-500 rounded-lg shadow-sm"
                                v-model="form.password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                            />
                        </div>
                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center cursor-pointer">
                            <Checkbox name="remember" v-model:checked="form.remember" class="text-blue-600 border-slate-300 rounded focus:ring-blue-500" />
                            <span class="ms-2 text-sm text-slate-500 select-none">Ingat saya</span>
                        </label>
                    </div>

                    <div>
                        <button
                            type="submit"
                            :class="{ 'opacity-50 cursor-not-allowed': form.processing }"
                            :disabled="form.processing"
                            class="group relative w-full flex justify-center py-3 px-4 border border-transparent text-sm font-semibold rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out shadow-sm"
                        >
                            Masuk Ke Akun
                            <ArrowRight class="absolute right-4 h-5 w-5 text-blue-200 group-hover:text-white transition-colors duration-150" />
                        </button>
                    </div>
                </form>

                <!-- Divider -->
                <div class="relative my-8">
                    <div class="absolute inset-0 flex items-center" aria-hidden="true">
                        <div class="w-full border-t border-slate-100"></div>
                    </div>
                    <div class="relative flex justify-center text-xs uppercase">
                        <span class="bg-white px-3 text-slate-400 font-medium tracking-wider">Akses Uji Coba Cepat</span>
                    </div>
                </div>

                <!-- Quick Login Buttons -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button
                        type="button"
                        @click="fastLogin('admin')"
                        class="flex items-center justify-between p-3 border border-slate-200 rounded-xl hover:border-blue-500 hover:bg-blue-50/20 text-left transition duration-150 group"
                    >
                        <div>
                            <p class="text-xs text-slate-400 font-semibold uppercase">Peran</p>
                            <p class="text-sm font-bold text-slate-700 group-hover:text-blue-700">Administrator</p>
                        </div>
                        <div class="h-8 w-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center group-hover:bg-blue-100">
                            <ShieldCheck class="h-5 w-5" />
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="fastLogin('petugas')"
                        class="flex items-center justify-between p-3 border border-slate-200 rounded-xl hover:border-emerald-500 hover:bg-emerald-50/20 text-left transition duration-150 group"
                    >
                        <div>
                            <p class="text-xs text-slate-400 font-semibold uppercase">Peran</p>
                            <p class="text-sm font-bold text-slate-700 group-hover:text-emerald-700">Petugas Evakuasi</p>
                        </div>
                        <div class="h-8 w-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-100">
                            <HatGlasses class="h-5 w-5" />
                        </div>
                    </button>
                </div>
            </div>

            <!-- Footer -->
            <p class="text-center text-xs text-slate-400">
                Sistem Pendukung Keputusan Evakuasi Korban &copy; 2026. All rights reserved.
            </p>
        </div>
    </div>
</template>
