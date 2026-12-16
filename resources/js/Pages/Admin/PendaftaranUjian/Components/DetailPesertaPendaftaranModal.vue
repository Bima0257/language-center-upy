<script setup>
import { computed } from 'vue';
import { IconExternalLink } from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import DetailField from '@/Components/Ui/DetailField.vue';
import DetailFieldRow from '@/Components/Ui/DetailFieldRow.vue';
import DetailModalShell from '@/Components/Ui/DetailModalShell.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';
import { statusPendaftaranLabel, statusPendaftaranVariant } from '@/constants/statusPendaftaran';
import {
    jenisPesertaIdentitasLabel,
    jenisPesertaLabel,
} from '@/constants/jenisPeserta';

const props = defineProps({
    show: { type: Boolean, default: false },
    pendaftaran: { type: Object, default: null },
    showExamContext: { type: Boolean, default: false },
});

defineEmits(['close']);

const pengguna = computed(() => props.pendaftaran?.pengguna ?? null);
const profil = computed(() => pengguna.value?.profil_peserta ?? null);
const jenis = computed(() => profil.value?.jenis_peserta ?? null);
const slot = computed(() => props.pendaftaran?.slot_ujian ?? null);
const periode = computed(() => slot.value?.periode_ujian ?? null);
const ujian = computed(() => periode.value?.ujian ?? null);
const programTes = computed(() => ujian.value?.program_tes ?? null);

const identitasLabel = computed(() => jenisPesertaIdentitasLabel[jenis.value] || 'Identitas');
const status = computed(() => props.pendaftaran?.status ?? null);
const diprosesOleh = computed(() => props.pendaftaran?.diproses_oleh ?? null);
const buktiKosongLabel = computed(() => (status.value === 'pending' ? 'Belum diunggah' : 'Tidak tersedia'));
const buktiMeta = computed(() => {
    const nama = props.pendaftaran?.nama_asli_bukti_pembayaran;
    const ukuran = Number(props.pendaftaran?.ukuran_bukti_pembayaran || 0);
    const ukuranTeks = ukuran > 0
        ? (ukuran >= 1024 * 1024
            ? `${(ukuran / (1024 * 1024)).toFixed(1)} MB`
            : `${Math.max(1, Math.round(ukuran / 1024))} KB`)
        : '';

    return [nama, ukuranTeks].filter(Boolean).join(' · ');
});
const catatanAdmin = computed(() => {
    const catatan = (props.pendaftaran?.catatan_admin || '').trim();

    if (!catatan) return '';

    return /<[a-z][\s\S]*>/i.test(catatan) ? catatan : catatan.replace(/\n/g, '<br>');
});

function formatDate(value) {
    return value
        ? new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
        : '-';
}

function formatDateTime(value) {
    return value
        ? new Date(value).toLocaleString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        })
        : '-';
}

function formatTimeRange(slotData) {
    const mulai = slotData?.waktu_mulai?.substring(0, 5) || '-';
    const selesai = slotData?.waktu_selesai?.substring(0, 5) || '-';

    return `${mulai} - ${selesai}`;
}

function evidenceUrl(path) {
    return path ? `/media-privat/${path}` : null;
}
</script>

<template>
    <DetailModalShell
        :show="props.show"
        max-width="4xl"
        title="Detail Pendaftaran"
        :subtitle="pengguna ? `${pengguna.name || '-'}${pengguna.email ? ` · ${pengguna.email}` : ''}` : ''"
        @close="$emit('close')"
    >
        <div v-if="props.pendaftaran">
            <DetailFieldRow>
                <DetailField
                    label="Jenis Peserta"
                    :value="jenis ? (jenisPesertaLabel[jenis] || jenis) : '—'"
                />
                <DetailField :label="identitasLabel" :value="profil?.nomor_identitas || '—'" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Tanggal Ujian" :value="formatDate(slot?.tanggal)" />
                <DetailField label="Waktu" :value="formatTimeRange(slot)" />
            </DetailFieldRow>
            <DetailFieldRow v-if="props.showExamContext">
                <DetailField label="Ujian" :value="ujian?.judul || '—'" />
                <DetailField label="Program Tes" :value="programTes?.nama || '—'" />
            </DetailFieldRow>
            <DetailFieldRow v-if="props.showExamContext">
                <DetailField label="Periode" :value="periode?.judul || '—'" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Status Pendaftaran">
                    <BaseBadge v-if="status" :variant="statusPendaftaranVariant(status)">
                        {{ statusPendaftaranLabel(status) }}
                    </BaseBadge>
                    <span v-else class="text-sm text-text-muted">—</span>
                </DetailField>
            </DetailFieldRow>
            <DetailFieldRow v-if="props.pendaftaran.diproses_pada">
                <DetailField label="Diproses Oleh" :value="diprosesOleh?.name || 'Sistem'" />
                <DetailField label="Diproses Pada" :value="formatDateTime(props.pendaftaran.diproses_pada)" />
            </DetailFieldRow>

            <section class="pt-3">
                <p class="text-xs text-text-muted">Bukti Pembayaran</p>
                <a
                    v-if="evidenceUrl(props.pendaftaran.lokasi_bukti_pembayaran)"
                    :href="evidenceUrl(props.pendaftaran.lokasi_bukti_pembayaran)"
                    target="_blank"
                    rel="noopener"
                    class="mt-1 inline-flex items-center gap-1 text-sm font-semibold text-secondary hover:underline"
                >
                    Lihat file
                    <IconExternalLink :size="14" />
                </a>
                <p v-else class="mt-1 text-sm text-text-muted">{{ buktiKosongLabel }}</p>
                <p v-if="buktiMeta" class="mt-1 text-xs text-text-muted">{{ buktiMeta }}</p>
            </section>

            <section v-if="catatanAdmin" class="border-t border-outline-variant/30 pt-3">
                <p class="text-xs text-text-muted">Catatan Admin</p>
                <RichTextViewer :content="catatanAdmin" class="mt-1 text-sm text-text-body" />
            </section>
        </div>

        <div v-else class="py-6 text-center text-sm text-text-muted">
            Data pendaftaran tidak tersedia.
        </div>
    </DetailModalShell>
</template>
