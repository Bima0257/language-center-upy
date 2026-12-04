<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], default: null },
});
</script>

<template>
    <div class="min-w-0">
        <p class="text-xs text-text-muted">{{ label }}</p>
        <div class="mt-1 break-words text-sm font-medium text-text-heading">
            <slot>{{ value ?? '—' }}</slot>
        </div>
    </div>
</template>
