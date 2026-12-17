<script setup>
import AudioPlayer from '@/Components/Ujian/AudioPlayer.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';

defineProps({
    materiSoal: { type: Object, default: null },
    partSoalLabel: { type: String, default: '' },
    imageSrc: { type: String, default: null },
    audioSrc: { type: String, default: null },
    imageLoading: { type: Object, required: true },
});
</script>

<template>
    <section
        class="w-3/5 border-r border-outline-variant bg-surface-bright flex flex-col overflow-hidden"
    >
        <div class="flex-1 min-h-0 overflow-y-auto overscroll-y-contain scroll-hide p-8">
            <div class="max-w-2xl mx-auto">
                <div class="mb-8">
                    <span
                        class="bg-pastel-purple text-text-heading px-3 py-1 rounded-full text-xs font-bold uppercase tracking-widest mb-4 inline-block"
                        >{{ partSoalLabel || 'Audio' }}</span
                    >
                    <RichTextViewer
                        v-if="materiSoal"
                        :content="materiSoal.judul"
                        variant="title"
                        role="heading"
                        aria-level="1"
                        class="mb-6 font-serif text-2xl leading-tight font-bold"
                    />
                    <h1
                        v-else
                        class="font-serif text-2xl leading-tight text-text-heading font-bold mb-6"
                    >
                        {{ partSoalLabel || 'Audio' }}
                    </h1>
                </div>
                <p class="text-label-md text-text-muted mb-4">
                    Play the audio before answering the questions.
                </p>
                <div
                    v-if="imageSrc"
                    class="rounded-2xl border border-outline-variant/40 bg-surface-white p-3 shadow-standard"
                >
                    <div class="relative w-full min-h-[300px]">
                        <BaseMediaLoader
                            :loading="imageLoading.loading.value"
                            media-type="image"
                            skeleton-class="h-full min-h-[300px] rounded-lg"
                        >
                            <img
                                :src="imageSrc"
                                class="absolute inset-0 w-full h-full object-cover rounded-lg"
                                @load="imageLoading.onLoad()"
                                @error="imageLoading.onError()"
                            />
                        </BaseMediaLoader>
                        <div class="absolute inset-0 bg-scrim/5 rounded-lg"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="shrink-0 border-t border-outline-variant bg-surface-white">
            <AudioPlayer v-if="audioSrc" :src="audioSrc" bar />
            <div v-else class="px-6 py-4 text-center">
                <p class="text-text-muted text-body-md">
                    No audio is available for this question.
                </p>
            </div>
        </div>
    </section>
</template>

<style scoped>
.scroll-hide::-webkit-scrollbar {
    width: 6px;
}
.scroll-hide::-webkit-scrollbar-track {
    background: var(--color-scrollbar-track);
}
.scroll-hide::-webkit-scrollbar-thumb {
    background: var(--color-scrollbar-thumb);
    border-radius: 10px;
}
</style>
