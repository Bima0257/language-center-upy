<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { IconInfoCircle, IconMail } from '@tabler/icons-vue';
import OnboardingLayout from '@/Layouts/OnboardingLayout.vue';

const props = defineProps({
    status: { type: String, default: '' },
    sisaDetik: { type: Number, default: 0 },
    bisaKirimUlang: { type: Boolean, default: false },
});

const page = usePage();
const formVerifikasi = useForm({ kode: '' });
const formKirimUlang = useForm({});
const sisaDetikLokal = ref(Math.max(0, Number(props.sisaDetik) || 0));
let timerCountdown = null;
let batasWaktu = 0;

const emailPengguna = computed(() => page.props.auth?.user?.email || 'alamat email Anda');

const kode = computed({
    get: () => formVerifikasi.kode,
    set: (nilai) => {
        formVerifikasi.kode = String(nilai ?? '').replace(/\D/g, '').slice(0, 6);
    },
});

const formatCountdown = computed(() => {
    const menit = String(Math.floor(sisaDetikLokal.value / 60)).padStart(2, '0');
    const detik = String(sisaDetikLokal.value % 60).padStart(2, '0');

    return `${menit}:${detik}`;
});

const kodeKedaluwarsa = computed(() => sisaDetikLokal.value === 0);
const bisaVerifikasi = computed(() => (
    !kodeKedaluwarsa.value
    && formVerifikasi.kode.length === 6
    && !formVerifikasi.processing
));
const bisaKirimUlangSekarang = computed(() => sisaDetikLokal.value === 0 && !formKirimUlang.processing);
const kodeBaruTerkirim = computed(() => props.status === 'verification-code-sent');

function hentikanCountdown() {
    if (timerCountdown === null) return;

    window.clearInterval(timerCountdown);
    timerCountdown = null;
}

function perbaruiCountdown() {
    sisaDetikLokal.value = Math.max(0, Math.ceil((batasWaktu - Date.now()) / 1000));

    if (sisaDetikLokal.value === 0) {
        hentikanCountdown();
    }
}

function mulaiCountdown(detik) {
    hentikanCountdown();

    sisaDetikLokal.value = Math.max(0, Number(detik) || 0);

    if (sisaDetikLokal.value === 0) return;

    batasWaktu = Date.now() + sisaDetikLokal.value * 1000;
    timerCountdown = window.setInterval(perbaruiCountdown, 250);
}

function submitVerifikasi() {
    if (!bisaVerifikasi.value) return;

    formVerifikasi.post(route('verification.code.verify'), {
        preserveScroll: true,
        replace: true,
        onSuccess: () => formVerifikasi.reset('kode'),
    });
}

function submitKirimUlang() {
    if (!bisaKirimUlangSekarang.value) return;

    formKirimUlang.post(route('verification.code.send'), {
        preserveScroll: true,
        onSuccess: () => {
            formVerifikasi.reset('kode');
            formVerifikasi.clearErrors();
        },
    });
}

watch(() => props.sisaDetik, (nilai) => mulaiCountdown(nilai), { immediate: true });

onBeforeUnmount(hentikanCountdown);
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
                        Masukkan kode OTP 6 digit yang dikirim ke email Anda untuk melanjutkan ke tahap berikutnya.
                    </p>
                </div>

                <div class="mt-6 flex items-start gap-4 rounded-xl bg-surface-container-low p-4">
                    <BaseIconBadge :size="44">
                        <IconMail :size="21" :stroke="1.5" aria-hidden="true" />
                    </BaseIconBadge>
                    <div class="min-w-0">
                        <p class="text-label-md font-semibold text-text-heading">Cek Email Anda</p>
                        <p class="mt-1 break-words text-[14px] leading-relaxed text-text-muted">
                            Kode verifikasi telah dikirim ke <strong class="font-semibold text-text-body">{{ emailPengguna }}</strong>.
                        </p>
                    </div>
                </div>

                <div
                    v-if="kodeBaruTerkirim"
                    class="mt-4 rounded-xl bg-success-container px-4 py-3 text-[14px] leading-relaxed text-on-success-container"
                    role="status"
                >
                    Kode verifikasi baru telah dikirim ke email Anda.
                </div>

                <div
                    v-if="kodeKedaluwarsa"
                    class="mt-4 flex items-start gap-3 rounded-xl border border-warning/25 bg-warning-container px-4 py-3"
                >
                    <IconInfoCircle :size="18" :stroke="1.75" class="mt-0.5 shrink-0 text-warning" aria-hidden="true" />
                    <p class="text-[13px] leading-relaxed text-on-warning-container">
                        Kode OTP sudah kedaluwarsa atau belum aktif. Klik <strong>Kirim Ulang Kode</strong> untuk mendapatkan kode baru.
                    </p>
                </div>

                <div class="mt-4 flex items-start gap-3 rounded-xl border border-info/25 bg-info-container px-4 py-3">
                    <IconInfoCircle :size="18" :stroke="1.75" class="mt-0.5 shrink-0 text-info" aria-hidden="true" />
                    <p class="text-[13px] leading-relaxed text-on-info-container">
                        Kode OTP berlaku selama 1 menit. Tidak menemukan email? Periksa folder spam atau promosi.
                    </p>
                </div>

                <form class="mt-6" @submit.prevent="submitVerifikasi">
                    <div>
                        <BaseFieldLabel for="kode-otp" value="Kode OTP" required />
                        <BaseInput
                            id="kode-otp"
                            v-model="kode"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            pattern="[0-9]*"
                            maxlength="6"
                            placeholder="000000"
                            autofocus
                            required
                            :aria-invalid="formVerifikasi.errors.kode ? 'true' : undefined"
                            class="text-center text-[24px] font-bold tracking-[0.35em]"
                        />
                        <BaseInputError :message="formVerifikasi.errors.kode" />
                    </div>

                    <p class="mt-3 text-center text-[13px] leading-relaxed text-text-muted">
                        <template v-if="!kodeKedaluwarsa">
                            Kode berlaku selama <strong class="font-semibold text-text-heading">{{ formatCountdown }}</strong>
                        </template>
                        <template v-else>
                            Kode OTP sudah kedaluwarsa.
                        </template>
                    </p>

                    <BaseButton
                        type="submit"
                        size="lg"
                        shape="pill"
                        :disabled="!bisaVerifikasi"
                        class="mt-5 w-full"
                    >
                        {{ formVerifikasi.processing ? 'Memverifikasi...' : 'Verifikasi Email' }}
                    </BaseButton>
                </form>

                <div class="mt-6 border-t border-outline-variant pt-4">
                    <form @submit.prevent="submitKirimUlang">
                        <BaseButton
                            type="submit"
                            variant="secondary"
                            size="md"
                            shape="pill"
                            :disabled="!bisaKirimUlangSekarang"
                            class="w-full"
                        >
                            <template v-if="formKirimUlang.processing">
                                Mengirim...
                            </template>
                            <template v-else-if="bisaKirimUlangSekarang">
                                Kirim Ulang Kode
                            </template>
                            <template v-else>
                                Kirim Ulang Kode ({{ formatCountdown }})
                            </template>
                        </BaseButton>
                    </form>
                    <p class="mt-2 text-center text-[12px] leading-relaxed text-text-muted">
                        Tombol kirim ulang aktif setelah countdown selesai.
                    </p>
                </div>
            </div>
        </div>
    </OnboardingLayout>
</template>
