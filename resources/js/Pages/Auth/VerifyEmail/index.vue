<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { IconInfoCircle, IconMail } from '@tabler/icons-vue';
import OnboardingLayout from '@/Layouts/OnboardingLayout.vue';
import { listenForEmailVerified } from '@/Composables/useEmailVerificationSync';

const props = defineProps({
    status: { type: String },
});

const page = usePage();
const form = useForm({});
let verificationStatusInterval = null;
let checkingVerificationStatus = false;
let hasRedirected = false;
let stopEmailVerificationSync = null;

const emailPengguna = computed(() => page.props.auth?.user?.email || 'alamat email Anda');

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);

function stopVerificationStatusPolling() {
    if (verificationStatusInterval === null) return;

    window.clearInterval(verificationStatusInterval);
    verificationStatusInterval = null;
}

function arahkanKeVerifikasiIdentitas() {
    if (hasRedirected) return;

    hasRedirected = true;
    stopVerificationStatusPolling();
    router.visit(route('onboarding.verify-identity'));
}

async function checkVerificationStatus() {
    if (checkingVerificationStatus || hasRedirected || document.hidden) return;

    checkingVerificationStatus = true;

    try {
        const response = await fetch(route('verification.status'), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) return;

        const result = await response.json();

        if (!result.verified) return;

        arahkanKeVerifikasiIdentitas();
    } catch {
        // Status akan dicoba lagi pada interval berikutnya.
    } finally {
        checkingVerificationStatus = false;
    }
}

function checkWhenVisible() {
    if (!document.hidden) {
        checkVerificationStatus();
    }
}

onMounted(() => {
    verificationStatusInterval = window.setInterval(checkVerificationStatus, 5000);
    stopEmailVerificationSync = listenForEmailVerified(arahkanKeVerifikasiIdentitas);
    window.addEventListener('focus', checkVerificationStatus);
    document.addEventListener('visibilitychange', checkWhenVisible);
});

onBeforeUnmount(() => {
    stopVerificationStatusPolling();
    stopEmailVerificationSync?.();
    window.removeEventListener('focus', checkVerificationStatus);
    document.removeEventListener('visibilitychange', checkWhenVisible);
});
</script>

<template>
    <Head title="Verifikasi Email" />

    <OnboardingLayout :current-step="1">
        <div class="flex min-h-[calc(100dvh-4rem)] items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-[560px] rounded-2xl border border-outline-variant bg-surface-white p-6 shadow-standard sm:p-8">
                <div class="text-center">
                    <BaseIconBadge :size="64" class="mb-5">
                        <IconMail :size="30" :stroke="1.5" aria-hidden="true" />
                    </BaseIconBadge>
                    <h1 class="text-[26px] font-bold leading-[1.3] text-text-heading sm:text-[28px]">
                        Verifikasi Email Anda
                    </h1>
                    <p class="mt-2 text-[14px] leading-relaxed text-text-muted">
                        Terima kasih sudah mendaftar. Verifikasi email Anda untuk melanjutkan ke tahap berikutnya.
                    </p>
                </div>

                <div class="mt-6 flex items-start gap-4 rounded-xl bg-surface-container-low p-4">
                    <BaseIconBadge :size="44">
                        <IconMail :size="21" :stroke="1.5" aria-hidden="true" />
                    </BaseIconBadge>
                    <div class="min-w-0">
                        <p class="text-label-md font-semibold text-text-heading">Cek Email Anda</p>
                        <p class="mt-1 break-words text-[14px] leading-relaxed text-text-muted">
                            Tautan verifikasi telah dikirim ke <strong class="font-semibold text-text-body">{{ emailPengguna }}</strong>.
                        </p>
                    </div>
                </div>

                <div
                    v-if="verificationLinkSent"
                    class="mt-4 rounded-xl bg-success-container px-4 py-3 text-[14px] leading-relaxed text-on-success-container"
                >
                    Tautan verifikasi baru telah dikirim ke email Anda.
                </div>

                <div class="mt-4 flex items-start gap-3 rounded-xl border border-info/25 bg-info-container px-4 py-3">
                    <IconInfoCircle :size="18" :stroke="1.75" class="mt-0.5 shrink-0 text-info" aria-hidden="true" />
                    <p class="text-[13px] leading-relaxed text-on-info-container">
                        Tidak menemukan email? Periksa folder spam atau promosi. Tautan verifikasi berlaku selama 24 jam.
                    </p>
                </div>

                <p class="mt-4 text-center text-[13px] leading-relaxed text-text-muted">
                    Halaman ini otomatis beralih ke tahap verifikasi identitas setelah email terverifikasi.
                </p>

                <form class="mt-6" @submit.prevent="submit">
                    <BaseButton
                        type="submit"
                        size="lg"
                        shape="pill"
                        :disabled="form.processing"
                        class="w-full"
                    >
                        {{ form.processing ? 'Mengirim...' : 'Kirim Ulang Email Verifikasi' }}
                    </BaseButton>
                </form>
            </div>
        </div>
    </OnboardingLayout>
</template>
