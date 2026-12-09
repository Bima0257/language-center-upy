<script setup>
defineProps({
    for: {
        type: String,
        default: undefined,
    },
    value: {
        type: String,
        default: undefined,
    },
    required: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <label :for="$props.for" class="block text-label-md font-medium text-text-heading mb-1.5">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
        <span v-if="required" class="text-error-red" aria-hidden="true"> *</span>
    </label>
</template>
