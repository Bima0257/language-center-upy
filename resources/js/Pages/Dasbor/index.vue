<script setup>
import { Head, Link, usePage } from "@inertiajs/vue3";
import { IconClipboardCheck } from "@tabler/icons-vue";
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

defineProps({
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

</script>

<template>
    <Head title="Dasbor" />
    <TataLetakDasbor title="Dasbor" hide-header>
        <!-- === STUDENT DASHBOARD === -->
        <template v-if="isPeserta">
            <Link
                :href="route('ujian.tersedia')"
                class="mb-6 flex items-center justify-between bg-primary-container text-on-primary-container rounded-2xl p-6 hover:opacity-90 transition-all active:scale-[0.99]"
            >
                <div>
                    <p class="text-title-lg font-semibold">Tryout Tersedia</p>
                    <p class="text-on-primary-container/80 text-body-md">
                        {{ jumlahUjianTersedia }} ujian tersedia — Cek kemampuan
                        Tes Bahasa Anda
                    </p>
                </div>
                <IconClipboardCheck :size="32" stroke="1.5" />
            </Link>

            <DemoUjianCard :ujian="ujianDemo" class="mb-6" />

            <JadwalUjianResmiCard :jadwal="jadwalUjianResmi" class="mb-6" />

            <HeroBanner
                :statistik="statistik"
                :jumlah-ujian-tersedia="jumlahUjianTersedia"
                :ujian-mendatang="ujianMendatang"
            />
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2 space-y-8">
                    <StatsGrid :statistik="statistik" />
                    <AssignmentsList :ujian-mendatang="ujianMendatang" />
                </div>
                <div class="space-y-8">
                    <RecentExams :sesi-terbaru="sesiTerbaru" />
                </div>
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
