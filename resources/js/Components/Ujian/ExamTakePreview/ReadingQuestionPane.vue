<script setup>
import RichTextViewer from "@/Components/Shared/RichTextViewer.vue";
import { useMediaLoad } from "@/Composables/useMediaLoad";

const props = defineProps({
    materiSoal: { type: Object, default: null },
    imageSrc: { type: String, default: null },
    embedded: { type: Boolean, default: false },
    longReading: { type: Boolean, default: false },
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

            <div
                v-if="materiSoal?.isi_teks"
                class="exam-reading-content space-y-3 font-sans text-base leading-[1.8] text-text-body [&_.rich-text-content]:leading-[1.8] [&_.rich-text-content]:text-text-body [&_.rich-text-content_p]:mb-3 [&_.rich-text-content_h1]:mb-2 [&_.rich-text-content_h1]:text-[17px] [&_.rich-text-content_h2]:mb-2 [&_.rich-text-content_h2]:text-base [&_.rich-text-content_h3]:mb-1.5 [&_.rich-text-content_h3]:text-[15px] [&_.rich-text-content_ol]:mb-3 [&_.rich-text-content_ul]:mb-3"
                :class="longReading ? 'exam-reading-scroll' : ''"
            >
                <RichTextViewer :content="materiSoal.isi_teks" />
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
                        :alt="stripHtml(materiSoal?.judul) || 'Gambar materi soal'"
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

.exam-reading-scroll {
    max-height: clamp(280px, calc(100dvh - 22rem), 560px);
    overflow-y: auto;
    overscroll-behavior: contain;
    padding-right: 4px;
    scrollbar-width: thin;
}

.exam-material-image-el {
    max-height: clamp(220px, 34vh, 360px);
    margin-inline: auto;
}

@media (max-width: 1023px) {
    .exam-reading-scroll {
        max-height: none;
        overflow-y: visible;
        padding-right: 0;
    }
}
</style>
