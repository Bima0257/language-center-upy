<script setup>
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AppTabs from '@/Components/Ui/AppTabs.vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import FormFotoProfilModal from './Components/FormFotoProfilModal.vue';
import InformasiAkunCard from './Components/InformasiAkunCard.vue';
import InformasiPribadiCard from './Components/InformasiPribadiCard.vue';
import KeamananAkunTab from './Components/KeamananAkunTab.vue';
import ProfilAkunCard from './Components/ProfilAkunCard.vue';
import RingkasanProfilCard from './Components/RingkasanProfilCard.vue';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: '',
    },
    profil: {
        type: Object,
        default: () => ({
            peserta: null,
            fakultas: [],
            programStudi: [],
            prodiTerkunci: false,
            identitasTerkunci: false,
            statistik: {
                pendaftaran: 0,
                ujian_diikuti: 0,
                hasil_ujian: 0,
            },
        }),
    },
});

const page = usePage();

const pengguna = computed(() => page.props.auth.user);
const roles = computed(() => page.props.auth.roles || []);
const adalahPeserta = computed(() => roles.value.includes('peserta'));

const labelRole = {
    superadmin: 'Super Admin',
    admin: 'Admin',
    peserta: 'Peserta',
};

const roleLabel = computed(() => {
    const peran = roles.value.includes('superadmin')
        ? 'superadmin'
        : roles.value.includes('admin')
            ? 'admin'
            : roles.value.includes('peserta')
                ? 'peserta'
                : roles.value[0];

    if (!peran) {
        return 'Peserta';
    }

    if (labelRole[peran]) {
        return labelRole[peran];
    }

    return peran.charAt(0).toUpperCase() + peran.slice(1);
});

const judulHalaman = computed(() => (adalahPeserta.value ? 'Profil Peserta' : 'Profil'));

const breadcrumbs = [
    { label: 'Dasbor', route: 'dasbor' },
    { label: 'Profil' },
];

const tabs = [
    { value: 'data-diri', label: 'Data Diri' },
    { value: 'keamanan', label: 'Keamanan Akun' },
];

const activeTab = ref('data-diri');
const showPhotoModal = ref(false);

const fotoProfilUrl = computed(() => (
    pengguna.value.foto ? `/media/${pengguna.value.foto}` : null
));
</script>

<template>
    <Head :title="judulHalaman" />

    <TataLetakDasbor
        :title="judulHalaman"
        subtitle="Kelola informasi akun dan data diri Anda."
        :breadcrumbs="breadcrumbs"
    >
        <RingkasanProfilCard
            :user="pengguna"
            :statistik="props.profil.statistik"
            :role-label="roleLabel"
            :tampilkan-statistik="adalahPeserta"
            @edit-photo="showPhotoModal = true"
        />

        <AppTabs
            v-if="adalahPeserta"
            v-model="activeTab"
            class="relative z-10 mt-6 pl-3"
            :tabs="tabs"
        />

        <div
            class="grid grid-cols-1 gap-6 lg:grid-cols-3"
            :class="adalahPeserta ? '-mt-px' : 'mt-6'"
        >
            <div class="space-y-6 lg:col-span-2">
                <template v-if="adalahPeserta">
                    <div
                        v-show="activeTab === 'data-diri'"
                        role="tabpanel"
                        aria-label="Data Diri"
                    >
                        <InformasiPribadiCard
                            :user="pengguna"
                            :peserta="props.profil.peserta"
                            :fakultas="props.profil.fakultas"
                            :program-studi="props.profil.programStudi"
                            :prodi-terkunci="props.profil.prodiTerkunci"
                            :identitas-terkunci="props.profil.identitasTerkunci"
                            :adalah-peserta="adalahPeserta"
                            :must-verify-email="mustVerifyEmail"
                        />
                    </div>

                    <div
                        v-show="activeTab === 'keamanan'"
                        role="tabpanel"
                        aria-label="Keamanan Akun"
                    >
                        <KeamananAkunTab
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                        />
                    </div>
                </template>

                <ProfilAkunCard
                    v-else
                    :user="pengguna"
                    :peserta="props.profil.peserta"
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                />
            </div>

            <div class="space-y-6">
                <InformasiAkunCard :user="pengguna" />
            </div>
        </div>

        <FormFotoProfilModal
            :show="showPhotoModal"
            :current-photo="fotoProfilUrl"
            :nama="pengguna.name"
            @close="showPhotoModal = false"
        />
    </TataLetakDasbor>
</template>
