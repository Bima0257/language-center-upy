<script setup>
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import TataLetakDasbor from "@/Layouts/TataLetakDasbor.vue";
import HeroBanner from "@/Pages/Dasbor/Components/HeroBanner.vue";
import StatsGrid from "@/Pages/Dasbor/Components/StatsGrid.vue";
import AssignmentsList from "@/Pages/Dasbor/Components/AssignmentsList.vue";
import RecentExams from "@/Pages/Dasbor/Components/RecentExams.vue";
import AdminStatCards from "@/Pages/Dasbor/Components/AdminStatCards.vue";
import SuperadminStatCards from "@/Pages/Dasbor/Components/SuperadminStatCards.vue";
import AdminUpcomingExams from "@/Pages/Dasbor/Components/AdminUpcomingExams.vue";
import AdminFlaggedSessions from "@/Pages/Dasbor/Components/AdminFlaggedSessions.vue";
import AdminTrendCharts from "@/Pages/Dasbor/Components/AdminTrendCharts.vue";
import DemoUjianCard from "@/Pages/Dasbor/Components/DemoUjianCard.vue";
import JadwalUjianResmiCard from "@/Pages/Dasbor/Components/JadwalUjianResmiCard.vue";

const props = defineProps({
    sesiTerbaru: { type: Array, default: () => [] },
    jumlahUjianTersedia: { type: Number, default: 0 },
    statistik: { type: Object, default: () => ({}) },
    ujianMendatang: { type: Array, default: () => [] },
    ujianDemo: { type: Array, default: () => [] },
    jadwalUjianResmi: { type: Array, default: () => [] },
    jumlahPendaftaranPending: { type: Number, default: 0 },
    statistikSistem: {
        type: Object,
        default: () => ({
            totalPengguna: 0,
            penggunaAktif: 0,
            totalRole: 0,
            aktivitasMingguIni: 0,
        }),
    },
    jumlahSesiAktif: { type: Number, default: 0 },
    jumlahSesiDitandai: { type: Number, default: 0 },
    jumlahSertifikatBulanIni: { type: Number, default: 0 },
    jadwalMendatang: { type: Array, default: () => [] },
    sesiDitandaiTerbaru: { type: Array, default: () => [] },
    trenKelulusan: {
        type: Object,
        default: () => ({ labels: [], lulus: [], persentase: [] }),
    },
});

const roles = usePage().props.auth?.roles || [];
const isPeserta = roles.includes("peserta");
const isSuperadmin = roles.includes("superadmin");
const isAdmin = roles.includes("admin") || isSuperadmin;

const adaUjianMendatang = computed(() => props.ujianMendatang.length > 0);
const adaSesiTerbaru = computed(() => props.sesiTerbaru.length > 0);
const adaAktivitas = computed(() => adaUjianMendatang.value || adaSesiTerbaru.value);

</script>

<template>
    <Head title="Dasbor" />
    <TataLetakDasbor title="Dasbor" hide-header :compact="isPeserta">
        <!-- === STUDENT DASHBOARD === -->
        <template v-if="isPeserta">
            <div class="space-y-4">
                <HeroBanner
                    :statistik="statistik"
                    :jumlah-ujian-tersedia="jumlahUjianTersedia"
                    :ujian-mendatang="ujianMendatang"
                />

                <StatsGrid :statistik="statistik" />

                <JadwalUjianResmiCard :jadwal="jadwalUjianResmi" />

                <div
                    v-if="adaAktivitas"
                    class="grid grid-cols-1 gap-4"
                    :class="adaUjianMendatang && adaSesiTerbaru ? 'lg:grid-cols-2' : ''"
                >
                    <AssignmentsList
                        v-if="adaUjianMendatang"
                        :ujian-mendatang="ujianMendatang"
                    />
                    <RecentExams v-if="adaSesiTerbaru" :sesi-terbaru="sesiTerbaru" />
                </div>

                <div
                    v-else
                    class="rounded-2xl border border-dashed border-outline-variant/60 bg-surface-white p-4 text-center"
                >
                    <p class="text-body-md font-semibold text-text-heading">
                        Belum ada aktivitas ujian
                    </p>
                    <p class="mt-1 text-label-md text-text-muted">
                        Mulai tryout untuk mengukur kemampuan atau daftar ujian resmi sesuai jadwal.
                    </p>
                    <div class="mt-3 flex flex-wrap justify-center gap-2">
                        <BaseButton :href="route('ujian.tersedia')" size="sm">
                            Mulai Tryout
                        </BaseButton>
                        <BaseButton
                            :href="route('ujian.pendaftaran.daftar')"
                            size="sm"
                            variant="secondary"
                        >
                            Daftar Ujian Resmi
                        </BaseButton>
                    </div>
                </div>

                <DemoUjianCard :ujian="ujianDemo" />
            </div>
        </template>

        <!-- === ADMIN DASHBOARD === -->
        <template v-else-if="isAdmin">
            <SuperadminStatCards
                v-if="isSuperadmin"
                :statistik-sistem="statistikSistem"
                :users-href="route('admin.identity.users.index')"
                :active-users-href="route('admin.identity.users.index', { f_status: 'true' })"
                :roles-href="route('admin.identity.roles.index')"
                :activity-href="route('admin.catatan-aktivitas.daftar')"
            />
            <AdminStatCards
                v-else
                :jumlah-sesi-aktif="jumlahSesiAktif"
                :jumlah-sesi-ditandai="jumlahSesiDitandai"
                :jumlah-pendaftaran-pending="jumlahPendaftaranPending"
                :jumlah-sertifikat-bulan-ini="jumlahSertifikatBulanIni"
                :pending-href="route('admin.pendaftaran-ujian.approval')"
                :active-href="route('pengawas.dasbor')"
                :flagged-href="route('pengawas.ditandai')"
                :certificates-href="route('admin.sertifikat.daftar')"
            />

            <div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
                <AdminTrendCharts class="xl:h-[19rem]" :tren-kelulusan="trenKelulusan" />
                <AdminFlaggedSessions class="xl:h-[19rem]" :sesi="sesiDitandaiTerbaru" />
            </div>

            <AdminUpcomingExams :jadwal="jadwalMendatang" />
        </template>

    </TataLetakDasbor>
</template>
