<script setup>
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import TataLetakDasbor from "@/Layouts/TataLetakDasbor.vue";
import HeroBanner from "@/Pages/Dasbor/Components/HeroBanner.vue";
import QuickActionMenu from "@/Pages/Dasbor/Components/QuickActionMenu.vue";
import StatsGrid from "@/Pages/Dasbor/Components/StatsGrid.vue";
import { getMenuUtamaAdmin, getMenuUtamaPeserta } from "@/Composables/useNav";
import AssignmentsList from "@/Pages/Dasbor/Components/AssignmentsList.vue";
import AdminStatCards from "@/Pages/Dasbor/Components/AdminStatCards.vue";
import SuperadminStatCards from "@/Pages/Dasbor/Components/SuperadminStatCards.vue";
import AdminUpcomingExams from "@/Pages/Dasbor/Components/AdminUpcomingExams.vue";
import AdminFlaggedSessions from "@/Pages/Dasbor/Components/AdminFlaggedSessions.vue";
import AdminTrendCharts from "@/Pages/Dasbor/Components/AdminTrendCharts.vue";
import AdminRecentActivity from "@/Pages/Dasbor/Components/AdminRecentActivity.vue";
import JadwalUjianResmiCard from "@/Pages/Dasbor/Components/JadwalUjianResmiCard.vue";

const props = defineProps({
    jumlahUjianTersedia: { type: Number, default: 0 },
    statistik: { type: Object, default: () => ({}) },
    ujianMendatang: { type: Array, default: () => [] },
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
    ringkasanKelulusan: {
        type: Object,
        default: () => ({
            total: 0,
            peserta: 0,
            lulus: 0,
            tidak_lulus: 0,
            persentase: null,
        }),
    },
    aktivitasTerbaru: { type: Array, default: () => [] },
});

const page = usePage();
const roles = page.props.auth?.roles || [];
const permissions = computed(() => page.props.auth?.permissions || []);
const portal = page.props.auth?.portal || (
    roles.includes("peserta")
        ? "peserta"
        : (roles.includes("admin") || roles.includes("superadmin") ? "admin" : "none")
);
const isPeserta = portal === "peserta";
const menuUtamaPeserta = computed(() => getMenuUtamaPeserta(roles, permissions.value, portal));
const menuUtamaAdmin = computed(() => getMenuUtamaAdmin(roles, permissions.value, portal));
const isSuperadmin = roles.includes("superadmin");
const isAdmin = portal === "admin";
const can = (permission) => isSuperadmin || permissions.value.includes(permission);

const adaUjianMendatang = computed(() => props.ujianMendatang.length > 0);

const bisaApproval = computed(() => can("admin.pendaftaran-ujian.approval"));
const bisaSesiDitandai = computed(() => can("pengawas.ditandai"));
const bisaSesiAktif = computed(() => can("pengawas.dasbor"));
const bisaSertifikat = computed(() => can("admin.sertifikat.daftar"));
const bisaDetailSesi = computed(() => can("pengawas.sesi.detail"));
const bisaTren = computed(() => can("admin.laporan.hasil"));
const bisaDaftarPeriode = computed(() => can("admin.periode-ujian.daftar"));
const bisaDetailPeriode = computed(() => can("admin.periode-ujian.detail"));
const bisaJadwal = computed(() => bisaDaftarPeriode.value && bisaDetailPeriode.value);
const bisaAktivitas = computed(() => can("admin.catatan-aktivitas.daftar"));
const adaKartuAdmin = computed(() => (
    bisaApproval.value || bisaSesiDitandai.value || bisaSesiAktif.value || bisaSertifikat.value
));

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

                <div class="md:hidden">
                    <QuickActionMenu :items="menuUtamaPeserta" />
                </div>

                <StatsGrid :statistik="statistik" />

                <JadwalUjianResmiCard :jadwal="jadwalUjianResmi" />

                <div v-if="adaUjianMendatang" class="grid grid-cols-1 gap-4">
                    <AssignmentsList :ujian-mendatang="ujianMendatang" />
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

            </div>
        </template>

        <!-- === ADMIN DASHBOARD === -->
        <template v-else-if="isAdmin">
            <div v-if="menuUtamaAdmin.length" class="mb-6 md:hidden">
                <QuickActionMenu :items="menuUtamaAdmin" />
            </div>

            <SuperadminStatCards
                v-if="isSuperadmin"
                :statistik-sistem="statistikSistem"
                :users-href="route('admin.identity.users.index')"
                :active-users-href="route('admin.identity.users.index', { f_status: 'true' })"
                :roles-href="route('admin.identity.roles.index')"
                :activity-href="route('admin.catatan-aktivitas.daftar')"
            />
            <AdminStatCards
                v-if="adaKartuAdmin"
                :jumlah-sesi-aktif="jumlahSesiAktif"
                :jumlah-sesi-ditandai="jumlahSesiDitandai"
                :jumlah-pendaftaran-pending="jumlahPendaftaranPending"
                :jumlah-sertifikat-bulan-ini="jumlahSertifikatBulanIni"
                :pending-href="route('admin.pendaftaran-ujian.approval')"
                :active-href="route('pengawas.dasbor')"
                :flagged-href="route('pengawas.ditandai')"
                :certificates-href="route('admin.sertifikat.daftar')"
                :can-pending="bisaApproval"
                :can-flagged="bisaSesiDitandai"
                :can-active="bisaSesiAktif"
                :can-certificates="bisaSertifikat"
            />

            <div
                v-if="bisaTren || bisaSesiDitandai"
                class="mb-6 grid min-w-0 grid-cols-1 gap-4 sm:gap-6"
                :class="bisaTren && bisaSesiDitandai ? 'xl:grid-cols-2' : 'xl:grid-cols-1'"
            >
                <AdminTrendCharts
                    v-if="bisaTren"
                    class="min-w-0 xl:h-[19rem]"
                    :tren-kelulusan="trenKelulusan"
                    :ringkasan-kelulusan="ringkasanKelulusan"
                />
                <AdminFlaggedSessions
                    v-if="bisaSesiDitandai"
                    class="min-w-0 xl:h-[19rem]"
                    :sesi="sesiDitandaiTerbaru"
                    :can-detail="bisaDetailSesi"
                />
            </div>

            <AdminUpcomingExams
                v-if="bisaJadwal"
                class="mb-6"
                :jadwal="jadwalMendatang"
                :can-detail-periode="bisaDetailPeriode"
                :can-daftar-periode="bisaDaftarPeriode"
            />

            <AdminRecentActivity v-if="bisaAktivitas" :aktivitas="aktivitasTerbaru" />
        </template>

        <template v-else>
            <div class="rounded-2xl border border-dashed border-outline-variant/60 bg-surface-white p-6 text-center">
                <p class="text-body-md font-semibold text-text-heading">
                    Akun Anda belum memiliki akses fitur
                </p>
                <p class="mt-1 text-label-md text-text-muted">
                    Hubungi administrator untuk mendapatkan role atau permission yang sesuai.
                </p>
            </div>
        </template>

    </TataLetakDasbor>
</template>
