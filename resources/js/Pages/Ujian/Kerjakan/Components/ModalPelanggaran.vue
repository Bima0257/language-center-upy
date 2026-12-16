<script setup>
import { IconAlertTriangle, IconX } from '@tabler/icons-vue';

defineProps({
    show: { type: Boolean, default: false },
    message: { type: String, default: '' },
    strike: { type: Number, default: 0 },
    batas: { type: Number, default: 3 },
    sesiResmi: { type: Boolean, default: true },
});

defineEmits(['close', 'back']);
</script>

<template>
    <BaseModal
        :show="show"
        max-width="md"
        fit-content
        :closeable="false"
        aria-labelledby="violation-modal-title"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 py-4">
                    <div class="flex items-start gap-4">
                        <BaseIconBadge :size="48" variant="warning">
                            <IconAlertTriangle :size="24" />
                        </BaseIconBadge>
                        <div class="flex-1">
                            <h3 id="violation-modal-title" class="text-title-lg font-semibold text-text-heading mb-1">
                                {{ strike > batas ? 'Batas Pelanggaran Terlampaui' : 'Peringatan Pelanggaran' }}
                            </h3>
                            <p class="text-text-body text-body-md">{{ message || 'Aktivitas mencurigakan terdeteksi.' }}</p>
                            <p class="text-error-red text-label-md mt-2 font-medium">
                                <template v-if="strike > batas">
                                    <template v-if="sesiResmi">
                                        Sesi Anda ditandai dan menunggu keputusan pengawas. Anda masih dapat melanjutkan ujian.
                                    </template>
                                    <template v-else>
                                        Batas maksimum terlampaui. Pelanggaran tetap dicatat.
                                    </template>
                                </template>
                                <template v-else>
                                    Batas maksimum {{ batas }} pelanggaran.
                                    <template v-if="sesiResmi">
                                        Melebihi batas akan menandai sesi untuk tinjauan pengawas.
                                    </template>
                                    <template v-else>
                                        Pelanggaran akan tetap dicatat.
                                    </template>
                                </template>
                            </p>
                        </div>
                        <BaseIconButton :size="36" aria-label="Tutup peringatan" @click="$emit('close')">
                            <IconX :size="20" />
                        </BaseIconButton>
                    </div>
                </div>
            </BaseModalHeader>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex justify-end px-8 py-3">
                    <button
                        type="button"
                        @click="$emit('back')"
                        class="px-5 py-2.5 rounded-full text-label-md font-semibold bg-accent text-on-accent hover:bg-accent/90 transition-all shadow-md active:scale-95 duration-150"
                    >
                        Kembali ke Ujian
                    </button>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
