<script setup>
import { computed } from "vue";
import { Head } from "@inertiajs/vue3";
import TataLetakDasbor from "@/Layouts/TataLetakDasbor.vue";
import BaseButton from "@/Components/Base/BaseButton.vue";
import CertificateScore from "@/Components/Ujian/CertificateScore.vue";
import { IconPrinter } from "@tabler/icons-vue";

const props = defineProps({
    sertifikat: { type: Object, required: true },
    backUrl: { type: String, default: null },
});

const statusTampilan = computed(
    () => props.sertifikat.statusTampilan || props.sertifikat.status || "aktif",
);
const dicabut = computed(() => statusTampilan.value === "dicabut");
const kedaluwarsa = computed(() => statusTampilan.value === "kedaluwarsa");
const bolehCetak = computed(() => props.sertifikat.aktif === true);
const watermark = computed(() => {
    if (dicabut.value) return "DICABUT";
    if (kedaluwarsa.value) return "KEDALUWARSA";

    return null;
});

function cetakSertifikat() {
    window.print();
}
</script>

<template>
    <Head title="Sertifikat" />
    <TataLetakDasbor
        title="Sertifikat"
        subtitle="Sertifikat resmi hasil ujian"
        :back-href="backUrl"
        back-label="Kembali ke Sertifikat"
    >
        <template #header-actions>
            <BaseButton v-if="bolehCetak" type="button" @click="cetakSertifikat">
                <IconPrinter :size="18" /> Cetak Sertifikat
            </BaseButton>
        </template>

        <div
            v-if="!bolehCetak"
            class="mx-auto mb-4 w-full max-w-3xl rounded-2xl border px-4 py-3 text-label-md"
            :class="dicabut
                ? 'border-error-red/30 bg-error-container/30 text-on-error-container'
                : 'border-warning/30 bg-warning-container/30 text-on-warning-container'"
        >
            <p class="font-semibold">
                {{ dicabut ? 'Sertifikat ini telah dicabut.' : 'Sertifikat ini telah kedaluwarsa.' }}
            </p>
            <p v-if="dicabut && sertifikat.alasanPencabutan" class="mt-1">
                Alasan: {{ sertifikat.alasanPencabutan }}
            </p>
            <p v-else-if="kedaluwarsa" class="mt-1">
                Masa berlaku berakhir pada {{ sertifikat.validUntil }}.
            </p>
        </div>

        <div class="certificate-preview">
            <div v-if="watermark" class="certificate-watermark" aria-hidden="true">
                {{ watermark }}
            </div>
            <CertificateScore v-bind="sertifikat" />
        </div>
    </TataLetakDasbor>
</template>

<style scoped>
.certificate-preview {
    position: relative;
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
}

.certificate-watermark {
    position: absolute;
    inset: 0;
    z-index: 20;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    transform: rotate(-28deg);
    font-family: 'Urbanist', system-ui, sans-serif;
    font-size: clamp(3rem, 9vw, 9rem);
    font-weight: 900;
    letter-spacing: 0.12em;
    color: rgba(185, 28, 28, 0.18);
    white-space: nowrap;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

@media print {
    :global(html),
    :global(body) {
        margin: 0 !important;
        padding: 0 !important;
        background-color: #ffffff !important;
    }

    :global(body *) {
        visibility: hidden !important;
    }

    .certificate-preview,
    .certificate-preview :deep(*) {
        visibility: visible !important;
    }

    .certificate-preview {
        position: fixed;
        top: 50%;
        left: 50%;
        width: 100%;
        height: auto;
        margin: 0 !important;
        padding: 0 !important;
        page: certificate;
        break-inside: avoid;
        transform: translate(-50%, -50%);
    }

    :global(.min-h-screen) {
        display: block !important;
        height: auto !important;
        min-height: 0 !important;
        overflow: visible !important;
    }

    :global(.min-h-screen > aside),
    :global(.min-h-screen > nav) {
        display: none !important;
    }

    :global(main) {
        display: block !important;
        height: auto !important;
        overflow: visible !important;
    }

    :global(main > header) {
        display: none !important;
    }

    :global(.dashboard-scroll-area) {
        display: block !important;
        height: 0 !important;
        overflow: hidden !important;
    }
}
</style>
