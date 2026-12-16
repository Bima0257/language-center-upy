<script setup>
import { IconCircleCheck } from '@tabler/icons-vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';

defineProps({
    tentang: { type: Object, required: true },
});
</script>

<template>
    <section id="about" class="w-full mb-16 scroll-mt-[88px] md:scroll-mt-4" aria-labelledby="about-heading">
        <div
            class="grid gap-8 lg:items-center"
            :class="tentang.gambar_url ? 'lg:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]' : ''"
        >
            <div>
                <span class="block h-[3px] w-10 rounded-full bg-accent" aria-hidden="true" />

                <p v-if="tentang.nama" class="mt-3 text-label-md font-semibold uppercase tracking-wide text-secondary">
                    {{ tentang.nama }}
                </p>

                <h2 id="about-heading" class="mt-3 text-headline-md font-bold text-text-heading">
                    {{ tentang.judul }}
                </h2>
                <RichTextViewer
                    :content="tentang.deskripsi"
                    variant="muted"
                    class="mt-4 text-body-md leading-[1.7] [&_p:last-child]:mb-0"
                />

                <ul v-if="tentang.poin?.length" class="mt-6 space-y-3">
                    <li
                        v-for="(poin, index) in tentang.poin"
                        :key="index"
                        class="flex items-start gap-2.5"
                    >
                        <IconCircleCheck
                            :size="18"
                            class="mt-0.5 shrink-0 text-primary"
                            stroke="1.5"
                            aria-hidden="true"
                        />
                        <div class="min-w-0">
                            <p class="text-[15px] font-semibold leading-snug text-text-heading">
                                {{ poin.judul }}
                            </p>
                            <p v-if="poin.deskripsi" class="mt-1 text-[13px] leading-relaxed text-text-muted">
                                {{ poin.deskripsi }}
                            </p>
                        </div>
                    </li>
                </ul>
            </div>

            <div
                v-if="tentang.gambar_url"
                class="overflow-hidden rounded-xl border border-outline-variant/50 bg-surface-container-low"
            >
                <img
                    :src="tentang.gambar_url"
                    :alt="tentang.judul"
                    class="aspect-[3/2] max-h-[320px] w-full object-cover lg:max-h-[340px]"
                    loading="lazy"
                    decoding="async"
                />
            </div>
        </div>
    </section>
</template>
