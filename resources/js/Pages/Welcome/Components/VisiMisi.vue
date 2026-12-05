<script setup>
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';

defineProps({
    visiMisi: { type: Object, required: true },
});
</script>

<template>
    <section id="visi-misi" class="mb-16 w-full scroll-mt-[88px] md:scroll-mt-4" aria-labelledby="visi-misi-heading">
        <div class="mb-6">
            <span class="block h-[3px] w-10 rounded-full bg-accent" aria-hidden="true" />

            <h2 id="visi-misi-heading" class="mt-3 text-headline-md font-bold text-text-heading">
                Visi & Misi
            </h2>
            <p class="mt-1.5 max-w-3xl text-[14px] leading-relaxed text-text-muted">
                Arah dan komitmen UPY Language Test dalam menghadirkan layanan pengujian bahasa Inggris yang terpercaya.
            </p>
        </div>

        <div class="grid grid-cols-1 items-start gap-4 md:gap-6 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
            <div class="rounded-xl border border-outline-variant/60 bg-surface-white p-5 md:p-6">
                <h3 class="text-label-md font-semibold uppercase tracking-wide text-primary">Visi</h3>
                <RichTextViewer
                    :content="visiMisi.visi"
                    variant="title"
                    class="mt-3 text-[16px] font-medium leading-relaxed md:text-[17px]"
                />
            </div>

            <div class="rounded-xl border border-outline-variant/60 bg-surface-white p-5 md:p-6">
                <h3 class="text-label-md font-semibold uppercase tracking-wide text-primary">Misi</h3>
                <ol v-if="visiMisi.misi?.length" class="mt-4 space-y-4">
                    <li
                        v-for="(misi, index) in visiMisi.misi"
                        :key="index"
                        class="flex items-start gap-3"
                    >
                        <span
                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[13px] font-semibold text-primary"
                            aria-hidden="true"
                        >
                            {{ index + 1 }}
                        </span>
                        <RichTextViewer
                            :content="misi"
                            class="min-w-0 flex-1 text-[14px] leading-relaxed [&_p:last-child]:mb-0"
                        />
                    </li>
                </ol>
            </div>
        </div>
    </section>
</template>
