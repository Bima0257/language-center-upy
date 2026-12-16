<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    IconAlertTriangle,
    IconCircleCheck,
    IconCircleX,
    IconExternalLink,
    IconEye,
    IconFileSearch,
    IconLoader2,
    IconPrinter,
    IconQrcode,
    IconRefresh,
    IconX,
} from '@tabler/icons-vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import CertificateScore from '@/Components/Ujian/CertificateScore.vue';
import PemindaiQrSertifikat from '@/Components/Sertifikat/PemindaiQrSertifikat.vue';
import FormCekSertifikat from './Components/FormCekSertifikat.vue';

const props = defineProps({
    token: { type: String, default: null },
    nomor: { type: String, default: '' },
    tokenVerifikasi: { type: String, default: null },
    sertifikatId: { type: String, default: null },
    preview: { type: Object, default: null },
    sertifikat: { type: Object, default: null },
});

const page = usePage();
const canPrint = computed(() => (page.props.auth?.permissions || []).includes('admin.sertifikat.cetak'));

const tabAktif = ref(props.nomor !== '' && props.token === null ? 'manual' : 'scan');
const tabItems = [
    { value: 'scan', label: 'Scan QR', icon: IconQrcode },
    { value: 'manual', label: 'Cek Manual', icon: IconFileSearch },
];
const memeriksa = ref(false);
const errorJaringan = ref(false);
const showPreview = ref(false);
const scanKey = ref(0);

let upayaTerakhir = null;
let dibatalkan = false;

const adaPencarian = computed(() => props.token !== null || props.nomor !== '');
const dicabut = computed(() => props.sertifikat?.status === 'dicabut');
const aktif = computed(() => Boolean(props.sertifikat?.aktif));
const statusHeading = computed(() => {
    if (dicabut.value) {
        return 'Sertifikat Tidak Valid';
    }

    return aktif.value ? 'Sertifikat Valid' : 'Sertifikat Kedaluwarsa';
});
const statusDescription = computed(() => {
    if (dicabut.value) {
        const alasan = props.sertifikat?.alasan_pencabutan;

        return alasan
            ? `Sertifikat telah dicabut. ${alasan}`
            : 'Sertifikat telah dicabut dan tidak lagi berlaku.';
    }

    if (aktif.value) {
        return 'Sertifikat ini terdaftar dan telah terverifikasi.';
    }

    return `Masa berlaku sertifikat telah berakhir pada ${props.sertifikat?.berlaku_hingga}.`;
});
const statusBoxClass = computed(() => {
    if (dicabut.value) {
        return 'bg-error-container text-on-error-container';
    }

    return aktif.value
        ? 'bg-success-container text-on-success-container'
        : 'bg-warning-container text-on-warning-container';
});
const statusIcon = computed(() => {
    if (dicabut.value) {
        return IconCircleX;
    }

    return aktif.value ? IconCircleCheck : IconAlertTriangle;
});
const previewWatermark = computed(() => {
    if (props.preview?.statusTampilan === 'dicabut') {
        return 'DICABUT';
    }

    if (props.preview?.statusTampilan === 'kedaluwarsa') {
        return 'KEDALUWARSA';
    }

    return null;
});

function jalankanPemeriksaan(url, data, upaya) {
    if (memeriksa.value) {
        return;
    }

    upayaTerakhir = upaya;
    memeriksa.value = true;
    errorJaringan.value = false;
    dibatalkan = false;

    let sukses = false;

    router.get(url, data, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            sukses = true;
        },
        onCancel: () => {
            dibatalkan = true;
        },
        onFinish: () => {
            memeriksa.value = false;

            if (!sukses && !dibatalkan) {
                errorJaringan.value = true;
            }
        },
    });
}

function cari(nomor) {
    tabAktif.value = 'manual';

    jalankanPemeriksaan(
        route('admin.sertifikat.scan'),
        { nomor },
        { tipe: 'nomor', nilai: nomor },
    );
}

function tanganiToken(token) {
    tabAktif.value = 'scan';

    jalankanPemeriksaan(
        route('admin.sertifikat.scan', { token }),
        {},
        { tipe: 'token', nilai: token },
    );
}

function cobaLagi() {
    if (upayaTerakhir?.tipe === 'token') {
        tanganiToken(upayaTerakhir.nilai);

        return;
    }

    if (upayaTerakhir?.tipe === 'nomor') {
        cari(upayaTerakhir.nilai);

        return;
    }

    cekSertifikatLain();
}

function cekSertifikatLain() {
    scanKey.value += 1;
    memeriksa.value = false;
    errorJaringan.value = false;
    showPreview.value = false;
    upayaTerakhir = null;

    router.get(route('admin.sertifikat.scan'), {}, {
        preserveScroll: true,
        preserveState: true,
    });
}

function tutupPreview() {
    showPreview.value = false;
}
</script>

<template>
    <Head title="Cek Sertifikat" />

    <TataLetakDasbor
        title="Cek Sertifikat"
        subtitle="Periksa masa berlaku dan keaslian sertifikat"
    >
        <div class="w-full">
            <div
                class="rounded-xl border border-outline-variant/40 bg-surface-white"
            >
                <div class="pt-3">
                    <BaseTabs
                        v-model="tabAktif"
                        :items="tabItems"
                        size="lg"
                        variant="underline"
                        aria-label="Metode cek sertifikat"
                    />
                </div>

                <div
                    class="grid overflow-hidden rounded-b-xl lg:grid-cols-2"
                >
                    <div
                        class="p-4 sm:p-5 lg:border-r lg:border-outline-variant/40"
                    >
                        <template v-if="tabAktif === 'scan'">
                            <div>
                                <h2
                                    class="text-title-lg font-bold text-text-heading"
                                >
                                    Scan QR Sertifikat
                                </h2>
                                <p class="mt-1.5 text-label-md text-text-muted">
                                    Arahkan kamera ke QR code pada sertifikat.
                                </p>
                            </div>
                            <div class="mt-4">
                                <PemindaiQrSertifikat
                                    :key="scanKey"
                                    compact
                                    :auto-start="false"
                                    @terdeteksi="tanganiToken"
                                />
                            </div>
                        </template>

                        <template v-else>
                            <div>
                                <h2
                                    class="text-title-lg font-bold text-text-heading"
                                >
                                    Cek Sertifikat Manual
                                </h2>
                                <p class="mt-1.5 text-label-md text-text-muted">
                                    Masukkan nomor sertifikat untuk memeriksa
                                    keasliannya.
                                </p>
                            </div>
                            <div class="mt-4">
                                <FormCekSertifikat
                                    flat
                                    :nomor="nomor"
                                    :mencari="memeriksa"
                                    @cari="cari"
                                />
                            </div>
                        </template>
                    </div>

                    <div
                        class="flex flex-col border-t border-outline-variant/40 bg-surface-container-lowest p-4 sm:p-5 lg:border-t-0"
                    >
                        <template v-if="memeriksa">
                            <div
                                class="flex flex-1 flex-col items-center justify-center gap-3 text-center"
                                role="status"
                            >
                                <IconLoader2
                                    :size="28"
                                    class="animate-spin text-primary"
                                    aria-hidden="true"
                                />
                                <p class="text-label-md text-text-muted">
                                    Sedang memeriksa sertifikat...
                                </p>
                            </div>
                        </template>

                        <template v-else-if="errorJaringan">
                            <div
                                class="flex flex-1 flex-col items-center justify-center text-center"
                                role="alert"
                            >
                                <IconAlertTriangle
                                    :size="36"
                                    class="text-error-red"
                                    aria-hidden="true"
                                />
                                <h2
                                    class="mt-3 text-title-lg font-bold text-text-heading"
                                >
                                    Gagal Memeriksa Sertifikat
                                </h2>
                                <p
                                    class="mt-1.5 max-w-xs text-label-md text-text-muted"
                                >
                                    Gagal memeriksa sertifikat. Silakan coba
                                    lagi.
                                </p>
                                <BaseButton
                                    type="button"
                                    size="sm"
                                    class="mt-4"
                                    @click="cobaLagi"
                                >
                                    <IconRefresh :size="16" />
                                    Coba Lagi
                                </BaseButton>
                            </div>
                        </template>

                        <template v-else-if="sertifikat">
                            <div>
                                <p
                                    class="text-label-md font-semibold uppercase tracking-wider text-text-muted"
                                >
                                    Hasil Verifikasi
                                </p>

                                <div
                                    class="mt-3 flex items-start gap-2 rounded-lg px-3 py-2.5"
                                    :class="statusBoxClass"
                                    role="status"
                                    aria-live="polite"
                                >
                                    <component
                                        :is="statusIcon"
                                        :size="18"
                                        class="mt-0.5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <div>
                                        <p class="text-label-md font-semibold">
                                            {{ statusHeading }}
                                        </p>
                                        <p
                                            class="mt-0.5 text-xs leading-relaxed"
                                        >
                                            {{ statusDescription }}
                                        </p>
                                    </div>
                                </div>

                                <dl
                                    class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2"
                                >
                                    <div>
                                        <dt class="text-label-md text-text-muted">
                                            Nama Peserta
                                        </dt>
                                        <dd
                                            class="mt-0.5 font-semibold text-text-heading"
                                        >
                                            {{ sertifikat.nama }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-label-md text-text-muted">
                                            Nomor Sertifikat
                                        </dt>
                                        <dd
                                            class="mt-0.5 font-semibold text-text-heading"
                                        >
                                            {{ sertifikat.nomor_sertifikat }}
                                        </dd>
                                    </div>
                                    <div v-if="sertifikat.nomor_identitas">
                                        <dt class="text-label-md text-text-muted">
                                            Nomor Identitas
                                        </dt>
                                        <dd
                                            class="mt-0.5 font-semibold text-text-heading"
                                        >
                                            {{ sertifikat.nomor_identitas }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-label-md text-text-muted">
                                            Ujian
                                        </dt>
                                        <dd
                                            class="mt-0.5 font-semibold text-text-heading"
                                        >
                                            {{ sertifikat.ujian }}
                                        </dd>
                                    </div>
                                    <div v-if="sertifikat.program_tes">
                                        <dt class="text-label-md text-text-muted">
                                            Program Tes
                                        </dt>
                                        <dd
                                            class="mt-0.5 font-semibold text-text-heading"
                                        >
                                            {{ sertifikat.program_tes }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-label-md text-text-muted">
                                            Tanggal Terbit
                                        </dt>
                                        <dd
                                            class="mt-0.5 font-semibold text-text-heading"
                                        >
                                            {{ sertifikat.tanggal_terbit }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-label-md text-text-muted">
                                            Berlaku Hingga
                                        </dt>
                                        <dd
                                            class="mt-0.5 font-semibold text-text-heading"
                                        >
                                            {{ sertifikat.berlaku_hingga }}
                                        </dd>
                                    </div>
                                </dl>

                                <div
                                    v-if="tabAktif === 'scan' && preview"
                                    class="mt-4 flex justify-center"
                                >
                                    <div
                                        class="relative w-full max-w-xs overflow-hidden rounded-lg border border-outline-variant/40 bg-surface-white p-2"
                                    >
                                        <CertificateScore v-bind="preview" />
                                        <div
                                            v-if="previewWatermark"
                                            class="pointer-events-none absolute inset-0 z-20 flex rotate-[-28deg] items-center justify-center text-[clamp(1.5rem,4vw,2.5rem)] font-black tracking-[0.12em] text-error-red/15"
                                            aria-hidden="true"
                                        >
                                            {{ previewWatermark }}
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="mt-4 flex flex-wrap items-center gap-2"
                                >
                                    <BaseButton
                                        type="button"
                                        size="sm"
                                        @click="showPreview = true"
                                    >
                                        <IconEye :size="16" />
                                        Detail
                                    </BaseButton>
                                    <BaseButton
                                        v-if="sertifikatId && canPrint"
                                        :href="
                                            route(
                                                'admin.sertifikat.cetak',
                                                sertifikatId,
                                            )
                                        "
                                        variant="secondary"
                                        size="sm"
                                    >
                                        <IconPrinter :size="16" />
                                        Cetak
                                    </BaseButton>
                                </div>
                            </div>
                        </template>

                        <template v-else-if="adaPencarian">
                            <div
                                class="flex flex-1 flex-col items-center justify-center text-center"
                                role="alert"
                            >
                                <IconAlertTriangle
                                    :size="36"
                                    class="text-error-red"
                                    aria-hidden="true"
                                />
                                <h2
                                    class="mt-3 text-title-lg font-bold text-text-heading"
                                >
                                    Sertifikat Tidak Ditemukan
                                </h2>
                                <p
                                    class="mt-1.5 max-w-xs text-label-md text-text-muted"
                                >
                                    Periksa kembali QR atau nomor sertifikat
                                    Anda.
                                </p>
                                <div
                                    class="mt-4 flex flex-wrap justify-center gap-2"
                                >
                                    <BaseButton
                                        type="button"
                                        size="sm"
                                        @click="cobaLagi"
                                    >
                                        <IconRefresh :size="16" />
                                        Coba Lagi
                                    </BaseButton>
                                </div>
                            </div>
                        </template>

                        <template v-else>
                            <div
                                class="flex flex-1 flex-col items-center justify-center text-center"
                            >
                                <IconQrcode
                                    :size="36"
                                    class="text-text-muted/60"
                                    aria-hidden="true"
                                />
                                <h2
                                    class="mt-3 text-title-lg font-bold text-text-heading"
                                >
                                    Hasil Verifikasi
                                </h2>
                                <p
                                    class="mt-1.5 max-w-xs text-label-md text-text-muted"
                                >
                                    Scan QR atau masukkan nomor sertifikat untuk
                                    melihat hasil verifikasi.
                                </p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <BaseModal
                :show="showPreview"
                max-width="5xl"
                aria-labelledby="detail-sertifikat-title"
                @close="tutupPreview"
            >
                <template #header>
                    <BaseModalHeader>
                        <div
                            class="flex items-center justify-between gap-3 px-6 py-4"
                        >
                            <h2
                                id="detail-sertifikat-title"
                                class="text-headline-md font-bold text-text-heading"
                            >
                                Detail Sertifikat
                            </h2>
                            <BaseIconButton
                                :size="36"
                                aria-label="Tutup detail sertifikat"
                                @click="tutupPreview"
                            >
                                <IconX :size="20" />
                            </BaseIconButton>
                        </div>
                    </BaseModalHeader>
                </template>

                <div class="overflow-auto bg-surface-container-low p-4">
                    <div
                        v-if="preview"
                        class="relative mx-auto min-w-[900px] max-w-5xl"
                    >
                        <CertificateScore v-bind="preview" />
                        <div
                            v-if="previewWatermark"
                            class="pointer-events-none absolute inset-0 z-20 flex rotate-[-28deg] items-center justify-center text-[clamp(3rem,9vw,9rem)] font-black tracking-[0.12em] text-error-red/15"
                            aria-hidden="true"
                        >
                            {{ previewWatermark }}
                        </div>
                    </div>
                </div>

                <template #footer>
                    <BaseModalFooter>
                        <div
                            class="flex flex-wrap items-center justify-end gap-2 px-6 py-3"
                        >
                            <BaseButton
                                v-if="sertifikatId && canPrint"
                                :href="
                                    route(
                                        'admin.sertifikat.cetak',
                                        sertifikatId,
                                    )
                                "
                                size="sm"
                            >
                                <IconPrinter :size="16" />
                                Buka Halaman Cetak
                            </BaseButton>
                            <BaseButton
                                v-if="tokenVerifikasi"
                                :href="
                                    route('sertifikat.verifikasi', {
                                        token: tokenVerifikasi,
                                    })
                                "
                                variant="secondary"
                                size="sm"
                            >
                                <IconExternalLink :size="16" />
                                Verifikasi Publik
                            </BaseButton>
                            <BaseButton
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="tutupPreview"
                            >
                                Tutup
                            </BaseButton>
                        </div>
                    </BaseModalFooter>
                </template>
            </BaseModal>
        </div>
    </TataLetakDasbor>
</template>
