<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { IconMail } from '@tabler/icons-vue';
import { onBeforeUnmount, onMounted } from 'vue';
import { toast } from 'vue-sonner';
import TataLetakAuth from '@/Layouts/TataLetakAuth.vue';
import { listenForPasswordResetCompleted } from '@/Composables/useResetPasswordSync';

defineProps({
    status: String,
});

const form = useForm({
    email: '',
});

let stopListening = null;
let sudahDialihkan = false;

const submit = () => {
    form.post(route('password.email'));
};

onMounted(() => {
    stopListening = listenForPasswordResetCompleted(() => {
        if (sudahDialihkan) return;

        sudahDialihkan = true;
        toast.success('Password berhasil direset. Silakan login.');
        router.visit(route('login'));
    });
});

onBeforeUnmount(() => {
    stopListening?.();
});
</script>

<template>
    <Head title="Lupa Password" />

    <TataLetakAuth>
        <div class="rounded-2xl border border-outline-variant bg-surface-white p-6 shadow-standard sm:p-8">
            <div class="text-center">
                <BaseIconBadge :size="64" class="mb-5">
                    <IconMail :size="30" :stroke="1.5" aria-hidden="true" />
                </BaseIconBadge>
                <h1 class="text-[26px] font-bold leading-[1.3] text-text-heading sm:text-[28px]">
                    Lupa Password
                </h1>
                <p class="mt-2 text-[14px] leading-relaxed text-text-muted">
                    Masukkan email Anda dan kami akan mengirimkan tautan untuk mengatur ulang password.
                </p>
            </div>

            <div
                v-if="status"
                class="mt-4 rounded-xl bg-success-container px-4 py-3 text-[14px] leading-relaxed text-on-success-container"
            >
                {{ status }}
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
                        autofocus
                        autocomplete="username"
                        placeholder="nama@email.com"
                        :aria-invalid="Boolean(form.errors.email)"
                    />
                    <BaseInputError :message="form.errors.email" />
                </div>

                <BaseButton
                    type="submit"
                    size="lg"
                    shape="pill"
                    :disabled="form.processing"
                    class="w-full"
                >
                    {{ form.processing ? 'Mengirim...' : 'Kirim Tautan Reset Password' }}
                </BaseButton>
            </form>
        </div>
    </TataLetakAuth>
</template>
