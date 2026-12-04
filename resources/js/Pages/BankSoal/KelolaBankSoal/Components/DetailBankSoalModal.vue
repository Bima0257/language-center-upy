<script setup>
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import DetailField from '@/Components/Ui/DetailField.vue';
import DetailFieldRow from '@/Components/Ui/DetailFieldRow.vue';
import DetailModalShell from '@/Components/Ui/DetailModalShell.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';
import { formatProgramTes } from '@/constants/programTes';

defineProps({
    show: { type: Boolean, default: false },
    bankSoal: { type: Object, default: null },
});

const emit = defineEmits(['close']);
</script>

<template>
    <DetailModalShell
        :show="show"
        title="Detail Bank Soal"
        :subtitle="bankSoal?.nama || ''"
        @close="emit('close')"
    >
        <div v-if="bankSoal">
            <DetailFieldRow>
                <DetailField label="Program Tes" :value="formatProgramTes(bankSoal.program_tes)" />
                <DetailField label="Jumlah Soal" :value="bankSoal.soal_count ?? 0" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Part Soal" :value="bankSoal.part_soal_count ?? 0" />
                <DetailField label="Materi Soal" :value="bankSoal.materi_soal_count ?? 0" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Part Ujian" :value="bankSoal.part_ujian_count ?? 0" />
                <DetailField label="Total Section Aktif" :value="bankSoal.program_tes?.section_aktif_count ?? 0" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Status Aktif">
                    <BaseBadge :variant="bankSoal.aktif ? 'success' : 'neutral'">
                        {{ bankSoal.aktif ? 'Aktif' : 'Nonaktif' }}
                    </BaseBadge>
                </DetailField>
            </DetailFieldRow>

            <section class="pt-3">
                <p class="text-xs text-text-muted">Deskripsi</p>
                <RichTextViewer
                    v-if="bankSoal.deskripsi"
                    :content="bankSoal.deskripsi"
                    class="mt-1 text-sm leading-relaxed text-text-body"
                />
                <p v-else class="mt-1 text-sm text-text-muted">Belum ada deskripsi.</p>
            </section>
        </div>
    </DetailModalShell>
</template>
