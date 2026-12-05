<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

defineProps({
    steps: { type: Array, default: () => [] },
});

const daftarLangkah = ref(null);
const garisTampil = ref([]);
let pengamatLangkah;

onMounted(() => {
    const langkahEls = daftarLangkah.value?.querySelectorAll('li') ?? [];

    pengamatLangkah = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;

            garisTampil.value[Number(entry.target.dataset.index)] = true;
            pengamatLangkah.unobserve(entry.target);
        });
    }, { threshold: 0.2 });

    langkahEls.forEach((el) => pengamatLangkah.observe(el));
});

onUnmounted(() => {
    pengamatLangkah?.disconnect();
});
</script>

<template>
    <section id="how-it-works" class="w-full mb-16 scroll-mt-[88px] md:scroll-mt-4" aria-labelledby="how-it-works-heading">
        <div class="mb-8">
            <span class="block h-[3px] w-10 rounded-full bg-accent" aria-hidden="true" />

            <h2 id="how-it-works-heading" class="mt-3 text-headline-md font-bold text-text-heading">
                Alur Mengikuti Tes
            </h2>
            <p class="mt-1.5 max-w-3xl text-[14px] leading-relaxed text-text-muted">
                Alur mengikuti tes di UPY Language Test, dari pendaftaran hingga hasil.
            </p>
        </div>

        <ol ref="daftarLangkah" class="grid grid-cols-1 gap-5 md:grid-cols-2 md:gap-6 lg:grid-cols-4 lg:gap-8">
            <li
                v-for="(step, index) in steps"
                :key="step.id"
                class="group relative flex items-start gap-4 md:block"
                :data-index="index"
                :style="{ '--connector-delay': `${index * 90}ms` }"
            >
                <span
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-[18px] font-semibold text-text-heading"
                    aria-hidden="true"
                >
                    {{ index + 1 }}
                </span>

                <span
                    v-if="index < steps.length - 1"
                    class="flow-connector flow-connector-vertical absolute left-5 top-10 -bottom-5 w-px bg-accent group-hover:bg-primary/30 md:hidden"
                    :class="{ 'is-drawn': garisTampil[index] }"
                    aria-hidden="true"
                />

                <span
                    v-if="index < steps.length - 1 && (index + 1) % 4 !== 0"
                    class="flow-connector flow-connector-horizontal absolute left-10 top-5 hidden h-px bg-accent group-hover:bg-primary/30 lg:block -right-8"
                    :class="{ 'is-drawn': garisTampil[index] }"
                    aria-hidden="true"
                />

                <div class="min-w-0 flex-1 md:mt-4">
                    <h3 class="break-words text-[17px] font-semibold leading-snug text-text-heading">
                        {{ step.judul }}
                    </h3>
                    <p class="mt-2 break-words text-[13px] leading-[1.6] text-text-muted">
                        {{ step.deskripsi }}
                    </p>
                </div>
            </li>
        </ol>
    </section>
</template>

<style scoped>
.flow-connector {
    transition:
        transform 450ms cubic-bezier(0.22, 1, 0.36, 1) var(--connector-delay, 0ms),
        background-color 150ms ease;
}

.flow-connector-vertical {
    transform: scaleY(0);
    transform-origin: top;
}

.flow-connector-vertical.is-drawn {
    transform: scaleY(1);
}

.flow-connector-horizontal {
    transform: scaleX(0);
    transform-origin: left;
}

.flow-connector-horizontal.is-drawn {
    transform: scaleX(1);
}

@media (prefers-reduced-motion: reduce) {
    .flow-connector,
    .flow-connector-vertical,
    .flow-connector-horizontal {
        transform: none;
        transition: none;
    }
}
</style>
