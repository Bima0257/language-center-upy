<script setup>
import { computed, ref } from 'vue';
import {
    IconAlertTriangle,
    IconCamera,
    IconInfoCircle,
    IconLoader2,
    IconQrcode,
    IconUpload,
} from '@tabler/icons-vue';
import {
    QrcodeCapture,
    QrcodeStream,
    setZXingModuleOverrides,
} from 'vue-qrcode-reader';
import wasmUrl from 'zxing-wasm/reader/zxing_reader.wasm?url';
import BaseButton from '@/Components/Base/BaseButton.vue';

// Versi zxing-wasm harus sama dengan yang dibundel vue-qrcode-reader (5.7.3).
setZXingModuleOverrides({
    locateFile: (path) => (path.endsWith('.wasm') ? wasmUrl : path),
});

const props = defineProps({
    compact: { type: Boolean, default: false },
    bisaCekManual: { type: Boolean, default: true },
    autoStart: { type: Boolean, default: true },
});

const emit = defineEmits(['terdeteksi']);

const POLA_TOKEN = /^[A-Za-z0-9]{64}$/;
const POLA_PATH = /\/verifikasi-sertifikat\/([A-Za-z0-9]{64})\/?$/;

const inputUnggah = ref(null);
const kameraKey = ref(0);
const kameraAktif = ref(props.autoStart);
const kameraSiap = ref(false);
const memproses = ref(false);
const errorKamera = ref('');
const pesanQr = ref('');

const infoKamera = computed(() => (
    props.bisaCekManual
        ? 'Kamera tidak dapat digunakan? Unggah gambar QR pada sertifikat atau gunakan Cek Manual.'
        : 'Kamera tidak dapat digunakan? Unggah gambar QR pada sertifikat.'
));

function tokenDariQr(nilai) {
    const teks = String(nilai ?? '').trim();

    if (teks === '') {
        return null;
    }

    if (POLA_TOKEN.test(teks)) {
        return teks;
    }

    try {
        const tujuan = new URL(teks, window.location.origin);
        const cocok = tujuan.pathname.match(POLA_PATH);

        return cocok?.[1] ?? null;
    } catch {
        return null;
    }
}

function tanganiDeteksi(kode) {
    if (memproses.value) {
        return;
    }

    const token = (kode ?? [])
        .map((item) => tokenDariQr(item?.rawValue))
        .find((nilai) => nilai !== null);

    if (token === undefined) {
        pesanQr.value = kode?.length
            ? 'QR bukan QR verifikasi sertifikat.'
            : 'QR tidak terbaca. Coba gunakan gambar yang lebih jelas.';

        return;
    }

    pesanQr.value = '';
    memproses.value = true;
    emit('terdeteksi', token);
}

function tanganiKameraSiap() {
    kameraSiap.value = true;
    errorKamera.value = '';
}

function tanganiErrorKamera(error) {
    kameraSiap.value = false;
    errorKamera.value = pesanUntukErrorKamera(error);
}

function pesanUntukErrorKamera(error) {
    if (error?.name === 'NotAllowedError') {
        return 'Izinkan akses kamera untuk memindai QR.';
    }

    return props.bisaCekManual
        ? 'Kamera tidak tersedia. Gunakan gambar QR atau Cek Manual.'
        : 'Kamera tidak tersedia. Gunakan gambar QR.';
}

function cobaKameraLagi() {
    errorKamera.value = '';
    pesanQr.value = '';
    kameraSiap.value = false;
    memproses.value = false;
    kameraKey.value += 1;
}

function bukaKamera() {
    errorKamera.value = '';
    pesanQr.value = '';
    kameraSiap.value = false;
    kameraAktif.value = true;
}

function bukaUnggah() {
    inputUnggah.value?.$el?.click();
}
</script>

<template>
    <div :class="props.compact ? 'space-y-3' : 'space-y-4'">
        <div
            :class="
                props.compact
                    ? 'relative aspect-video max-h-[300px] w-full overflow-hidden rounded-lg border border-outline-variant/40 bg-black'
                    : 'relative aspect-square w-full overflow-hidden rounded-2xl border border-outline-variant/40 bg-black'
            "
        >
            <template v-if="kameraAktif">
                <QrcodeStream
                    :key="kameraKey"
                    :paused="memproses"
                    class="h-full w-full"
                    aria-label="Pemindai QR sertifikat"
                    @camera-on="tanganiKameraSiap"
                    @error="tanganiErrorKamera"
                    @detect="tanganiDeteksi"
                >
                    <div
                        class="pointer-events-none absolute inset-0 flex items-center justify-center"
                        :class="props.compact ? '' : 'p-10'"
                    >
                        <div
                            :class="
                                props.compact
                                    ? 'aspect-square h-[75%] max-h-52 rounded-xl border-2 border-white/80 shadow-[0_0_0_9999px_rgba(0,0,0,0.35)]'
                                    : 'aspect-square w-full max-w-64 rounded-2xl border-2 border-white/80 shadow-[0_0_0_9999px_rgba(0,0,0,0.35)]'
                            "
                        />
                    </div>
                </QrcodeStream>

                <div
                    v-if="!kameraSiap && !errorKamera && !memproses"
                    class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-black/60 px-6 text-center text-white"
                    role="status"
                >
                    <IconLoader2 :size="28" class="animate-spin" />
                    <p class="text-label-md">Menyiapkan kamera...</p>
                </div>

                <div
                    v-if="errorKamera"
                    class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-black/80 px-6 text-center text-white"
                    role="alert"
                >
                    <IconQrcode :size="32" />
                    <p class="text-label-md leading-snug">
                        {{ errorKamera }}
                    </p>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        shape="rounded"
                        type="button"
                        @click="cobaKameraLagi"
                    >
                        Coba Lagi
                    </BaseButton>
                </div>

                <div
                    v-if="memproses"
                    class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-black/80 px-6 text-center text-white"
                    role="status"
                >
                    <IconLoader2 :size="28" class="animate-spin" />
                    <p class="text-label-md">Sedang memeriksa sertifikat...</p>
                </div>
            </template>

            <div
                v-else
                class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-black/70 px-6 text-center text-white"
            >
                <IconCamera :size="34" class="text-white/70" aria-hidden="true" />
                <p class="text-label-md text-white/80">Kamera belum aktif.</p>
                <BaseButton
                    variant="secondary"
                    size="sm"
                    shape="rounded"
                    type="button"
                    @click="bukaKamera"
                >
                    <IconCamera :size="16" />
                    Buka Kamera
                </BaseButton>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <BaseButton
                variant="secondary"
                size="sm"
                shape="rounded"
                type="button"
                @click="bukaUnggah"
            >
                <IconUpload :size="16" />
                Unggah Gambar QR
            </BaseButton>
            <QrcodeCapture
                ref="inputUnggah"
                class="sr-only"
                aria-label="Unggah gambar QR sertifikat"
                :capture="null"
                @detect="tanganiDeteksi"
            />
        </div>

        <div
            v-if="pesanQr"
            class="flex items-start gap-2 rounded-lg bg-error-container px-3 py-2.5 text-on-error-container"
            role="alert"
        >
            <IconAlertTriangle
                :size="17"
                class="mt-0.5 shrink-0"
                aria-hidden="true"
            />
            <p class="text-[13px] leading-relaxed">{{ pesanQr }}</p>
        </div>

        <div
            v-else
            class="flex items-start gap-2 rounded-lg bg-surface-container-low px-3 py-2.5 text-text-muted"
        >
            <IconInfoCircle
                :size="17"
                class="mt-0.5 shrink-0"
                aria-hidden="true"
            />
            <p class="text-[13px] leading-relaxed">{{ infoKamera }}</p>
        </div>
    </div>
</template>
