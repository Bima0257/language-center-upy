<script setup>
import { IconDownload, IconFileDescription, IconX } from '@tabler/icons-vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    url: { type: String, default: null },
    namaFile: { type: String, default: '' },
    title: { type: String, default: 'Pratinjau Cetak PDF Rekap Hasil' },
});

const emit = defineEmits(['close', 'download']);
</script>

<template>
    <BaseModal
        :show="props.show"
        max-width="7xl"
        aria-labelledby="preview-pdf-rekap-hasil-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="flex items-center justify-between gap-4 border-b border-outline-variant/40 bg-surface-white px-6 py-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <BaseIconBadge :size="40">
                            <IconFileDescription :size="20" />
                        </BaseIconBadge>
                        <div class="min-w-0">
                            <h2
                                id="preview-pdf-rekap-hasil-title"
                                class="truncate text-title-lg font-semibold text-text-heading"
                            >
                                {{ props.title }}
                            </h2>
                            <p class="truncate text-label-md text-text-muted">
                                {{ props.namaFile || 'rekap-hasil.pdf' }}
                            </p>
                        </div>
                    </div>
                    <BaseIconButton
                        :size="36"
                        aria-label="Tutup pratinjau PDF"
                        @click="emit('close')"
                    >
                        <IconX :size="20" />
                    </BaseIconButton>
                </div>
            </BaseModalHeader>
        </template>

        <div class="bg-surface-container-low p-3 sm:p-4">
            <iframe
                v-if="props.url"
                :src="props.url"
                class="h-[72vh] min-h-[480px] w-full rounded-xl border border-outline-variant/50 bg-white"
                title="Pratinjau PDF rekap hasil ujian"
            ></iframe>
            <div
                v-else
                class="flex h-[50vh] items-center justify-center rounded-xl border border-dashed border-outline-variant bg-surface-white text-label-md text-text-muted"
            >
                Pratinjau PDF belum tersedia.
            </div>
        </div>

        <template #footer>
            <BaseModalFooter>
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-outline-variant/40 bg-surface-white px-6 py-3">
                    <BaseButton variant="secondary" size="sm" type="button" @click="emit('close')">
                        Tutup
                    </BaseButton>
                    <BaseButton size="sm" type="button" @click="emit('download')">
                        <IconDownload :size="16" />
                        Unduh PDF
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
