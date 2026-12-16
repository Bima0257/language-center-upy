<script setup>
import { computed, ref, watch } from 'vue';
import BaseAvatar from '@/Components/Base/BaseAvatar.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import { jenisPesertaIdentitasLabel, jenisPesertaLabel } from '@/constants/jenisPeserta';
import { FOTO_PROFIL_DEFAULT, fotoProfilUrl } from '@/constants/profil';

const props = defineProps({
    sesiUjian: { type: Object, required: true },
});

const profil = computed(() => props.sesiUjian.pengguna?.profil_peserta);
const labelIdentitas = computed(() => jenisPesertaIdentitasLabel[profil.value?.jenis_peserta] || 'Identitas');
const labelJenisPeserta = computed(() => jenisPesertaLabel[profil.value?.jenis_peserta] || null);
const fotoSrc = computed(() => fotoProfilUrl(props.sesiUjian.pengguna?.foto));
const selfieSrc = computed(() => (
    props.sesiUjian.lokasi_swafoto
        ? `/media-privat/${props.sesiUjian.lokasi_swafoto}`
        : null
));
const selfieGagal = ref(false);
const tampilkanSelfie = computed(() => Boolean(selfieSrc.value) && !selfieGagal.value);

watch(selfieSrc, () => {
    selfieGagal.value = false;
});

const judulUjian = computed(() => (
    props.sesiUjian.ujian?.judul
    || props.sesiUjian.slot_ujian?.periode_ujian?.ujian?.judul
    || '-'
));
const jumlahPelanggaran = computed(() => Number(props.sesiUjian.jumlah_pelanggaran || 0));
const batasPelanggaran = computed(() => Number(props.sesiUjian.batas_pelanggaran ?? 3));
const kelasPelanggaran = computed(() => {
    if (jumlahPelanggaran.value > batasPelanggaran.value) return 'text-error-red';
    if (batasPelanggaran.value > 0 && jumlahPelanggaran.value === batasPelanggaran.value) {
        return 'text-warning';
    }
    if (jumlahPelanggaran.value === 0) return 'text-text-heading';

    return 'text-warning';
});
const selesaiPada = computed(() => (
    props.sesiUjian.diserahkan_pada || props.sesiUjian.dihentikan_pada
));

const statusLabels = {
    pending: 'Menunggu',
    in_progress: 'Berlangsung',
    submitted: 'Selesai',
    terminated: 'Dihentikan',
};

const statusVariants = {
    pending: 'warning',
    in_progress: 'pastel-blue',
    submitted: 'success',
    terminated: 'danger',
};

const statusLabel = computed(() => (
    statusLabels[props.sesiUjian.status]
    || props.sesiUjian.status?.replace('_', ' ')
    || '-'
));
const statusVariant = computed(() => statusVariants[props.sesiUjian.status] || 'neutral');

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
    <BaseCard :padding="false" class="h-full overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-outline-variant/30 px-4 py-2.5">
            <h2 class="text-title-lg font-semibold text-text-heading">Informasi Peserta</h2>
            <div class="flex items-center gap-2">
                <span class="text-[11px] text-text-muted">Status Sesi</span>
                <BaseBadge :variant="statusVariant">{{ statusLabel }}</BaseBadge>
            </div>
        </div>

        <div class="p-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_7rem] xl:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)_7rem] xl:items-center xl:gap-5">
                <div class="flex min-w-0 items-center gap-3 sm:col-start-1 sm:row-start-1">
                    <BaseAvatar
                        :src="fotoSrc"
                        :fallback-src="FOTO_PROFIL_DEFAULT"
                        :name="sesiUjian.pengguna?.name || ''"
                        :size="44"
                        class="border border-outline-variant/40"
                    />
                    <div class="min-w-0">
                        <h3 class="truncate text-body-md font-semibold leading-tight text-text-heading" :title="sesiUjian.pengguna?.name || '-'">
                            {{ sesiUjian.pengguna?.name || '-' }}
                        </h3>
                        <div v-if="labelJenisPeserta" class="mt-1">
                            <BaseBadge variant="pastel-blue">{{ labelJenisPeserta }}</BaseBadge>
                        </div>
                        <p class="mt-1 truncate text-label-md text-text-muted" :title="sesiUjian.pengguna?.email || '-'">
                            {{ sesiUjian.pengguna?.email || '-' }}
                        </p>
                    </div>
                </div>

                <dl class="grid min-w-0 grid-cols-2 gap-x-5 gap-y-3 sm:col-start-1 sm:row-start-2 xl:col-start-2 xl:row-start-1">
                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                            {{ labelIdentitas }}
                        </dt>
                        <dd class="mt-1 break-words text-label-md font-medium leading-snug text-text-heading">
                            {{ profil?.nomor_identitas || '-' }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                            Perangkat
                        </dt>
                        <dd class="mt-1 break-words text-label-md font-medium capitalize leading-snug text-text-heading">
                            {{ sesiUjian.jenis_perangkat || '-' }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                            Mulai
                        </dt>
                        <dd class="mt-1 break-words text-label-md font-medium leading-snug text-text-heading">
                            {{ formatDateTime(sesiUjian.dimulai_pada) }}
                        </dd>
                    </div>

                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                            Foto Diambil
                        </dt>
                        <dd class="mt-1 break-words text-label-md font-medium leading-snug text-text-heading">
                            {{ formatDateTime(sesiUjian.swafoto_diambil_pada) }}
                        </dd>
                    </div>
                </dl>

                <figure class="w-28 justify-self-start sm:col-start-2 sm:row-span-2 sm:row-start-1 sm:w-full sm:justify-self-end xl:col-start-3 xl:row-span-1 xl:row-start-1">
                    <figcaption class="mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                        Foto Selfie
                    </figcaption>
                    <img
                        v-if="tampilkanSelfie"
                        :src="selfieSrc"
                        class="aspect-[3/4] w-full rounded-lg border border-outline-variant/40 object-cover"
                        alt="Selfie peserta ujian"
                        loading="lazy"
                        @error="selfieGagal = true"
                    />
                    <div
                        v-else
                        class="flex aspect-[3/4] w-full items-center justify-center rounded-lg border border-dashed border-outline-variant/50 bg-surface-container-low px-2 text-center text-[10px] leading-tight text-text-muted"
                    >
                        Tidak ada foto
                    </div>
                </figure>
            </div>

            <div class="mt-4 grid grid-cols-1 rounded-xl bg-surface-container-low px-3.5 sm:grid-cols-3 sm:divide-x sm:divide-outline-variant/30">
                <div class="min-w-0 border-b border-outline-variant/30 py-2.5 last:border-b-0 sm:border-b-0 sm:px-3 sm:py-3 sm:first:pl-0 sm:last:pr-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                        Ujian
                    </p>
                    <p class="mt-1 truncate text-label-md font-medium text-text-heading" :title="judulUjian">
                        {{ judulUjian }}
                    </p>
                </div>
                <div class="min-w-0 border-b border-outline-variant/30 py-2.5 last:border-b-0 sm:border-b-0 sm:px-3 sm:py-3 sm:first:pl-0 sm:last:pr-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                        Pelanggaran
                    </p>
                    <p class="mt-1 text-label-md font-semibold" :class="kelasPelanggaran">
                        {{ jumlahPelanggaran }} / {{ batasPelanggaran }}
                    </p>
                </div>
                <div class="min-w-0 border-b border-outline-variant/30 py-2.5 last:border-b-0 sm:border-b-0 sm:px-3 sm:py-3 sm:first:pl-0 sm:last:pr-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-text-muted">
                        Selesai
                    </p>
                    <p class="mt-1 truncate text-label-md font-medium text-text-heading" :title="formatDateTime(selesaiPada)">
                        {{ formatDateTime(selesaiPada) }}
                    </p>
                </div>
            </div>
        </div>
    </BaseCard>
</template>
