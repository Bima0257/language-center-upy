<script setup>
import PasswordStrengthCheck from '@/Components/Shared/PasswordStrengthCheck.vue';
import { useForm } from '@inertiajs/vue3';
import { IconCircleCheck } from '@tabler/icons-vue';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);
const currentPasswordReadonly = ref(true);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <form class="space-y-4" autocomplete="off" @submit.prevent="updatePassword">
        <BaseFormGrid>
            <div class="sm:col-span-2">
                <BaseFieldLabel for="current_password" value="Password Lama" />
                <p class="mb-2 text-label-md text-text-muted">
                    Masukkan password lama untuk memverifikasi perubahan.
                </p>

                <BaseInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    password-toggle
                    autocomplete="current-password"
                    data-lpignore="true"
                    data-1p-ignore
                    data-bwignore
                    data-form-type="other"
                    autocapitalize="off"
                    spellcheck="false"
                    :readonly="currentPasswordReadonly"
                    required
                    @focus="currentPasswordReadonly = false"
                />

                <BaseInputError
                    :message="form.errors.current_password"
                    class="mt-2"
                />
            </div>

            <div>
                <BaseFieldLabel for="password" value="Password Baru" />

                <BaseInput
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    password-toggle
                    placeholder="Min. 8 karakter, huruf besar & kecil, angka, simbol"
                    autocomplete="new-password"
                    required
                />

                <PasswordStrengthCheck :password="form.password" />
                <BaseInputError :message="form.errors.password" class="mt-2" />
            </div>

            <div>
                <BaseFieldLabel
                    for="password_confirmation"
                    value="Konfirmasi Password"
                />

                <BaseInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    password-toggle
                    autocomplete="new-password"
                    required
                />

                <BaseInputError
                    :message="form.errors.password_confirmation"
                    class="mt-2"
                />
            </div>
        </BaseFormGrid>

        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-4">
            <BaseButton
                type="submit"
                size="sm"
                class="min-h-11 w-full sm:min-h-0 sm:w-auto"
                :disabled="form.processing"
            >
                {{ form.processing ? 'Menyimpan...' : 'Simpan Kata Sandi' }}
            </BaseButton>

            <p
                v-if="form.recentlySuccessful"
                class="inline-flex items-center gap-1.5 break-words text-label-md font-medium text-success"
                role="status"
            >
                <IconCircleCheck :size="16" />
                Kata sandi berhasil diperbarui.
            </p>
        </div>
    </form>
</template>
