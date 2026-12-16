<script setup>
import { computed } from 'vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import DetailField from '@/Components/Ui/DetailField.vue';
import DetailFieldRow from '@/Components/Ui/DetailFieldRow.vue';
import DetailModalShell from '@/Components/Ui/DetailModalShell.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';
import { formatProgramTes } from '@/constants/programTes';

const props = defineProps({
    show: { type: Boolean, default: false },
    section: { type: Object, default: null },
    policy: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const adaDeskripsi = computed(() => {
    const teks = String(props.section?.deskripsi || '')
        .replace(/<[^>]*>/g, ' ')
        .replace(/&nbsp;/g, ' ')
        .trim();

    return teks !== '';
});

const adaPetunjukPengerjaan = computed(() => {
    const teks = String(props.section?.petunjuk_pengerjaan || '')
        .replace(/<[^>]*>/g, ' ')
        .replace(/&nbsp;/g, ' ')
        .trim();

    return teks !== '';
});

function ketentuanLabel(value) {
    return {
        required: 'Wajib',
        optional: 'Opsional',
        forbidden: 'Terlarang',
    }[value] || '-';
}
</script>

<template>
    <DetailModalShell
        :show="show"
        title="Detail Section"
        :subtitle="section?.nama || ''"
        @close="emit('close')"
    >
        <div v-if="section">
            <DetailFieldRow>
                <DetailField label="Program Tes" :value="formatProgramTes(section.program_tes)" />
                <DetailField label="Kode" :value="section.kode || '—'" />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Urutan" :value="section.urutan ?? '—'" />
                <DetailField label="Durasi" :value="section.durasi_menit != null ? `${section.durasi_menit} menit` : '—'" />
            </DetailFieldRow>
            <template v-if="policy">
                <DetailFieldRow>
                    <DetailField label="Penggunaan Materi" :value="ketentuanLabel(policy.ketentuan_materi)" />
                    <DetailField label="Teks" :value="ketentuanLabel(policy.aturan_media?.text)" />
                </DetailFieldRow>
                <DetailFieldRow>
                    <DetailField label="Audio" :value="ketentuanLabel(policy.aturan_media?.audio)" />
                    <DetailField label="Gambar" :value="ketentuanLabel(policy.aturan_media?.image)" />
                </DetailFieldRow>
            </template>
            <DetailFieldRow v-else>
                <DetailField label="Aturan Materi Soal" value="Belum dikonfigurasi." />
            </DetailFieldRow>
            <DetailFieldRow>
                <DetailField label="Status Aktif">
                    <BaseBadge :variant="section.aktif ? 'success' : 'neutral'">
                        {{ section.aktif ? 'Aktif' : 'Nonaktif' }}
                    </BaseBadge>
                </DetailField>
                <DetailField label="Dipakai Ujian Aktif">
                    <BaseBadge :variant="section.dipakai_ujian_aktif ? 'warning' : 'neutral'">
                        {{ section.dipakai_ujian_aktif ? 'Ya' : 'Tidak' }}
                    </BaseBadge>
                </DetailField>
            </DetailFieldRow>

            <section class="pt-3">
                <p class="text-xs text-text-muted">Deskripsi</p>
                <RichTextViewer
                    v-if="adaDeskripsi"
                    :content="section.deskripsi"
                    class="mt-1 text-sm leading-relaxed text-text-body"
                />
                <p v-else class="mt-1 text-sm text-text-muted">Belum ada deskripsi.</p>
            </section>

            <section class="pt-3">
                <p class="text-xs text-text-muted">Petunjuk Pengerjaan</p>
                <RichTextViewer
                    v-if="adaPetunjukPengerjaan"
                    :content="section.petunjuk_pengerjaan"
                    class="mt-1 text-sm leading-relaxed text-text-body"
                />
                <p v-else class="mt-1 text-sm text-text-muted">Belum ada petunjuk pengerjaan.</p>
            </section>
        </div>
    </DetailModalShell>
</template>
