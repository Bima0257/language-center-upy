<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { IconLock, IconMail } from '@tabler/icons-vue';
import TataLetakAuth from '@/Layouts/TataLetakAuth.vue';
import PasswordStrengthCheck from '@/Components/Shared/PasswordStrengthCheck.vue';

const props = defineProps({
    email: {
        type: String,
        default: '',
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Reset Password" />

    <TataLetakAuth>
        <div class="rounded-2xl border border-outline-variant bg-surface-white p-6 shadow-standard sm:p-8">
            <div class="text-center">
                <BaseIconBadge :size="64" class="mb-5">
                    <IconLock :size="30" :stroke="1.5" aria-hidden="true" />
                </BaseIconBadge>
                <h1 class="text-[26px] font-bold leading-[1.3] text-text-heading sm:text-[28px]">
                    Reset Password
                </h1>
                <p class="mt-2 text-[14px] leading-relaxed text-text-muted">
                    Masukkan password baru untuk akun Anda.
                </p>
            </div>

            <form class="mt-6 space-y-5" @submit.prevent="submit">
                <div class="space-y-2">
                    <BaseFieldLabel for="email" value="Email" />
                    <BaseInput
                        id="email"
                        v-model="form.email"
                        type="email"
                        :leading-icon="IconMail"
                        required
                        autocomplete="username"
                        placeholder="nama@email.com"
                        :aria-invalid="Boolean(form.errors.email)"
                    />
                    <BaseInputError :message="form.errors.email" />
                </div>

                <div class="space-y-2">
                    <BaseFieldLabel for="password" value="Password Baru" />
                    <BaseInput
                        id="password"
                        v-model="form.password"
                        type="password"
                        :leading-icon="IconLock"
                        password-toggle
                        required
                        autofocus
                        autocomplete="new-password"
                        placeholder="Min. 8 karakter, huruf besar & kecil, angka, simbol"
                        :aria-invalid="Boolean(form.errors.password)"
                    />
                    <PasswordStrengthCheck :password="form.password" />
                    <BaseInputError :message="form.errors.password" />
                </div>

                <div class="space-y-2">
                    <BaseFieldLabel for="password_confirmation" value="Konfirmasi Password" />
                    <BaseInput
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        :leading-icon="IconLock"
                        password-toggle
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi password"
                        :aria-invalid="Boolean(form.errors.password_confirmation)"
                    />
                    <BaseInputError :message="form.errors.password_confirmation" />
                </div>

                <BaseButton
                    type="submit"
                    size="lg"
                    shape="pill"
                    :disabled="form.processing"
                    class="w-full"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Reset Password' }}
                </BaseButton>
            </form>
        </div>
    </TataLetakAuth>
</template>
