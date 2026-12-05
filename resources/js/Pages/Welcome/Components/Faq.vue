<script setup>
import { computed, ref } from 'vue';
import { IconChevronDown } from '@tabler/icons-vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
});

const openFaqId = ref(null);

const kolomFaq = computed(() => {
    const tengah = Math.ceil(props.items.length / 2);

    return [
        props.items.slice(0, tengah),
        props.items.slice(tengah),
    ];
});

function toggleFaq(id) {
    openFaqId.value = openFaqId.value === id ? null : id;
}

function faqTerbuka(item) {
    return openFaqId.value === item.id;
}
</script>

<template>
    <section id="faq" class="w-full mb-16 scroll-mt-[88px] md:scroll-mt-4" aria-labelledby="faq-heading">
        <div class="mb-7">
            <span class="block h-[3px] w-10 rounded-full bg-accent" aria-hidden="true" />

            <h2 id="faq-heading" class="mt-3 text-headline-md font-bold text-text-heading">
                Pertanyaan Umum
            </h2>
            <p class="mt-1.5 max-w-3xl text-[14px] leading-relaxed text-text-muted">
                Pertanyaan umum tentang UPY Language Test.
            </p>
        </div>

        <div class="grid gap-2.5 md:grid-cols-2 md:items-start md:gap-x-6">
            <div
                v-for="(kolom, index) in kolomFaq"
                :key="index"
                class="space-y-2.5"
            >
                <div
                    v-for="item in kolom"
                    :key="item.id"
                    class="overflow-hidden rounded-lg border border-outline-variant/60 bg-surface-white"
                >
                    <button
                        :id="`faq-trigger-${item.id}`"
                        type="button"
                        class="flex min-h-[52px] w-full items-center justify-between gap-4 px-4 py-3.5 text-left transition-colors hover:bg-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-secondary/50 sm:px-5 sm:py-4"
                        :aria-expanded="faqTerbuka(item)"
                        :aria-controls="`faq-panel-${item.id}`"
                        @click="toggleFaq(item.id)"
                    >
                        <span class="break-words text-[15px] font-semibold leading-snug text-text-heading sm:text-[16px]">
                            {{ item.pertanyaan }}
                        </span>

                        <IconChevronDown
                            :size="18"
                            class="shrink-0 text-text-muted transition-transform duration-200 ease-in-out motion-reduce:transition-none"
                            :class="{ 'rotate-180': faqTerbuka(item) }"
                            aria-hidden="true"
                        />
                    </button>

                    <div
                        :id="`faq-panel-${item.id}`"
                        class="grid transition-[grid-template-rows] duration-200 ease-in-out motion-reduce:transition-none"
                        :class="faqTerbuka(item) ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                        role="region"
                        :aria-labelledby="`faq-trigger-${item.id}`"
                        :inert="!faqTerbuka(item)"
                        :aria-hidden="!faqTerbuka(item) ? 'true' : undefined"
                    >
                        <div class="overflow-hidden">
                            <div class="border-t border-outline-variant/50 px-4 pb-4 pt-3 sm:px-5">
                                <p class="max-w-[75ch] break-words whitespace-pre-line text-[14px] leading-[1.65] text-text-muted">
                                    {{ item.jawaban }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
