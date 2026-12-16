<script setup>
defineProps({
    processing: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    showCancel: { type: Boolean, default: true },
    cancelHref: { type: String, default: null },
    saveType: { type: String, default: 'submit' },
    form: { type: String, default: null },
    borderless: { type: Boolean, default: false },
});

const emit = defineEmits(['cancel', 'save']);
</script>

<template>
    <div
        class="base-form-actions flex flex-col-reverse gap-2 sm:flex-row sm:flex-wrap sm:justify-end"
        :class="borderless ? '' : 'border-t border-outline-variant/30 pt-4'"
    >
        <BaseButton
            v-if="showCancel"
            type="button"
            variant="secondary"
            size="sm"
            class="min-h-11 w-full sm:min-h-0 sm:w-auto"
            :href="cancelHref"
            @click="emit('cancel', $event)"
        >
            Batal
        </BaseButton>
        <BaseButton
            :type="saveType"
            :form="form"
            size="sm"
            class="min-h-11 w-full sm:min-h-0 sm:w-auto"
            :disabled="processing || disabled"
            @click="emit('save', $event)"
        >
            {{ processing ? 'Menyimpan...' : 'Simpan' }}
        </BaseButton>
    </div>
</template>
