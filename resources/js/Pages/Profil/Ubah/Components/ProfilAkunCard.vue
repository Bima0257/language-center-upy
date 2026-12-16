<script setup>
import BaseCard from '@/Components/Base/BaseCard.vue';
import InformasiPribadiCard from './InformasiPribadiCard.vue';
import KeamananAkunTab from './KeamananAkunTab.vue';

defineProps({
    user: { type: Object, required: true },
    peserta: { type: Object, default: null },
    mustVerifyEmail: { type: Boolean, default: false },
    status: { type: String, default: '' },
});
</script>

<template>
    <BaseCard padding="p-4 sm:p-6">
        <div class="grid grid-cols-1 gap-4 sm:gap-6 xl:grid-cols-2 xl:gap-8">
            <div class="space-y-4 sm:space-y-6">
                <InformasiPribadiCard
                    embedded
                    :user="user"
                    :peserta="peserta"
                    :adalah-peserta="false"
                    :must-verify-email="mustVerifyEmail"
                />

                <KeamananAkunTab
                    embedded
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    :show-password="false"
                />
            </div>

            <div
                class="border-t border-outline-variant/40 pt-6 xl:border-l xl:border-t-0 xl:pl-8 xl:pt-0"
            >
                <KeamananAkunTab
                    embedded
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    :show-verification="false"
                />
            </div>
        </div>
    </BaseCard>
</template>
