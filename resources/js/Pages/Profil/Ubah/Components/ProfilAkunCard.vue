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
    <BaseCard>
        <InformasiPribadiCard
            embedded
            :user="user"
            :peserta="peserta"
            :adalah-peserta="false"
            :must-verify-email="mustVerifyEmail"
        />

        <div class="mt-6 border-t border-outline-variant/40 pt-6">
            <KeamananAkunTab
                embedded
                :must-verify-email="mustVerifyEmail"
                :status="status"
            />
        </div>
    </BaseCard>
</template>
