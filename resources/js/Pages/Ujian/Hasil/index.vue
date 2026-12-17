<script setup>
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import {
    IconAlertTriangle,
    IconBook,
    IconCertificate,
    IconChartBar,
    IconHeadphones,
    IconPrinter,
} from '@tabler/icons-vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import AppTabs from '@/Components/Ui/AppTabs.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';

const props = defineProps({
    sesi: { type: Object, required: true },
    ujian: { type: Object, required: true },
    skor: { type: Object, required: true },
    sections: { type: Array, default: () => [] },
    review: { type: Array, default: () => [] },
    sertifikat: { type: Object, default: null },
    backUrl: { type: String, default: null },
    backLabel: { type: String, default: 'Dasbor' },
    adminPreview: { type: Boolean, default: false },
});

const lulus = computed(() => props.skor.lulus);
const showPeringatanPelanggaran = ref(
    !props.adminPreview
    && Boolean(props.sesi?.ditandai)
    && !props.sesi?.status_tinjauan,
);

function tutupPeringatanPelanggaran() {
    showPeringatanPelanggaran.value = false;
}

const statusLabel = computed(() => {
    if (lulus.value === true) return 'Lulus';
    if (lulus.value === false) return 'Tidak Lulus';

    return 'Belum Dinilai';
});

const statusVariant = computed(() => {
    if (lulus.value === true) return 'success';
    if (lulus.value === false) return 'danger';

    return 'neutral';
});

function sectionIcon(nama) {
    const label = String(nama || '').toLowerCase();

    if (label.includes('listening')) return IconHeadphones;
    if (label.includes('reading')) return IconBook;

    return IconChartBar;
}

function formatDate(value) {
    if (!value) return '-';

    return new Date(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatDateTime(value) {
    if (!value) return '-';

    return new Date(value).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatSkor(value) {
    if (value === null || value === undefined) return '-';

    return Number(value).toLocaleString('id-ID', {
        maximumFractionDigits: 1,
    });
}

const opsiList = ['A', 'B', 'C', 'D'];

const reviewGroups = computed(() => {
    const groups = [];
    const petaSection = new Map();

    for (const item of props.review) {
        const kunciSection = item.section_id || item.section_nama;

        if (!petaSection.has(kunciSection)) {
            const group = {
                key: kunciSection,
                nama: item.section_nama || 'Section',
                soal: [],
                benar: 0,
            };

            petaSection.set(kunciSection, group);
            groups.push(group);
        }

        const group = petaSection.get(kunciSection);
        group.soal.push(item);

        if (item.benar) {
            group.benar++;
        }
    }

    return groups;
});

const activeReviewTab = ref(null);

const reviewTabs = computed(() => reviewGroups.value.map((group) => ({
    value: group.key,
    label: `${group.nama} (${group.benar}/${group.soal.length})`,
})));

const activeReviewGroup = computed(
    () => reviewGroups.value.find((group) => group.key === activeReviewTab.value)
        ?? reviewGroups.value[0]
        ?? null,
);

watch(reviewGroups, (groups) => {
    if (!groups.some((group) => group.key === activeReviewTab.value)) {
        activeReviewTab.value = groups[0]?.key ?? null;
    }
}, { immediate: true });

const totalReviewBenar = computed(
    () => props.review.filter((item) => item.benar).length,
);

const tampilkanKunci = computed(() => props.ujian.tampilkan_kunci === true);

function jawabanPeserta(item) {
    return item.jawaban_peserta ? String(item.jawaban_peserta).toUpperCase() : '';
}

function opsiTeks(item, kunci) {
    return item[`pilihan_${kunci.toLowerCase()}`] ?? '';
}

function kunciJawaban(item, kunci) {
    return String(item.kunci_jawaban || '').toUpperCase() === kunci;
}

function opsiClass(item, kunci) {
    if (tampilkanKunci.value && kunciJawaban(item, kunci)) {
        return 'border-success/50 bg-success-container/30';
    }

    if (jawabanPeserta(item) !== kunci) {
        return 'border-outline-variant/30 bg-surface-container-lowest';
    }

    return item.benar
        ? 'border-success/50 bg-success-container/30'
        : 'border-error-red/40 bg-error-container/30';
}

function statusReviewLabel(item) {
    if (item.benar) return 'Benar';
    if (jawabanPeserta(item)) return 'Salah';

    return 'Tidak dijawab';
}

function statusReviewVariant(item) {
    if (item.benar) return 'success';
    if (jawabanPeserta(item)) return 'danger';

    return 'warning';
}
</script>

<template>
    <Head :title="adminPreview ? 'Pratinjau Hasil Ujian' : 'Hasil Ujian'" />

    <TataLetakDasbor
        :title="adminPreview ? 'Pratinjau Hasil Ujian' : 'Hasil Ujian'"
        :back-href="backUrl || route('dasbor')"
        :back-label="backLabel"
    >
        <div class="w-full space-y-3">
            <BaseCard padding="p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-label-md text-text-muted">
                            {{ ujian.program_tes || '-' }}
                        </p>
                        <h1 class="mt-0.5 break-words text-title-lg font-semibold text-text-heading">
                            {{ ujian.judul || 'Ujian' }}
                        </h1>
                        <p class="mt-0.5 text-label-md text-text-muted">
                            Dikumpulkan {{ formatDateTime(sesi.diserahkan_pada) }}
                        </p>
                        <div
                            v-if="skor.tingkat_cefr || skor.label_tingkat"
                            class="mt-2 flex flex-wrap items-center gap-1.5"
                        >
                            <BaseBadge variant="pastel-blue">CEFR {{ skor.tingkat_cefr || '-' }}</BaseBadge>
                            <span class="text-label-md font-medium text-text-heading">{{ skor.label_tingkat || '' }}</span>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-col items-start gap-1 sm:items-end">
                        <BaseBadge :variant="statusVariant">{{ statusLabel }}</BaseBadge>
                        <p class="text-headline-md font-bold text-text-heading">
                            {{ formatSkor(skor.total) }}<span class="text-body-md font-normal text-text-muted">/{{ formatSkor(skor.total_maksimum) }}</span>
                        </p>
                        <p class="text-label-md text-text-muted">Total Skor</p>
                    </div>
                </div>

                <p v-if="skor.deskripsi_tingkat" class="mt-2 text-label-md text-text-muted">
                    {{ skor.deskripsi_tingkat }}
                </p>

                <div v-if="sections.length" class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <div
                        v-for="section in sections"
                        :key="section.nama"
                        class="flex items-center justify-between gap-3 rounded-xl bg-surface-container-low px-3 py-2"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <component
                                :is="sectionIcon(section.nama)"
                                :size="18"
                                class="shrink-0 text-text-muted"
                            />
                            <div class="min-w-0">
                                <p class="truncate text-label-md font-semibold text-text-heading">
                                    {{ section.nama }}
                                </p>
                                <p class="text-label-md text-text-muted">
                                    {{ section.manual ? 'Nilai manual' : `${section.jumlah_benar}/${section.jumlah_soal} benar` }}
                                </p>
                            </div>
                        </div>
                        <p class="shrink-0 text-title-md font-bold tabular-nums text-text-heading">
                            {{ formatSkor(section.skor) }}
                        </p>
                    </div>
                </div>
                <p v-else class="mt-3 text-label-md text-text-muted">
                    Rincian section belum tersedia.
                </p>

                <div class="mt-3 border-t border-outline-variant/40 pt-3">
                    <div v-if="sertifikat" class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <IconCertificate :size="18" class="shrink-0 text-text-muted" />
                            <div class="min-w-0">
                                <p class="text-label-md font-semibold text-text-heading">Sertifikat</p>
                                <p class="text-label-md text-text-muted">
                                    No. {{ sertifikat.nomor_sertifikat }} · Terbit {{ formatDate(sertifikat.diterbitkan_pada) }} · Berlaku hingga {{ formatDate(sertifikat.berlaku_hingga) }}
                                </p>
                            </div>
                        </div>
                        <BaseButton
                            v-if="!adminPreview"
                            :href="route('ujian.sertifikat.detail', sertifikat.id)"
                            variant="secondary"
                            size="xs"
                            class="shrink-0"
                        >
                            <IconPrinter :size="14" /> Lihat Sertifikat
                        </BaseButton>
                    </div>

                    <div v-else-if="skor.lulus === true && ujian.mode === 'official'" class="flex items-start gap-2">
                        <IconAlertTriangle :size="18" class="mt-0.5 shrink-0 text-warning" />
                        <p v-if="sesi.ditandai && !sesi.status_tinjauan" class="text-label-md text-text-muted">
                            Menunggu tinjauan pengawas. Sertifikat akan diterbitkan setelah keputusan tinjauan.
                        </p>
                        <p v-else class="text-label-md text-text-muted">
                            Hasil dinyatakan lulus, tetapi sertifikat belum berhasil diterbitkan. Hubungi admin.
                        </p>
                    </div>

                    <div v-else-if="ujian.mode === 'tryout'" class="flex items-start gap-2">
                        <IconCertificate :size="18" class="mt-0.5 shrink-0 text-text-muted" />
                        <p class="text-label-md text-text-muted">
                            Try Out tidak menerbitkan sertifikat resmi.
                        </p>
                    </div>

                    <div v-else class="flex items-start gap-2">
                        <IconCertificate :size="18" class="mt-0.5 shrink-0 text-text-muted" />
                        <p class="text-label-md text-text-muted">
                            Sertifikat hanya diterbitkan untuk peserta yang lulus ujian resmi.
                        </p>
                    </div>
                </div>
            </BaseCard>

            <section v-if="review.length" class="space-y-3">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-title-lg font-semibold text-text-heading">Review Jawaban</h2>
                        <p class="mt-1 text-label-md text-text-muted">
                            <template v-if="tampilkanKunci">
                                Lihat jawaban Anda dan kunci jawaban tryout pada setiap soal.
                            </template>
                            <template v-else>
                                Lihat jawaban yang Anda pilih pada setiap soal. Kunci jawaban tidak ditampilkan.
                            </template>
                        </p>
                    </div>
                    <BaseBadge variant="pastel-blue">
                        {{ totalReviewBenar }}/{{ review.length }} benar
                    </BaseBadge>
                </div>

                <AppTabs
                    variant="underline"
                    :tabs="reviewTabs"
                    :model-value="activeReviewTab"
                    @update:model-value="activeReviewTab = $event"
                />

                <div v-if="activeReviewGroup" class="space-y-3">
                    <div>
                        <h3 class="text-title-lg font-semibold text-text-heading">
                            {{ activeReviewGroup.nama }}
                        </h3>
                        <p class="text-label-md text-text-muted">
                            {{ activeReviewGroup.benar }}/{{ activeReviewGroup.soal.length }} benar
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
                        <article
                            v-for="item in activeReviewGroup.soal"
                            :key="item.soal_id"
                            class="rounded-2xl border border-outline-variant/30 bg-surface-white p-4"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-label-md font-semibold text-text-heading">
                                    Soal {{ item.nomor }}
                                </span>
                                <span class="text-label-md text-text-muted">
                                    {{ item.part_nama }}
                                </span>
                                <BaseBadge
                                    class="ml-auto"
                                    :variant="statusReviewVariant(item)"
                                >
                                    {{ statusReviewLabel(item) }}
                                </BaseBadge>
                            </div>

                            <RichTextViewer
                                :content="item.teks_soal"
                                class="mt-2 text-body-md leading-relaxed [&_.rich-text-content_p]:mb-2 [&_.rich-text-content_p:last-child]:mb-0"
                            />

                            <p v-if="item.materi_judul" class="mt-2 text-label-md text-text-muted">
                                Materi: {{ item.materi_judul }}
                            </p>

                            <div class="mt-3 space-y-2">
                                <div
                                    v-for="kunci in opsiList"
                                    :key="kunci"
                                    class="flex items-start gap-2 rounded-xl border px-3 py-2 text-body-md text-text-body"
                                    :class="opsiClass(item, kunci)"
                                >
                                    <span class="font-semibold text-text-heading">{{ kunci }}.</span>
                                    <span class="min-w-0 flex-1">{{ opsiTeks(item, kunci) }}</span>
                                    <span
                                        v-if="tampilkanKunci && kunciJawaban(item, kunci) && jawabanPeserta(item) !== kunci"
                                        class="shrink-0 text-label-md font-semibold text-success"
                                    >
                                        Kunci Jawaban
                                    </span>
                                    <span
                                        v-if="jawabanPeserta(item) === kunci"
                                        class="shrink-0 text-label-md font-semibold"
                                        :class="item.benar ? 'text-success' : 'text-error-red'"
                                    >
                                        Jawaban Anda
                                    </span>
                                </div>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-outline-variant/30 pt-2 text-label-md">
                                <span class="text-text-muted">Jawaban Anda:</span>
                                <span class="font-semibold text-text-heading">
                                    {{ jawabanPeserta(item) || 'Tidak dijawab' }}
                                </span>
                                <template v-if="tampilkanKunci">
                                    <span class="text-text-muted sm:ml-2">Kunci Jawaban:</span>
                                    <span class="font-semibold text-success">
                                        {{ item.kunci_jawaban || '-' }}
                                    </span>
                                </template>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </div>
    </TataLetakDasbor>

    <BaseModal
        :show="showPeringatanPelanggaran"
        max-width="md"
        fit-content
        :closeable="false"
        aria-labelledby="peringatan-pelanggaran-title"
        @close="tutupPeringatanPelanggaran"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-8 pb-0 pt-4 text-center">
                    <BaseIconBadge :size="64" variant="warning" class="mx-auto mb-5">
                        <IconAlertTriangle :size="30" stroke="1.5" aria-hidden="true" />
                    </BaseIconBadge>
                    <h2
                        id="peringatan-pelanggaran-title"
                        class="mb-2 text-headline-md font-bold text-text-heading"
                    >
                        Menunggu Keputusan Admin
                    </h2>
                    <p class="mb-2 text-body-md text-text-body">
                        Anda telah menyelesaikan ujian, tetapi terdeteksi pelanggaran saat pengerjaan.
                    </p>
                    <p class="mb-4 text-label-md text-error-red">
                        Hasil ujian Anda sedang menunggu tinjauan dan keputusan admin sebelum dinyatakan sah.
                    </p>
                </div>
            </BaseModalHeader>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex justify-center px-8 py-3">
                    <BaseButton size="sm" type="button" @click="tutupPeringatanPelanggaran">
                        Mengerti
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
