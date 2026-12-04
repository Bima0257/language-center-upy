<script setup>
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';

defineProps({
    pelanggaran: { type: Array, default: () => [] },
    batasPelanggaran: { type: Number, default: 3 },
});

const violationTypeLabels = {
    tab_switch: 'Pindah Tab',
    fullscreen_exit: 'Keluar Fullscreen',
    copy_paste: 'Copy-Paste',
    right_click: 'Klik Kanan',
    devtools: 'Buka DevTools',
    multiple_login: 'Login Ganda',
    heartbeat_lost: 'Koneksi Hilang',
    window_blur: 'Pindah Aplikasi',
    print_attempt: 'Mencetak Halaman',
};

function violationTypeLabel(type) {
    return violationTypeLabels[type] || String(type || '-').replace(/_/g, ' ');
}

function formatDateTime(value) {
    if (!value) return '-';

    return new Date(value).toLocaleString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });
}
</script>

<template>
    <BaseCard :padding="false" class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-outline-variant/30 px-4 py-3">
            <h2 class="text-title-lg font-semibold text-text-heading">Log Pelanggaran</h2>
            <BaseBadge :variant="pelanggaran.length > 0 ? 'warning' : 'neutral'">
                Total: {{ pelanggaran.length }} Pelanggaran
            </BaseBadge>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-outline-variant/30 bg-surface-container-low">
                        <th class="w-14 px-4 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                            No.
                        </th>
                        <th class="px-4 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                            Jenis Pelanggaran
                        </th>
                        <th class="whitespace-nowrap px-4 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                            Waktu Kejadian
                        </th>
                        <th class="px-4 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                            Detail
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(v, index) in pelanggaran"
                        :key="v.id"
                        class="border-b border-outline-variant/20 last:border-0"
                    >
                        <td class="px-4 py-2.5 text-label-md tabular-nums text-text-muted">
                            {{ index + 1 }}
                        </td>
                        <td class="px-4 py-2.5 text-label-md font-medium text-text-heading">
                            {{ violationTypeLabel(v.jenis) }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5 text-label-md text-text-body">
                            {{ formatDateTime(v.created_at) }}
                        </td>
                        <td class="px-4 py-2.5 text-label-md text-text-muted">
                            {{ v.deskripsi || '-' }}
                        </td>
                    </tr>
                    <tr v-if="pelanggaran.length === 0">
                        <td colspan="4" class="px-4 py-8 text-center text-label-md text-text-muted">
                            Tidak ada pelanggaran.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </BaseCard>
</template>
