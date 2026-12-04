<script setup>
import { ref } from 'vue';
import { IconAlertTriangle, IconCamera, IconLoader2, IconRefresh } from '@tabler/icons-vue';

defineProps({
    cameraOk: { type: Boolean, default: false },
    cameraChecking: { type: Boolean, default: false },
    cameraError: { type: String, default: '' },
    photoPreview: { type: String, default: null },
});

const emit = defineEmits(['check', 'capture', 'retake']);
const videoRef = ref(null);
const canvasRef = ref(null);

function attachStream(stream) {
    if (!videoRef.value) return;

    videoRef.value.srcObject = stream;
    videoRef.value.play().catch(() => {});
}

const MAX_DIMENSION = 1920;
const MAX_BYTES = 2 * 1024 * 1024;

function captureFrame() {
    const video = videoRef.value;
    const canvas = canvasRef.value;
    if (!video || !canvas) return Promise.resolve(null);

    const sourceWidth = video.videoWidth;
    const sourceHeight = video.videoHeight;
    const longest = Math.max(sourceWidth, sourceHeight) || 1;
    const scale = longest > MAX_DIMENSION ? MAX_DIMENSION / longest : 1;

    canvas.width = Math.max(1, Math.round(sourceWidth * scale));
    canvas.height = Math.max(1, Math.round(sourceHeight * scale));

    const context = canvas.getContext('2d');
    if (!context) return Promise.resolve(null);

    context.drawImage(video, 0, 0, canvas.width, canvas.height);

    const encode = (quality) =>
        new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

    return (async () => {
        for (const quality of [0.8, 0.65, 0.5, 0.4]) {
            const blob = await encode(quality);
            if (!blob) return null;
            if (blob.size <= MAX_BYTES) return blob;
        }

        return encode(0.3);
    })();
}

defineExpose({ attachStream, captureFrame });
</script>

<template>
    <div class="space-y-3 text-center">
        <div class="relative mx-auto w-full max-w-[480px] overflow-hidden rounded-2xl border border-outline-variant/50 bg-surface-container-low">
            <div class="aspect-video">
                <template v-if="cameraOk">
                    <video
                        v-show="!photoPreview"
                        ref="videoRef"
                        autoplay
                        playsinline
                        muted
                        aria-label="Pratinjau kamera selfie"
                        class="h-full w-full object-cover"
                    />
                    <img
                        v-if="photoPreview"
                        :src="photoPreview"
                        alt="Pratinjau foto selfie"
                        class="h-full w-full object-cover"
                    />
                    <BaseBadge variant="secondary" class="absolute left-3 top-3 z-10">
                        Pratinjau Selfie
                    </BaseBadge>
                </template>

                <div v-else class="flex h-full flex-col items-center justify-center px-6 py-8">
                    <template v-if="cameraChecking">
                        <IconLoader2 :size="28" class="animate-spin text-text-muted" />
                        <p class="mt-3 text-body-md font-semibold text-text-heading">Memeriksa kamera...</p>
                        <p class="mt-1 max-w-xs text-xs text-text-muted">
                            Izinkan akses kamera jika browser meminta.
                        </p>
                    </template>

                    <template v-else-if="cameraError">
                        <IconAlertTriangle :size="28" class="text-error-red" />
                        <p class="mt-3 text-body-md font-semibold text-text-heading">Kamera tidak dapat diakses</p>
                        <p class="mt-1 max-w-sm text-xs text-text-muted">{{ cameraError }}</p>
                        <BaseButton size="md" class="mt-4" @click="emit('check')">
                            Coba Lagi
                        </BaseButton>
                    </template>

                    <template v-else>
                        <IconCamera :size="28" class="text-text-muted" />
                        <p class="mt-3 text-body-md font-semibold text-text-heading">Kamera belum aktif</p>
                        <p class="mt-1 max-w-xs text-xs text-text-muted">
                            Aktifkan kamera untuk mengambil foto selfie sebagai verifikasi identitas.
                        </p>
                        <BaseButton size="md" class="mt-4" @click="emit('check')">
                            Cek Kamera
                        </BaseButton>
                    </template>
                </div>
            </div>
        </div>

        <template v-if="cameraOk">
            <p class="mx-auto max-w-md text-xs leading-relaxed text-text-muted">
                {{ photoPreview
                    ? 'Foto live akan dilampirkan ke sesi ujian sebagai verifikasi identitas.'
                    : 'Posisikan wajah menghadap kamera dengan pencahayaan yang cukup.' }}
            </p>

            <div class="flex justify-center">
                <BaseButton
                    v-if="!photoPreview"
                    size="sm"
                    @click="emit('capture')"
                >
                    <IconCamera :size="16" /> Ambil Foto
                </BaseButton>
                <BaseButton
                    v-else
                    variant="secondary"
                    size="sm"
                    @click="emit('retake')"
                >
                    <IconRefresh :size="16" /> Ambil Ulang
                </BaseButton>
            </div>
        </template>
    </div>

    <canvas ref="canvasRef" class="hidden" />
</template>
