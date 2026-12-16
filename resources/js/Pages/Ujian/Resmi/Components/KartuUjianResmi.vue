<script setup>
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import InfoUjianResmi from '@/Pages/Ujian/Resmi/Components/InfoUjianResmi.vue';
import KartuGelombangUjian from '@/Pages/Ujian/Resmi/Components/KartuGelombangUjian.vue';
import { IconCalendarEvent } from '@tabler/icons-vue';

defineProps({
    ujian: { type: Object, required: true },
    periode: { type: Array, default: () => [] },
    adaPendaftaranAktifUjian: { type: Boolean, default: false },
});
</script>

<template>
    <BaseCard padding="p-0" class="overflow-hidden">
        <div class="p-4 sm:p-6">
            <InfoUjianResmi :ujian="ujian" />

            <div class="mt-4 border-t border-outline-variant/30 pt-4 sm:mt-5 sm:pt-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center gap-2">
                        <IconCalendarEvent :size="18" class="shrink-0 text-text-muted" />
                        <h3 class="break-words text-base font-semibold text-text-heading sm:text-title-lg">
                            Periode Ujian
                        </h3>
                    </div>
                    <BaseBadge variant="neutral">
                        {{ periode.length }} Periode
                    </BaseBadge>
                </div>

                <div v-if="periode.length" class="space-y-2.5">
                    <KartuGelombangUjian
                        v-for="gelombang in periode"
                        :key="gelombang.id"
                        :periode="gelombang"
                        :ada-pendaftaran-aktif-ujian="adaPendaftaranAktifUjian"
                    />
                </div>
                <p v-else class="py-3 text-xs text-text-muted">
                    Belum ada periode ujian yang tersedia.
                </p>
            </div>
        </div>
    </BaseCard>
</template>
