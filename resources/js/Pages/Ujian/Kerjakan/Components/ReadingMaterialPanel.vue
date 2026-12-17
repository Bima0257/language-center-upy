<script setup>
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';

defineProps({
    materiSoal: { type: Object, default: null },
    partSoalLabel: { type: String, default: '' },
    imageLoading: { type: Object, required: true },
});
</script>

<template>
    <section
        class="w-3/5 border-r border-outline-variant overflow-y-auto overscroll-y-contain scroll-hide p-8 bg-surface-bright"
    >
        <div class="max-w-2xl mx-auto">
            <div class="mb-8">
                <span
                    class="bg-pastel-blue text-text-heading px-3 py-1 rounded-full text-xs font-bold uppercase tracking-widest mb-4 inline-block"
                    >{{ partSoalLabel || 'Material' }}</span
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
                    Standalone Question
                </h1>
            </div>
            <div
                v-if="materiSoal?.isi_teks"
                class="font-serif text-[18px] leading-[1.8] text-text-body space-y-6 [&_.rich-text-content]:leading-[1.8] [&_.rich-text-content]:text-text-body [&_.rich-text-content_p]:mb-6"
            >
                <RichTextViewer :content="materiSoal.isi_teks" />
            </div>
            <div
                v-if="materiSoal?.url_gambar"
                class="my-6 rounded-xl border border-outline-variant/40 bg-surface-white p-3 shadow-standard"
            >
                <BaseMediaLoader
                    :loading="imageLoading.loading.value"
                    media-type="image"
                    skeleton-class="h-44 rounded-lg"
                >
                    <img
                        :src="'/media/' + materiSoal.url_gambar"
                        class="w-full h-auto rounded-lg"
                        @load="imageLoading.onLoad()"
                        @error="imageLoading.onError()"
                    />
                </BaseMediaLoader>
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
