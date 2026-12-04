<script setup>
import { computed } from 'vue';
import { IconClipboardCheck } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    answeredCount: { type: Number, default: 0 },
    jumlahSoal: { type: Number, default: 0 },
});

const belumTerjawab = computed(() => Math.max(0, props.jumlahSoal - props.answeredCount));

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal
        :show="show"
        max-width="md"
        fit-content
        :closeable="false"
        aria-labelledby="submit-confirm-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 pb-0 pt-4 text-center">
                    <BaseIconBadge :size="64" class="mx-auto mb-5">
                        <IconClipboardCheck :size="30" stroke="1.5" aria-hidden="true" />
                    </BaseIconBadge>
                    <h2
                        id="submit-confirm-title"
                        class="text-headline-md font-bold text-text-heading mb-2"
                    >
                        Yakin ingin menyelesaikan ujian?
                    </h2>
                    <p class="text-text-body text-body-md mb-1">
                        Soal terjawab: <strong>{{ answeredCount }}</strong> dari {{ jumlahSoal }}
                    </p>
                    <p v-if="belumTerjawab > 0" class="text-warning text-label-md mb-1">
                        Masih ada {{ belumTerjawab }} soal belum dijawab.
                    </p>
                    <p class="text-text-muted text-label-md mb-6">
                        Jawaban tidak bisa diubah setelah ujian diselesaikan.
                    </p>
                </div>
            </BaseModalHeader>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="px-8 py-3 flex gap-3">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="flex-1 px-5 py-3 rounded-full text-label-md font-semibold border border-outline-variant bg-surface-white text-text-heading hover:bg-surface-container-low transition-all"
                    >
                        Kembali
                    </button>
                    <button
                        type="button"
                        @click="emit('submit')"
                        class="flex-1 px-5 py-3 rounded-full text-label-md font-semibold bg-accent text-on-accent hover:bg-accent/90 transition-all shadow-md active:scale-95 duration-150"
                    >
                        Selesaikan
                    </button>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
