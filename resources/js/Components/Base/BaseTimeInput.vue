<script setup>
import { computed } from 'vue';
import BaseInput from './BaseInput.vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    error: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    required: { type: Boolean, default: false },
    inputId: { type: String, default: null },
    ariaLabel: { type: String, default: 'Jam (format 24 jam)' },
    placeholder: { type: String, default: 'HH:mm' },
});

const emit = defineEmits(['update:modelValue']);

const TIME_PATTERN = '^([01]\\d|2[0-3]):[0-5]\\d$';

function maskTime(raw) {
    let digits = String(raw ?? '').replace(/\D/g, '').slice(0, 4);

    if (digits.length === 1 && Number(digits) > 2) {
        digits = `0${digits}`;
    } else if (digits.length === 3 && Number(digits[0]) > 2) {
        digits = `0${digits}`;
    }

    if (digits.length <= 2) {
        return digits;
    }

    return `${digits.slice(0, 2)}:${digits.slice(2)}`;
}

const value = computed({
    get: () => maskTime(props.modelValue),
    set: raw => emit('update:modelValue', maskTime(raw)),
});
</script>

<template>
    <BaseInput
        v-model="value"
        type="text"
        :id="inputId ?? undefined"
        :error="error"
        :disabled="disabled"
        :required="required"
        :aria-label="ariaLabel"
        :placeholder="placeholder"
        inputmode="numeric"
        maxlength="5"
        autocomplete="off"
        :pattern="TIME_PATTERN"
        title="Format 24 jam, contoh 09:20"
        @focus="$event.target.select()"
    />
</template>
