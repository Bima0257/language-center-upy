<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue'
import BaseBadge from '@/Components/Base/BaseBadge.vue'
import BaseButton from '@/Components/Base/BaseButton.vue'
import BaseTambahData from '@/Components/Base/BaseTambahData.vue'
import AppDataTable from '@/Components/Ui/AppDataTable.vue'
import AppTabs from '@/Components/Ui/AppTabs.vue'
import TambahUjianModal from './Components/TambahUjianModal.vue'
import ProgramTesSummaryTable from './Components/ProgramTesSummaryTable.vue'
import { IconEdit, IconEye, IconTrash } from '@tabler/icons-vue'
import { useConfirm } from '@/Composables/useConfirm'
import { computed, h, ref, watch } from 'vue'

const props = defineProps({
    ujian: { type: Array, default: () => [] },
    programTes: { type: Array, default: () => [] },
    bankSoal: { type: Array, default: () => [] },
    bankDenganSection: { type: Array, default: () => [] },
    programStudi: { type: Array, default: () => [] },
    ringkasanProgramTes: { type: Array, default: () => [] },
    programTesTerpilih: { type: Object, default: null },
    programTesTerpilihId: { type: [String, null], default: null },
    pelaksanaanTerpilih: { type: String, default: 'online' },
})

const confirm = useConfirm()
const page = usePage()
const userPermissions = computed(() => page.props.auth?.permissions || [])
const punyaIzin = (nama) => userPermissions.value.includes(nama)
const canCreate = computed(() => punyaIzin('admin.ujian.simpan'))
const canEdit = computed(() => punyaIzin('admin.ujian.perbarui'))
const canDelete = computed(() => punyaIzin('admin.ujian.hapus'))
const canViewDetail = computed(() => punyaIzin('admin.ujian.detail'))
const programTesFilter = computed(() => props.programTesTerpilihId || '')
const pelaksanaanAktif = computed(() => (
    props.pelaksanaanTerpilih === 'offline' ? 'offline' : 'online'
))
const tabsPelaksanaan = [
    { value: 'online', label: 'Online' },
    { value: 'offline', label: 'Offline' },
]
const emptyMessage = computed(() => (
    pelaksanaanAktif.value === 'offline'
        ? 'Belum ada ujian offline untuk program tes ini.'
        : 'Belum ada ujian online untuk program tes ini.'
))
const showUjianModal = ref(false)
const editingUjian = ref(null)
const tambahForm = useForm({
    program_tes_id: '',
    bank_soal_id: '',
    judul: '',
    deskripsi: '',
    mode: 'tryout',
    pelaksanaan: 'online',
    durasi_menit: 0,
    lingkup: 'umum',
    program_studi_ids: [],
})
const editForm = useForm({
    program_tes_id: '',
    judul: '',
    deskripsi: '',
    mode: 'tryout',
    pelaksanaan: 'online',
    durasi_menit: 0,
    lingkup: 'umum',
    program_studi_ids: [],
    aktif: true,
})

const isCreating = computed(() => editingUjian.value === null)
const modalForm = computed(() => isCreating.value ? tambahForm : editForm)

const bankSoalTersaring = computed(() => {
    if (!tambahForm.program_tes_id) return []

    return props.bankSoal.filter((bank) =>
        String(bank.program_tes_id) === String(tambahForm.program_tes_id) && bank.aktif,
    )
})

watch(() => tambahForm.program_tes_id, () => {
    tambahForm.bank_soal_id = ''
})

function openTambahModal() {
    if (!canCreate.value) return

    editingUjian.value = null
    tambahForm.reset()
    tambahForm.clearErrors()
    tambahForm.program_tes_id = programTesFilter.value
    tambahForm.pelaksanaan = pelaksanaanAktif.value

    if (pelaksanaanAktif.value === 'offline') {
        tambahForm.mode = 'official'
        tambahForm.durasi_menit = 60
    }

    showUjianModal.value = true
}

function openEditModal(ujian) {
    if (!canEdit.value) return

    editingUjian.value = ujian
    editForm.reset()
    editForm.clearErrors()
    editForm.program_tes_id = ujian.program_tes_id || ''
    editForm.judul = ujian.judul || ''
    editForm.deskripsi = ujian.deskripsi || ''
    editForm.mode = ujian.mode || 'tryout'
    editForm.pelaksanaan = ujian.pelaksanaan || 'online'
    editForm.durasi_menit = ujian.total_durasi_section || ujian.durasi_menit || 0
    editForm.lingkup = ujian.lingkup || 'umum'
    editForm.program_studi_ids = (ujian.program_studi || []).map((programStudi) => programStudi.id)
    editForm.aktif = !!ujian.aktif
    showUjianModal.value = true
}

function closeUjianModal() {
    showUjianModal.value = false
}

function programTesUrl(programTesId) {
    return `${route('admin.ujian.daftar')}?program_tes_id=${encodeURIComponent(programTesId)}`
}

function gantiPelaksanaan(pelaksanaan) {
    if (pelaksanaan === pelaksanaanAktif.value) return

    router.get(route('admin.ujian.daftar'), {
        program_tes_id: programTesFilter.value,
        pelaksanaan,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

function submitTambahUjian() {
    if (!canCreate.value) return

    tambahForm.post(route('admin.ujian.simpan'), {
        preserveScroll: true,
        onSuccess: () => {
            closeUjianModal()
        },
    })
}

function submitEditUjian() {
    if (!canEdit.value || !editingUjian.value) return

    editForm.put(route('admin.ujian.perbarui', editingUjian.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeUjianModal()
        },
    })
}

async function destroy(ujian) {
    if (!canDelete.value || ujian.periode_ujian_exists || ujian.sesi_ujian_exists) return
    if (!await confirm.confirm(`Hapus ujian "${ujian.judul}"? Tindakan ini tidak bisa dibatalkan.`)) return
    router.delete(route('admin.ujian.hapus', ujian.id), { preserveScroll: true })
}

const columns = computed(() => [
    { accessorKey: 'judul', header: 'Judul Ujian', meta: { cellClass: 'font-medium text-text-heading' } },
    ...(pelaksanaanAktif.value === 'online'
        ? [{
            accessorKey: 'mode',
            header: 'Mode',
            cell: info => h(
                BaseBadge,
                { variant: info.getValue() === 'tryout' ? 'pastel-blue' : 'pastel' },
                () => (info.getValue() === 'tryout' ? 'Try Out' : 'Ujian Resmi'),
            ),
        }]
        : []),
    {
        accessorKey: 'lingkup',
        header: 'Lingkup',
        cell: info => h(
            BaseBadge,
            { variant: info.getValue() === 'umum' ? 'neutral' : 'pastel' },
            () => (info.getValue() === 'umum'
                ? 'Semua Prodi'
                : `${(info.row.original.program_studi || []).length} Prodi`),
        ),
    },
    {
        id: 'durasi_total',
        header: 'Durasi Total',
        accessorFn: row => row.pelaksanaan === 'offline'
            ? row.durasi_menit
            : (row.total_durasi_section ?? row.durasi_menit),
        cell: info => `${info.getValue() ?? 0} menit`,
    },
    { accessorKey: 'part_ujian_count', header: 'Part Ujian', cell: info => info.getValue() ?? 0 },
    {
        accessorKey: 'aktif',
        header: 'Status',
        cell: info => h(
            BaseBadge,
            { variant: info.getValue() ? 'success' : 'neutral' },
            () => (info.getValue() ? 'Aktif' : 'Nonaktif'),
        ),
    },
    {
        id: 'actions',
        header: 'Aksi',
        meta: { align: 'center' },
        cell: info => {
            const row = info.row.original
            const tombol = []

            if (canEdit.value) {
                tombol.push(h(
                    BaseButton,
                    {
                        variant: 'secondary',
                        iconOnly: true,
                        title: 'Ubah',
                        'aria-label': 'Ubah',
                        onClick: () => openEditModal(row),
                    },
                    () => h(IconEdit, { size: 16 }),
                ))
            }

            if (canViewDetail.value) {
                tombol.push(h(
                    BaseButton,
                    {
                        href: route('admin.ujian.detail', row.id),
                        variant: 'secondary',
                        iconOnly: true,
                        title: 'Detail',
                        'aria-label': 'Detail',
                    },
                    () => h(IconEye, { size: 16 }),
                ))
            }

            if (canDelete.value) {
                tombol.push(h(
                    BaseButton,
                    {
                        variant: 'danger',
                        iconOnly: true,
                        disabled: row.periode_ujian_exists || row.sesi_ujian_exists,
                        title: row.periode_ujian_exists || row.sesi_ujian_exists
                            ? 'Tidak bisa dihapus - sudah terjadwal atau memiliki sesi'
                            : 'Hapus ujian',
                        'aria-label': row.periode_ujian_exists || row.sesi_ujian_exists
                            ? 'Tidak bisa dihapus - sudah terjadwal atau memiliki sesi'
                            : 'Hapus ujian',
                        onClick: () => destroy(row),
                    },
                    () => h(IconTrash, { size: 16 }),
                ))
            }

            if (tombol.length === 0) {
                return h('span', { class: 'text-text-muted' }, '-')
            }

            return h('div', { class: 'flex items-center justify-center gap-1' }, tombol)
        },
    },
])
</script>

<template>
    <Head :title="programTesTerpilih ? `Manajemen Ujian - ${programTesTerpilih.nama}` : 'Manajemen Ujian'" />
    <TataLetakDasbor
        :title="programTesTerpilih ? `Manajemen Ujian - ${programTesTerpilih.nama}` : 'Manajemen Ujian'"
        :subtitle="programTesTerpilih ? 'Atur daftar ujian, part ujian, dan komposisi soal' : 'Pilih program tes untuk melihat daftar ujian'"
        :back-href="programTesFilter ? route('admin.ujian.daftar') : null"
    >
        <template v-if="!programTesFilter">
            <ProgramTesSummaryTable
                table-key="admin-ujian-program-tes"
                :ringkasan-program-tes="ringkasanProgramTes"
                :detail-url="programTesUrl"
            />
        </template>

        <template v-else>
            <div>
                <AppTabs
                    class="relative z-10 pl-3"
                    :tabs="tabsPelaksanaan"
                    :model-value="pelaksanaanAktif"
                    @update:model-value="gantiPelaksanaan"
                />

                <AppDataTable
                    :key="pelaksanaanAktif"
                    class="-mt-px"
                    :table-key="`admin-ujian-${pelaksanaanAktif}`"
                    :data="ujian"
                    :columns="columns"
                    :empty-message="emptyMessage"
                    searchable
                    title="Daftar Ujian"
                >
                    <template v-if="canCreate" #actions>
                        <BaseTambahData @click="openTambahModal" />
                    </template>
                </AppDataTable>
            </div>

            <TambahUjianModal
                :show="showUjianModal"
                :creating="isCreating"
                :form="modalForm"
                :program-tes="programTes"
                :bank-soal-tersaring="bankSoalTersaring"
                :bank-dengan-section="bankDenganSection"
                :program-studi="programStudi"
                @close="closeUjianModal"
                @submit="isCreating ? submitTambahUjian() : submitEditUjian()"
            />
        </template>
    </TataLetakDasbor>
</template>
