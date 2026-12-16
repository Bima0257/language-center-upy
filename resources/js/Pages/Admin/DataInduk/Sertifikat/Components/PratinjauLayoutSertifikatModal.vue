<script setup>
import { IconX } from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseIconButton from '@/Components/Base/BaseIconButton.vue';
import BaseModal from '@/Components/Base/BaseModal.vue';
import BaseModalFooter from '@/Components/Base/BaseModalFooter.vue';
import BaseModalHeader from '@/Components/Base/BaseModalHeader.vue';
import CertificateScore from '@/Components/Ujian/CertificateScore.vue';

defineProps({
    show: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const sertifikatContoh = {
    certificateNo: '0001/EPT/PB.UPY/XII/2026',
    issueDate: '14 December 2026',
    testTakerName: 'Nama Peserta Contoh',
    studentId: '20260001',
    listeningScore: 174,
    readingScore: 186,
    totalScore: 360,
    cefrLevel: 'B2-',
    cefrTitle: 'Very Good',
    cefrDescription: 'Independent User',
    testDate: '10 December 2026',
    studyProgram: 'Informatika',
    faculty: 'Fakultas Sains Teknologi',
    testMode: 'Paper',
    administrationDate: '24 November 2026',
    headName: 'Rudha Widagsa, Ph.D.',
    headNidn: '0502018501',
    institutionName: 'Language Center Universitas PGRI Yogyakarta',
    institutionAddress: 'Jl. PGRI I No. 117, Sonosewu, Bantul, D.I. Yogyakarta 55182',
    judulUjian: 'Ujian Resmi EPT',
    qrDataUri: '/assets/certificate/qr-contoh.svg',
};
</script>

<template>
    <BaseModal
        :show="show"
        max-width="5xl"
        aria-labelledby="pratinjau-layout-sertifikat-title"
        @close="emit('close')"
    >
        <template #header>
            <BaseModalHeader>
                <div class="flex items-start justify-between gap-4 px-6 py-4">
                    <div>
                        <h2
                            id="pratinjau-layout-sertifikat-title"
                            class="text-title-lg font-semibold text-text-heading"
                        >
                            Pratinjau Layout Sertifikat
                        </h2>
                        <p class="mt-1 text-body-md text-text-muted">
                            Contoh tampilan layout sertifikat. Data yang ditampilkan hanya sampel.
                        </p>
                    </div>
                    <BaseIconButton
                        :size="36"
                        aria-label="Tutup pratinjau layout sertifikat"
                        @click="emit('close')"
                    >
                        <IconX :size="20" />
                    </BaseIconButton>
                </div>
            </BaseModalHeader>
        </template>

        <div class="overflow-auto bg-surface-container-low p-4">
            <div class="mx-auto min-w-[900px] max-w-5xl">
                <CertificateScore v-bind="sertifikatContoh" />
            </div>
        </div>

        <template #footer>
            <BaseModalFooter>
                <div class="flex items-center justify-end px-6 py-3">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        size="sm"
                        @click="emit('close')"
                    >
                        Tutup
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
