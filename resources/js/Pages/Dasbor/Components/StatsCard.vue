<script setup>
defineProps({
    value: { type: [String, Number], required: true },
    label: { type: String, required: true },
});
</script>

<template>
    <div class="rounded-2xl border border-surface-container-low bg-surface-white p-3 shadow-soft sm:p-4">
        <p class="mb-0.5 break-words text-xl font-bold text-text-heading sm:text-2xl">{{ value }}</p>
        <p class="text-[12px] font-medium text-text-muted sm:text-label-md">{{ label }}</p>
    </div>
</template>
