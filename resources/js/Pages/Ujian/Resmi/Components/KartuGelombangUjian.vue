<script setup>
import { computed } from 'vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import AksiSesiUjian from '@/Pages/Ujian/Resmi/Components/AksiSesiUjian.vue';
import BarisSesiUjian from '@/Pages/Ujian/Resmi/Components/BarisSesiUjian.vue';
import { formatHari, formatJam, formatTanggal } from '@/Pages/Ujian/Resmi/format';
import { isPendaftaranSlotAktif } from '@/constants/statusSlotUjian';
import { IconCalendarEvent, IconClock, IconUsers } from '@tabler/icons-vue';

const props = defineProps({
    periode: { type: Object, required: true },
    adaPendaftaranAktifUjian: { type: Boolean, default: false },
});

const sesi = computed(() => props.periode.slot_ujian || []);
const sesiTunggal = computed(() => (sesi.value.length === 1 ? sesi.value[0] : null));
const pendaftaran = computed(() => props.periode.periode_pendaftaran || null);
const judulGelombang = computed(
    () => pendaftaran.value?.nama || props.periode.judul || 'Periode Ujian',
);
const labelRentang = computed(() => (pendaftaran.value ? 'Pendaftaran' : 'Periode'));
const rentangTanggal = computed(() => {
    if (pendaftaran.value) {
        return `${formatTanggal(pendaftaran.value.tanggal_dibuka)} – ${formatTanggal(pendaftaran.value.tanggal_ditutup)}`;
    }

    return `${formatTanggal(props.periode.tanggal_mulai)} – ${formatTanggal(props.periode.tanggal_selesai)}`;
});
const statusPendaftaran = computed(() => props.periode.status_pendaftaran || null);
const offline = computed(() => props.periode.ujian?.pelaksanaan === 'offline');
const adaPendaftaranAktifPeriode = computed(() => (
    props.adaPendaftaranAktifUjian
    || sesi.value.some(slotUjian => isPendaftaranSlotAktif(slotUjian.pendaftaran_status))
));

function periodeLabel(status) {
    return {
        upcoming: 'Pendaftaran akan dibuka',
        open: 'Pendaftaran dibuka',
        closed: 'Pendaftaran ditutup',
        inactive: 'Pendaftaran nonaktif',
    }[status] || 'Pendaftaran belum tersedia';
}

function periodeVariant(status) {
    return {
        upcoming: 'pastel-blue',
        open: 'success',
        closed: 'warning',
        inactive: 'neutral',
    }[status] || 'neutral';
}
</script>

<template>
    <article class="overflow-hidden rounded-xl border border-outline-variant/40 bg-surface-container-lowest">
        <div
            v-if="sesiTunggal"
            class="grid grid-cols-1 gap-3 px-4 py-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)_8rem_8rem_auto] xl:items-center xl:py-3"
        >
            <div class="flex min-w-0 items-start gap-3">
                <BaseIconBadge :size="36">
                    <IconCalendarEvent :size="17" stroke="1.8" />
                </BaseIconBadge>

                <div class="min-w-0">
                    <h4 class="break-words text-sm font-semibold leading-snug text-text-heading">
                        {{ judulGelombang }}
                    </h4>
                    <p class="mt-0.5 break-words text-xs leading-snug text-text-muted">
                        {{ labelRentang }}: {{ rentangTanggal }}
                    </p>
                    <BaseBadge
                        v-if="statusPendaftaran"
                        :variant="periodeVariant(statusPendaftaran)"
                        wrap
                        class="mt-1.5"
                    >
                        {{ periodeLabel(statusPendaftaran) }}
                    </BaseBadge>
                </div>
            </div>

            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                    Jadwal Ujian
                </p>
                <p class="mt-0.5 flex min-w-0 items-center gap-1.5 text-label-md font-medium leading-snug text-text-heading">
                    <IconCalendarEvent :size="14" class="shrink-0 text-text-muted" />
                    <span class="min-w-0">{{ formatHari(sesiTunggal.tanggal) }}</span>
                </p>
            </div>

            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                    Waktu
                </p>
                <p class="mt-0.5 flex items-center gap-1.5 whitespace-nowrap text-label-md tabular-nums text-text-body">
                    <IconClock :size="14" class="shrink-0 text-text-muted" />
                    {{ formatJam(sesiTunggal.waktu_mulai) }}&ndash;{{ formatJam(sesiTunggal.waktu_selesai) }} WIB
                </p>
            </div>

            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                    Kuota
                </p>
                <p class="mt-0.5 flex items-center gap-1.5 whitespace-nowrap text-label-md tabular-nums text-text-body">
                    <IconUsers :size="14" class="shrink-0 text-text-muted" />
                    {{ sesiTunggal.pendaftaran_disetujui_count || 0 }}/{{ sesiTunggal.kapasitas_peserta || '-' }} peserta
                </p>
            </div>

            <div class="w-full md:w-auto md:justify-self-end">
                <AksiSesiUjian
                    :slot-ujian="sesiTunggal"
                    :ada-pendaftaran-aktif-periode="adaPendaftaranAktifPeriode"
                    :offline="offline"
                />
            </div>
        </div>

        <template v-else>
            <div class="flex flex-col gap-2 border-b border-outline-variant/30 px-4 py-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between md:py-3">
                <div class="flex min-w-0 items-start gap-3">
                    <BaseIconBadge :size="36">
                        <IconCalendarEvent :size="17" stroke="1.8" />
                    </BaseIconBadge>
                    <div class="min-w-0">
                        <h4 class="break-words text-sm font-semibold leading-snug text-text-heading">
                            {{ judulGelombang }}
                        </h4>
                        <p class="mt-0.5 break-words text-xs leading-snug text-text-muted">
                            {{ labelRentang }}: {{ rentangTanggal }}
                        </p>
                    </div>
                </div>

                <div class="flex max-w-full flex-wrap items-center gap-2 sm:justify-end">
                    <BaseBadge
                        v-if="statusPendaftaran"
                        :variant="periodeVariant(statusPendaftaran)"
                        wrap
                    >
                        {{ periodeLabel(statusPendaftaran) }}
                    </BaseBadge>
                    <BaseBadge v-if="sesi.length > 1" variant="neutral">
                        {{ sesi.length }} jadwal
                    </BaseBadge>
                </div>
            </div>

            <ul v-if="sesi.length > 1" class="divide-y divide-outline-variant/30">
                <li v-for="slotUjian in sesi" :key="slotUjian.id">
                    <BarisSesiUjian
                        :slot-ujian="slotUjian"
                        :ada-pendaftaran-aktif-periode="adaPendaftaranAktifPeriode"
                        :offline="offline"
                    />
                </li>
            </ul>

            <p v-else class="px-4 py-3 text-xs text-text-muted">
                Belum ada jadwal ujian untuk periode ini.
            </p>
        </template>
    </article>
</template>
