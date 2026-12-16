<script setup>
import AudioPlayer from "@/Components/Ujian/AudioPlayer.vue";
import RichTextViewer from "@/Components/Shared/RichTextViewer.vue";
import { useMediaLoad } from "@/Composables/useMediaLoad";

const props = defineProps({
    materiSoal: { type: Object, default: null },
    imageSrc: { type: String, default: null },
    audioSrc: { type: String, default: null },
    embedded: { type: Boolean, default: false },
});

const imageLoading = useMediaLoad(() => props.imageSrc);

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
            <div v-if="materiSoal?.judul" class="mb-3.5">
                <RichTextViewer
                    :content="materiSoal.judul"
                    variant="title"
                    role="heading"
                    aria-level="1"
                    class="text-base font-semibold leading-snug tracking-[-0.01em] text-text-heading sm:text-lg"
                />
            </div>

            <p v-if="audioSrc" class="mb-2.5 text-[13px] text-text-muted">
                Putar audio sebelum menjawab soal.
            </p>

            <div class="preview-audio-inline rounded-lg border bg-surface-white">
                <AudioPlayer v-if="audioSrc" :src="audioSrc" bar compact />
                <div v-else class="px-4 py-3 text-center">
                    <p class="text-[15px] text-text-muted">
                        Belum ada audio untuk soal ini.
                    </p>
                </div>
            </div>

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
                        :alt="stripHtml(materiSoal?.judul) || 'Gambar materi audio'"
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
