<script setup>
defineProps({
    steps: { type: Array, default: () => [] },
});
</script>

<template>
    <section id="how-it-works" class="w-full mb-16" aria-labelledby="how-it-works-heading">
        <div class="mb-6">
            <span class="block h-0.5 w-8 rounded-full bg-primary" aria-hidden="true" />

            <h2 id="how-it-works-heading" class="mt-3 text-headline-md font-bold text-text-heading">
                How It Works
            </h2>
            <p class="mt-1.5 max-w-3xl text-[14px] leading-relaxed text-text-muted">
                Alur mengikuti tes di UPY Language Test, dari pendaftaran hingga hasil.
            </p>
        </div>

        <ol class="grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
            <li
                v-for="(step, index) in steps"
                :key="step.id"
                class="border-t border-outline-variant/60 pt-5"
            >
                <span
                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-label-md font-semibold text-primary"
                    aria-hidden="true"
                >
                    {{ index + 1 }}
                </span>

                <h3 class="mt-4 break-words text-title-lg font-semibold text-text-heading">
                    {{ step.judul }}
                </h3>
                <p class="mt-2 break-words text-[14px] leading-relaxed text-text-muted">
                    {{ step.deskripsi }}
                </p>
            </li>
        </ol>
    </section>
</template>
