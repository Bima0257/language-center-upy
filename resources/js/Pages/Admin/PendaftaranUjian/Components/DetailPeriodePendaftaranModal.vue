<script setup>
import { computed } from 'vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import DetailField from '@/Components/Ui/DetailField.vue';
import DetailFieldRow from '@/Components/Ui/DetailFieldRow.vue';
import DetailModalShell from '@/Components/Ui/DetailModalShell.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    periode: { type: Object, default: null },
    canEdit: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'edit']);

const statusPeriode = computed(() => props.periode?.status_pendaftaran || '');

const catatanTampilan = computed(() => {
    const catatan = props.periode?.catatan || '';

    if (!catatan) return '';

    return /<[a-z][\s\S]*>/i.test(catatan) ? catatan : catatan.replace(/\n/g, '<br>');
});

const adaCatatan = computed(() => catatanTampilan.value.replace(/<[^>]*>/g, '').trim() !== '');

function formatDateTime(tanggal, jam) {
    if (!tanggal) return '-';

    const tanggalTampil = new Date(tanggal).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    return `${tanggalTampil} · ${jam ? String(jam).substring(0, 5) : '-'}`;
}

function formatDate(value) {
    return value
        ? new Date(value).toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        })
        : '-';
}

function statusLabel(value) {
    return {
        upcoming: 'Akan Dibuka',
        open: 'Sedang Dibuka',
        closed: 'Ditutup',
        inactive: 'Nonaktif',
    }[value] || value;
}

function statusVariant(value) {
    return {
        upcoming: 'pastel-blue',
        open: 'success',
        closed: 'warning',
        inactive: 'neutral',
    }[value] || 'neutral';
}
</script>

<template>
    <DetailModalShell
        :show="props.show"
        title="Detail Periode Pendaftaran"
        :subtitle="props.periode?.nama || ''"
        @close="emit('close')"
    >
        <div v-if="props.periode">
            <DetailFieldRow>
                <DetailField
                    label="Program Tes"
                    :value="props.periode.periode_ujian?.ujian?.program_tes?.nama || '-'"
                />
                <DetailField label="Ujian" :value="props.periode.periode_ujian?.ujian?.judul || '-'" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField
                    label="Dibuka pada"
                    :value="formatDateTime(props.periode.tanggal_dibuka, props.periode.jam_dibuka)"
                />
                <DetailField
                    label="Ditutup pada"
                    :value="formatDateTime(props.periode.tanggal_ditutup, props.periode.jam_ditutup)"
                />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField
                    label="Pelaksanaan Ujian"
                    :value="`${formatDate(props.periode.periode_ujian?.tanggal_mulai)} - ${formatDate(props.periode.periode_ujian?.tanggal_selesai)}`"
                />
                <DetailField label="Jumlah Jadwal" :value="props.periode.slot_ujian_count ?? 0" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Status Pendaftaran">
                    <BaseBadge :variant="statusVariant(statusPeriode)">
                        {{ statusLabel(statusPeriode) }}
                    </BaseBadge>
                </DetailField>
            </DetailFieldRow>

            <section v-if="adaCatatan" class="pt-3">
                <p class="text-xs text-text-muted">Catatan</p>
                <RichTextViewer :content="catatanTampilan" class="mt-1 text-sm text-text-body" />
            </section>
        </div>

        <template #footer>
            <BaseButton variant="secondary" size="sm" @click="emit('close')">
                Tutup
            </BaseButton>
            <BaseButton v-if="props.canEdit" variant="primary" size="sm" @click="emit('edit')">
                Edit
            </BaseButton>
        </template>
    </DetailModalShell>
</template>
