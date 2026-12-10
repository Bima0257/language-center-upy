import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

const AUDIO_KEEP_SMALL_MP3_FALLBACK_MB = 8;
const IMAGE_KEEP_UNDER_BYTES = 5 * 1024 * 1024; // 5MB

function audioPerluDiproses(file, compressionEnabled, audioKeepSmallBytes) {
    if (!file || !(file instanceof File)) return false;
    if (!compressionEnabled) return true;

    const ext = (file.name.split('.').pop() || '').toLowerCase();
    if (ext === 'mp3' && file.size <= audioKeepSmallBytes) return false;

    return true;
}

function imagePerluDiproses(file) {
    if (!file || !(file instanceof File)) return false;

    return file.size > IMAGE_KEEP_UNDER_BYTES;
}

export function useUploadProgress(
    form,
    { audioField = "berkas_audio", imageField = "berkas_gambar" } = {},
) {
    const page = usePage();

    const audioCompressionEnabled = computed(() => page.props.audio?.compress === true);

    const audioKeepSmallBytes = computed(() => {
        const keepSmallMb = Number(page.props.audio?.keepSmallMp3Mb);

        return (Number.isFinite(keepSmallMb) && keepSmallMb > 0
            ? keepSmallMb
            : AUDIO_KEEP_SMALL_MP3_FALLBACK_MB) * 1024 * 1024;
    });

    const audioMayCompress = computed(
        () => audioPerluDiproses(
            form[audioField],
            audioCompressionEnabled.value,
            audioKeepSmallBytes.value,
        ),
    );

    const imageMayCompress = computed(() => imagePerluDiproses(form[imageField]));

    const mediaType = computed(() => {
        if (audioMayCompress.value && imageMayCompress.value) return 'both';
        if (audioMayCompress.value) return 'audio';
        if (imageMayCompress.value) return 'image';
        return null;
    });

    const uploadPercentage = computed(() => {
        const percentage = Number(form.progress?.percentage);

        return Number.isFinite(percentage)
            ? Math.min(100, Math.max(0, Math.round(percentage)))
            : 0;
    });

    const showUploadProgress = computed(
        () => form.processing && mediaType.value !== null,
    );

    const uploadLabel = computed(() => {
        if (uploadPercentage.value >= 100) {
            return "Menyimpan file...";
        }

        if (mediaType.value === 'both') {
            return audioCompressionEnabled.value
                ? "Mengunggah & mengompres audio dan gambar..."
                : "Mengunggah audio dan gambar...";
        }

        if (mediaType.value === 'image') {
            return "Mengunggah & mengompres gambar...";
        }

        return audioCompressionEnabled.value
            ? "Mengunggah & mengompres audio..."
            : "Mengunggah audio...";
    });

    return { showUploadProgress, uploadLabel, mediaType, uploadPercentage };
}
