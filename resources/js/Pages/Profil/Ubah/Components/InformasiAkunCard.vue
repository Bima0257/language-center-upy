<script setup>
import { computed } from 'vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';

const props = defineProps({
    user: { type: Object, required: true },
});

function formatTanggal(value) {
    if (!value) {
        return null;
    }

    return new Date(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatTanggalWaktu(value) {
    if (!value) {
        return null;
    }

    return new Date(value).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

const barisAkun = computed(() => [
    { label: 'Username', value: props.user.username },
    { label: 'Terdaftar Sejak', value: formatTanggal(props.user.created_at) },
    { label: 'Terakhir Masuk', value: formatTanggalWaktu(props.user.last_login) },
].filter((row) => row.value !== null && row.value !== undefined && String(row.value).trim() !== ''));
</script>

<template>
    <BaseCard padding="p-4 sm:p-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between xl:gap-8">
            <div class="shrink-0">
                <h2 class="text-title-lg font-semibold text-text-heading">Akun</h2>
                <p class="mt-1 text-label-md text-text-muted">Informasi akun aplikasi.</p>
            </div>

            <dl class="grid w-full flex-1 grid-cols-1 gap-2 sm:grid-cols-3 xl:flex xl:items-stretch xl:gap-3">
                <div
                    v-for="baris in barisAkun"
                    :key="baris.label"
                    class="min-w-0 rounded-xl bg-surface-container-low px-3 py-2.5 xl:flex-1"
                >
                    <dt class="text-label-md text-text-muted">{{ baris.label }}</dt>
                    <dd class="mt-0.5 min-w-0 break-words text-body-md text-text-heading">{{ baris.value }}</dd>
                </div>

                <div class="min-w-0 rounded-xl bg-surface-container-low px-3 py-2.5 xl:flex-1">
                    <dt class="text-label-md text-text-muted">Status Akun</dt>
                    <dd class="mt-1">
                        <BaseBadge :variant="user.aktif ? 'success' : 'danger'" wrap>
                            {{ user.aktif ? 'Aktif' : 'Nonaktif' }}
                        </BaseBadge>
                    </dd>
                </div>
            </dl>
        </div>
    </BaseCard>
</template>
