<script setup>
import { computed } from "vue";
import AudioPlayer from "@/Components/Ujian/AudioPlayer.vue";
import { useMediaLoad } from "@/Composables/useMediaLoad";

const props = defineProps({
    materiSoal: { type: Object, default: null },
    imageSrc: { type: String, default: null },
    audioSrc: { type: String, default: null },
    embedded: { type: Boolean, default: false },
    audioSekaliPutar: { type: Boolean, default: false },
    audioPlaybackKey: { type: String, default: "" },
    sesiUjianId: { type: String, default: null },
    audioTerputar: { type: Array, default: () => [] },
    audioAktifId: { type: String, default: null },
});

const emit = defineEmits([
    "audio-requested",
    "audio-request-failed",
    "audio-started",
    "audio-ended",
    "audio-sudah-diputar",
    "audio-error",
]);

const imageLoading = useMediaLoad(() => props.imageSrc);

const materiAudioId = computed(() => props.materiSoal?.id || null);
const sudahDiputar = computed(() => (
    Boolean(materiAudioId.value) && props.audioTerputar.includes(materiAudioId.value)
));
const terkunciAudioLain = computed(() => (
    Boolean(props.audioAktifId) && props.audioAktifId !== materiAudioId.value
));
const teksAudio = computed(() => {
    if (!props.audioSekaliPutar) {
        return "Play the audio before answering the questions.";
    }

    if (terkunciAudioLain.value) {
        return "Finish the currently playing audio first.";
    }

    if (sudahDiputar.value && props.audioAktifId !== materiAudioId.value) {
        return "Audio has been played and cannot be replayed.";
    }

    return "Play the audio if needed before answering the questions.";
});

function stripHtml(html) {
    const div = document.createElement("div");
    div.innerHTML = html || "";
    return div.textContent || "";
}
</script>

<template>
    <section
        class="exam-material-card min-w-0"
        :class="embedded
            ? 'p-5 sm:p-6'
            : 'rounded-xl border bg-surface-white p-5 sm:p-6'"
    >
        <div class="min-w-0">
            <p v-if="audioSrc" class="mb-2.5 text-[13px] text-text-muted">
                {{ teksAudio }}
            </p>

            <div class="preview-audio-inline rounded-lg border bg-surface-white">
                <AudioPlayer
                    v-if="audioSrc"
                    :src="audioSrc"
                    bar
                    compact
                    :sekali-putar="audioSekaliPutar"
                    :sesi-ujian-id="sesiUjianId"
                    :materi-soal-id="materiAudioId"
                    :playback-key="audioPlaybackKey"
                    :sudah-diputar="sudahDiputar"
                    :terkunci-audio-lain="terkunciAudioLain"
                    @audio-requested="emit('audio-requested', $event)"
                    @audio-request-failed="emit('audio-request-failed', $event)"
                    @audio-started="emit('audio-started', $event)"
                    @audio-ended="emit('audio-ended', $event)"
                    @audio-sudah-diputar="emit('audio-sudah-diputar', $event)"
                    @audio-error="emit('audio-error', $event)"
                />
                <div v-else class="px-4 py-3 text-center">
                    <p class="text-[15px] text-text-muted">
                        No audio is available for this question.
                    </p>
                </div>
            </div>

            <p
                v-if="audioSekaliPutar && audioSrc"
                class="mt-2.5 rounded-lg border border-outline-variant/50 bg-surface-container-low px-3 py-2 text-xs leading-relaxed text-text-muted"
            >
                <span class="font-semibold text-text-body">Audio rules:</span>
                Each audio can be played only once. You may still answer the
                questions without playing the audio. Moving to another question
                while the audio is playing stops it automatically, and it cannot
                be replayed.
            </p>

            <div
                v-if="imageSrc"
                class="exam-material-image mt-4 flex w-full justify-center"
            >
                <BaseMediaLoader
                    :loading="imageLoading.loading.value"
                    media-type="image"
                    skeleton-class="h-56 w-full rounded-lg"
                >
                    <img
                        :src="imageSrc"
                        :alt="stripHtml(materiSoal?.judul) || 'Audio material image'"
                        class="exam-material-image-el block h-auto w-auto max-w-full rounded-md object-contain"
                        @load="imageLoading.onLoad()"
                        @error="imageLoading.onError()"
                    />
                </BaseMediaLoader>
            </div>
        </div>
    </section>
</template>

<style scoped>
.exam-material-card {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 86%,
        transparent
    );
    background-color: var(--color-surface-white);
}

.preview-audio-inline {
    border-color: color-mix(
        in srgb,
        var(--color-outline-variant) 72%,
        transparent
    );
}

.exam-material-image-el {
    max-height: clamp(220px, 34vh, 360px);
    margin-inline: auto;
}
</style>
