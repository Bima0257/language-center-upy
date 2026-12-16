<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';
import BaseTextarea from '@/Components/Base/BaseTextarea.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    sertifikat: { type: Object, default: null },
    canRevoke: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const form = useForm({
    alasan: '',
});

watch(
    () => props.show,
    (show) => {
        if (!show) return;

        form.reset();
        form.clearErrors();
    },
);

function submit() {
    if (!props.sertifikat || !props.canRevoke) return;

    form.post(route('admin.sertifikat.cabut', props.sertifikat.id), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <BaseModal
        :show="show"
        max-width="xl"
        aria-labelledby="cabut-sertifikat-title"
        @close="$emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-6 py-4">
                    <h2 id="cabut-sertifikat-title" class="text-title-lg font-semibold text-text-heading">
                        Cabut Sertifikat
                    </h2>
                    <p class="mt-1 text-label-md text-text-muted">
                        Sertifikat akan ditandai dicabut dan tidak lagi berlaku.
                    </p>
                </div>
            </BaseModalHeader>
        </template>

        <form id="form-cabut-sertifikat" class="space-y-4 px-6 py-5" @submit.prevent="submit">
            <p v-if="sertifikat" class="rounded-xl bg-surface-container-low px-4 py-3 text-label-md text-text-body">
                Nomor: <span class="font-mono font-medium">{{ sertifikat.nomor_sertifikat }}</span>
            </p>

            <div>
                <label class="mb-2 block text-label-md font-medium text-text-heading">
                    Alasan Pencabutan *
                </label>
                <BaseTextarea
                    v-model="form.alasan"
                    rows="4"
                    maxlength="500"
                    placeholder="Jelaskan alasan sertifikat dicabut..."
                    required
                    :error="Boolean(form.errors.alasan)"
                />
                <p class="mt-1 text-xs text-text-muted">
                    Wajib diisi, maksimal 500 karakter, dan akan ditampilkan pada verifikasi sertifikat.
                </p>
                <p v-if="form.errors.alasan" class="mt-1 text-xs text-error-red">
                    {{ form.errors.alasan }}
                </p>
            </div>
        </form>

        <template #footer>
            <BaseModalFooter>
                <div class="flex justify-end gap-2 px-6 py-4">
                    <BaseButton type="button" variant="secondary" size="sm" @click="$emit('close')">
                        Batal
                    </BaseButton>
                    <BaseButton
                        type="submit"
                        form="form-cabut-sertifikat"
                        variant="danger"
                        size="sm"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Mencabut...' : 'Cabut Sertifikat' }}
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
