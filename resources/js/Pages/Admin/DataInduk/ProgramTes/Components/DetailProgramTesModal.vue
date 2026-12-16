<script setup>
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import DetailField from '@/Components/Ui/DetailField.vue';
import DetailFieldRow from '@/Components/Ui/DetailFieldRow.vue';
import DetailModalShell from '@/Components/Ui/DetailModalShell.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';

defineProps({
    show: { type: Boolean, default: false },
    programTes: { type: Object, default: null },
});

const emit = defineEmits(['close']);

function ujianLabel(programTes) {
    const total = programTes?.ujian_count ?? 0;
    const aktif = programTes?.ujian_aktif_count ?? 0;

    return `${total} (${aktif} aktif)`;
}
</script>

<template>
    <DetailModalShell
        :show="show"
        title="Detail Program Tes"
        :subtitle="programTes?.nama || ''"
        @close="emit('close')"
    >
        <div v-if="programTes">
            <DetailFieldRow>
                <DetailField label="Kode" :value="programTes.kode || '—'" />
                <DetailField label="Batas Pelanggaran" :value="programTes.batas_pelanggaran ?? 3" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Section" :value="programTes.section_count ?? 0" />
                <DetailField label="Bank Soal" :value="programTes.bank_soal_count ?? 0" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Ujian" :value="ujianLabel(programTes)" />
                <DetailField label="Aturan Penilaian" :value="programTes.aturan_penilaian_count ?? 0" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Interpretasi Skor" :value="programTes.interpretasi_skor_count ?? 0" />
                <DetailField label="Status Aktif">
                    <BaseBadge :variant="programTes.aktif ? 'success' : 'neutral'">
                        {{ programTes.aktif ? 'Aktif' : 'Nonaktif' }}
                    </BaseBadge>
                </DetailField>
            </DetailFieldRow>

            <section class="pt-3">
                <p class="text-xs text-text-muted">Deskripsi</p>
                <RichTextViewer
                    v-if="programTes.deskripsi"
                    :content="programTes.deskripsi"
                    class="mt-1 text-sm leading-relaxed text-text-body"
                />
                <p v-else class="mt-1 text-sm text-text-muted">Belum ada deskripsi.</p>
            </section>
        </div>
    </DetailModalShell>
</template>
