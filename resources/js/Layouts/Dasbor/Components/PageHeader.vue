<script setup>
defineProps({
    title: { type: String, default: "" },
    subtitle: { type: String, default: "" },
    backHref: { type: String, default: null },
    backLabel: { type: String, default: "Kembali" },
    preferHistory: { type: Boolean, default: true },
});
</script>

<template>
    <BaseCard padding="p-4 sm:p-6" class="mb-6">
        <div class="flex items-center gap-4">
            <BaseBackButton
                v-if="backHref"
                :href="backHref"
                label=""
                variant="primary"
                :prefer-history="preferHistory"
                :aria-label="backLabel"
                class="size-10! p-0! shrink-0"
            />
            <span
                v-if="backHref"
                class="h-8 w-px shrink-0 bg-outline-variant/70"
                aria-hidden="true"
            />
            <div class="min-w-0 flex-1">
                <h1 class="break-words text-title-lg font-bold text-text-heading sm:text-headline-md">{{ title }}</h1>
                <p v-if="subtitle" class="mt-1 break-words text-[13px] leading-snug text-text-muted sm:text-body-md">{{ subtitle }}</p>
            </div>
            <div v-if="$slots.actions" class="ml-auto shrink-0">
                <slot name="actions" />
            </div>
        </div>
    </BaseCard>
</template>
