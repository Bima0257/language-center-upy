<script setup>
import { IconAlertTriangle } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    alasan: { type: String, default: '' },
});
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="md"
        fit-content
        :closeable="false"
        aria-labelledby="sesi-dihentikan-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-start gap-4">
                        <BaseIconBadge :size="48" variant="warning">
                            <IconAlertTriangle :size="24" />
                        </BaseIconBadge>
                        <div class="min-w-0 flex-1">
                            <h3 id="sesi-dihentikan-title" class="mb-1 text-title-lg font-semibold text-text-heading">
                                Sesi Ujian Dihentikan
                            </h3>
                            <p class="text-text-body text-body-md">
                                Sesi ujian Anda dihentikan oleh pengawas.
                            </p>
                            <p
                                v-if="props.alasan"
                                class="mt-2 rounded-xl border border-outline-variant/40 bg-surface-container-low px-3 py-2 text-label-md text-text-body"
                            >
                                <span class="font-semibold text-text-heading">Alasan:</span>
                                {{ props.alasan }}
                            </p>
                            <p class="mt-2 text-label-md text-text-muted">
                                Jawaban yang sudah tersimpan tetap tersimpan. Anda tidak dapat melanjutkan ujian ini.
                            </p>
                        </div>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex justify-end px-8 py-3">
                    <BaseButton :href="route('dasbor')" size="sm">
                        Kembali ke Dasbor
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
