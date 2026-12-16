<script setup>
const props = defineProps({
    form: { type: Object, required: true },
    embedded: { type: Boolean, default: false },
});

const emit = defineEmits(['submit']);
</script>

<template>
    <div :class="props.embedded ? '' : 'rounded-2xl border border-error-red/30 bg-surface-white p-4 shadow-soft'">
        <h2 class="mb-3 text-label-md font-semibold uppercase tracking-wider text-error-red">
            Hentikan Sesi
        </h2>
        <form class="space-y-3" @submit.prevent="emit('submit')">
            <div>
                <label class="mb-1.5 block text-label-md font-medium text-text-heading">Alasan *</label>
                <BaseTextarea
                    v-model="props.form.alasan"
                    rows="2"
                    maxlength="255"
                    required
                    :error="Boolean(props.form.errors.alasan)"
                    placeholder="Alasan penghentian..."
                />
                <p class="mt-1 text-xs text-text-muted">
                    Wajib diisi, maksimal 255 karakter, dan akan ditampilkan kepada peserta.
                </p>
                <p v-if="props.form.errors.alasan" class="mt-1 text-xs text-error-red">
                    {{ props.form.errors.alasan }}
                </p>
            </div>
            <BaseButton
                type="submit"
                :disabled="props.form.processing"
                variant="danger"
                class="w-full"
            >
                {{ props.form.processing ? 'Memproses...' : 'Hentikan Sesi' }}
            </BaseButton>
        </form>
    </div>
</template>
