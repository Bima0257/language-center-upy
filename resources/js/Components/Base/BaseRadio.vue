<script setup>
defineProps({
    name: { type: String, required: true },
    options: { type: Array, default: () => [] },
    modelValue: { default: null },
    inline: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue"]);
</script>

<template>
    <div :class="inline ? 'flex flex-wrap gap-4' : 'space-y-2'">
        <label
            v-for="opt in options"
            :key="String(opt.value)"
            class="flex items-center gap-2.5 select-none"
            :class="disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'"
        >
            <input
                type="radio"
                :name="name"
                :value="opt.value"
                :checked="modelValue === opt.value"
                :disabled="disabled"
                class="accent-secondary disabled:cursor-not-allowed"
                @change="emit('update:modelValue', opt.value)"
            />
            <span class="text-text-body text-body-md">{{ opt.label }}</span>
        </label>
    </div>
</template>
