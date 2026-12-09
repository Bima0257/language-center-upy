<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { IconInfoCircle, IconLock } from '@tabler/icons-vue';
import OnboardingLayout from '@/Layouts/OnboardingLayout.vue';
import PasswordStrengthCheck from '@/Components/Shared/PasswordStrengthCheck.vue';

const form = useForm({
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('google.set-password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Atur Password" />

    <OnboardingLayout :show-steps="false">
        <div class="flex min-h-[calc(100dvh-4rem)] items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-[560px] rounded-2xl border border-outline-variant bg-surface-white p-6 shadow-standard sm:p-8">
                <div class="text-center">
                    <BaseIconBadge :size="64" class="mb-5">
                        <IconLock :size="30" :stroke="1.5" aria-hidden="true" />
                    </BaseIconBadge>
                    <h1 class="text-[26px] font-bold leading-[1.3] text-text-heading sm:text-[28px]">
                        Atur Password
                    </h1>
                    <p class="mt-2 text-[14px] leading-relaxed text-text-muted">
                        Akun Google Anda berhasil dibuat. Buat password untuk login manual menggunakan email.
                    </p>
                </div>

                <form class="mt-8 space-y-5" @submit.prevent="submit">
                    <div class="space-y-2">
                        <BaseFieldLabel for="password" value="Password" />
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
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Password' }}
                    </BaseButton>
                </form>

                <div class="mt-5 flex items-start gap-3 rounded-xl border border-info/25 bg-info-container px-4 py-3">
                    <IconInfoCircle :size="18" :stroke="1.75" class="mt-0.5 shrink-0 text-info" aria-hidden="true" />
                    <p class="text-[13px] leading-relaxed text-on-info-container">
                        Anda tetap bisa login menggunakan Google. Password ini digunakan untuk login manual dengan email.
                    </p>
                </div>
            </div>
        </div>
    </OnboardingLayout>
</template>
