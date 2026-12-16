<script setup>
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import DetailField from '@/Components/Ui/DetailField.vue';
import DetailFieldRow from '@/Components/Ui/DetailFieldRow.vue';
import DetailModalShell from '@/Components/Ui/DetailModalShell.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';

defineProps({
    show: { type: Boolean, default: false },
    partSoal: { type: Object, default: null },
});

const emit = defineEmits(['close']);
</script>

<template>
    <DetailModalShell
        :show="show"
        title="Detail Part Soal"
        :subtitle="partSoal?.nama || ''"
        @close="emit('close')"
    >
        <div v-if="partSoal">
            <DetailFieldRow>
                <DetailField label="Nama" :value="partSoal.nama || '—'" />
                <DetailField label="Bank Soal" :value="partSoal.bank_soal?.nama || '—'" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Section" :value="partSoal.section?.nama || '—'" />
                <DetailField label="Urutan" :value="partSoal.urutan ?? '—'" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Jumlah Soal" :value="partSoal.soal_count ?? 0" />
                <DetailField label="Status Aktif">
                    <BaseBadge :variant="partSoal.aktif ? 'success' : 'neutral'">
                        {{ partSoal.aktif ? 'Aktif' : 'Nonaktif' }}
                    </BaseBadge>
                </DetailField>
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Dipakai Ujian Aktif">
                    <BaseBadge :variant="partSoal.dipakai_ujian_aktif ? 'warning' : 'neutral'">
                        {{ partSoal.dipakai_ujian_aktif ? 'Ya' : 'Tidak' }}
                    </BaseBadge>
                </DetailField>
            </DetailFieldRow>

            <section class="pt-3">
                <p class="text-xs text-text-muted">Petunjuk Pengerjaan</p>
                <RichTextViewer
                    v-if="partSoal.petunjuk"
                    :content="partSoal.petunjuk"
                    class="mt-1 text-sm leading-relaxed text-text-body"
                />
                <p v-else class="mt-1 text-sm text-text-muted">Belum ada petunjuk pengerjaan.</p>
            </section>
        </div>

        <div v-else class="py-6 text-center text-sm text-text-muted">
            Data part soal tidak tersedia.
        </div>
    </DetailModalShell>
</template>
