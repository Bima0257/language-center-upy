<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue'
import BaseBadge from '@/Components/Base/BaseBadge.vue'
import BaseButton from '@/Components/Base/BaseButton.vue'
import BaseTambahData from '@/Components/Base/BaseTambahData.vue'
import ContextSummaryTable from '@/Components/Ujian/ContextSummaryTable.vue'
import AppDataTable from '@/Components/Ui/AppDataTable.vue'
import AppTabs from '@/Components/Ui/AppTabs.vue'
import ProgramTesSummaryTable from '@/Pages/Admin/PeriodeUjian/Components/ProgramTesSummaryTable.vue'
import FormPeriodeUjianModal from '@/Pages/Admin/PeriodeUjian/Components/FormPeriodeUjianModal.vue'
import { IconEdit, IconEye, IconTrash } from '@tabler/icons-vue'
import { computed, h, ref } from 'vue'
import { useConfirm } from '@/Composables/useConfirm'
import { toDateInput } from '@/utils/tanggal'

const confirm = useConfirm()
const page = usePage()
const userPermissions = computed(() => page.props.auth?.permissions || [])
const punyaIzin = (nama) => userPermissions.value.includes(nama)
const canCreate = computed(() => punyaIzin('admin.periode-ujian.simpan'))
const canEdit = computed(() => punyaIzin('admin.periode-ujian.perbarui'))
const canDelete = computed(() => punyaIzin('admin.periode-ujian.hapus'))
const canViewDetail = computed(() => punyaIzin('admin.periode-ujian.detail'))

const props = defineProps({
    periodeUjian: { type: Object, default: () => ({ data: [], links: [], total: 0, per_page: 15 }) },
    ringkasanProgramTes: { type: Array, default: () => [] },
    ringkasanUjian: { type: Array, default: () => [] },
    programTesTerpilih: { type: Object, default: null },
    programTesTerpilihId: { type: [String, null], default: null },
    ujianTerpilih: { type: Object, default: null },
    ujianTerpilihId: { type: [String, null], default: null },
    pelaksanaanTerpilih: { type: String, default: 'online' },
})

const programTesFilter = computed(() => props.programTesTerpilihId || '')
const ujianFilter = computed(() => props.ujianTerpilihId || '')
const pelaksanaanAktif = computed(() => (
    props.pelaksanaanTerpilih === 'offline' ? 'offline' : 'online'
))
const tabsPelaksanaan = [
    { value: 'online', label: 'Online' },
    { value: 'offline', label: 'Offline' },
]
const showPeriodModal = ref(false)
const creatingPeriod = ref(false)
const editingPeriod = ref(null)

const createForm = useForm({
    judul: '',
    tanggal_mulai: '',
    tanggal_selesai: '',
})

const editForm = useForm({
    judul: '',
    tanggal_mulai: '',
    tanggal_selesai: '',
    aktif: true,
})

const modalForm = computed(() => creatingPeriod.value ? createForm : editForm)

const pageTitle = computed(() => {
    if (props.ujianTerpilih) return `Periode Ujian - ${props.ujianTerpilih.judul}`
    if (props.programTesTerpilih) return `Daftar Ujian - ${props.programTesTerpilih.nama}`

    return 'Penjadwalan Ujian'
})

const pageSubtitle = computed(() => {
    if (props.ujianTerpilih) return 'Kelola periode dan slot jadwal ujian'
    if (props.programTesTerpilih) return 'Pilih ujian untuk melihat dan mengelola periode'

    return 'Pilih program tes untuk melihat daftar ujian'
})

const backHref = computed(() => {
    if (ujianFilter.value) return programTesUrl(programTesFilter.value, pelaksanaanAktif.value)
    if (programTesFilter.value) return route('admin.periode-ujian.daftar')

    return null
})

const tableFilters = [
    {
        key: 'aktif',
        label: 'Status',
        options: [
            { value: '1', label: 'Aktif' },
            { value: '0', label: 'Nonaktif' },
        ],
    },
]

const tableFixedFilters = computed(() => {
    const filters = {}

    if (programTesFilter.value) filters.program_tes_id = programTesFilter.value
    if (ujianFilter.value) filters.ujian_id = ujianFilter.value

    return filters
})

const ujianColumns = [
    { accessorKey: 'judul', header: 'Ujian', meta: { cellClass: 'font-medium text-text-heading' } },
    { accessorKey: 'jumlahPeriode', header: 'Periode', cell: info => info.getValue() ?? 0 },
]

const periodeColumns = [
    {
        accessorKey: 'judul',
        header: 'Periode',
        cell: info => h('p', { class: 'font-semibold text-text-heading' }, info.getValue()),
    },
    {
        accessorKey: 'tanggal_mulai',
        header: 'Rentang Tanggal',
        cell: info => `${formatDate(info.row.original.tanggal_mulai)} s/d ${formatDate(info.row.original.tanggal_selesai)}`,
    },
    {
        accessorKey: 'slot_ujian_count',
        header: 'Sesi',
        cell: info => `${info.getValue() ?? 0} sesi`,
    },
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
            const deleteDisabled = row.slot_ujian_count > 0
            const tombol = []

            if (canViewDetail.value) {
                tombol.push(h(
                    BaseButton,
                    {
                        href: route('admin.periode-ujian.detail', row.id),
                        variant: 'secondary',
                        iconOnly: true,
                        title: 'Kelola sesi',
                        'aria-label': 'Kelola sesi',
                    },
                    () => h(IconEye, { size: 16 }),
                ))
            }

            if (canEdit.value) {
                tombol.push(h(
                    BaseButton,
                    {
                        variant: 'secondary',
                        iconOnly: true,
                        title: 'Ubah periode',
                        'aria-label': 'Ubah periode',
                        onClick: () => openEditPeriod(row),
                    },
                    () => h(IconEdit, { size: 16 }),
                ))
            }

            if (canDelete.value) {
                tombol.push(h(
                    BaseButton,
                    {
                        variant: 'danger',
                        iconOnly: true,
                        disabled: deleteDisabled,
                        title: deleteDisabled ? 'Tidak bisa dihapus - sudah punya slot atau sesi' : 'Hapus periode',
                        'aria-label': deleteDisabled ? 'Tidak bisa dihapus - sudah punya slot atau sesi' : 'Hapus periode',
                        onClick: () => destroy(row),
                    },
                    () => h(IconTrash, { size: 16 }),
                ))
            }

            if (tombol.length === 0) return h('span', { class: 'text-text-muted' }, '-')

            return h('div', { class: 'flex items-center justify-center gap-1' }, tombol)
        },
    },
]

function programTesUrl(programTesId, pelaksanaan = null) {
    const query = new URLSearchParams({ program_tes_id: programTesId })

    if (pelaksanaan) query.set('pelaksanaan', pelaksanaan)

    return `${route('admin.periode-ujian.daftar')}?${query.toString()}`
}

function ujianUrl(ujianId) {
    const query = new URLSearchParams({
        program_tes_id: programTesFilter.value,
        ujian_id: ujianId,
        pelaksanaan: pelaksanaanAktif.value,
    })

    return `${route('admin.periode-ujian.daftar')}?${query.toString()}`
}

function gantiPelaksanaan(pelaksanaan) {
    if (pelaksanaan === pelaksanaanAktif.value) return

    router.get(route('admin.periode-ujian.daftar'), {
        program_tes_id: programTesFilter.value,
        pelaksanaan,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

function selectUjian(ujian) {
    router.get(ujianUrl(ujian.id))
}

function openCreatePeriod() {
    if (!canCreate.value) return

    creatingPeriod.value = true
    editingPeriod.value = null
    createForm.reset()
    createForm.clearErrors()
    showPeriodModal.value = true
}

function openEditPeriod(period) {
    if (!canEdit.value) return

    creatingPeriod.value = false
    editingPeriod.value = period
    editForm.reset()
    editForm.clearErrors()
    editForm.judul = period.judul || ''
    editForm.tanggal_mulai = toDateInput(period.tanggal_mulai)
    editForm.tanggal_selesai = toDateInput(period.tanggal_selesai)
    editForm.aktif = !!period.aktif
    showPeriodModal.value = true
}

function closePeriodModal() {
    showPeriodModal.value = false
}

function submitPeriod() {
    if (creatingPeriod.value) {
        if (!canCreate.value) return

        createForm.post(route('admin.periode-ujian.simpan', props.ujianTerpilihId), {
            preserveScroll: true,
            onSuccess: closePeriodModal,
        })

        return
    }

    if (!canEdit.value || !editingPeriod.value) return

    editForm.put(route('admin.periode-ujian.perbarui', editingPeriod.value.id), {
        preserveScroll: true,
        onSuccess: closePeriodModal,
    })
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-'
}

async function destroy(periodeUjian) {
    if (!canDelete.value || periodeUjian.slot_ujian_count > 0) return
    if (!await confirm.confirm(`Hapus periode "${periodeUjian.judul}"?`)) return
    router.delete(route('admin.periode-ujian.hapus', periodeUjian.id), { preserveScroll: true })
}
</script>

<template>
    <Head title="Penjadwalan Ujian" />
    <TataLetakDasbor
        :title="pageTitle"
        :subtitle="pageSubtitle"
        :back-href="backHref"
    >
        <template v-if="!programTesFilter">
            <ProgramTesSummaryTable
                table-key="admin-periode-ujian-program-tes"
                :ringkasan-program-tes="ringkasanProgramTes"
                :detail-url="programTesUrl"
            />
        </template>

        <template v-else-if="!ujianFilter">
            <div>
                <AppTabs
                    class="relative z-10 pl-3"
                    :tabs="tabsPelaksanaan"
                    :model-value="pelaksanaanAktif"
                    @update:model-value="gantiPelaksanaan"
                />

                <ContextSummaryTable
                    :key="pelaksanaanAktif"
                    class="-mt-px"
                    :table-key="`admin-periode-ujian-ujian-${pelaksanaanAktif}`"
                    title="Daftar Ujian"
                    :data="ringkasanUjian"
                    :columns="ujianColumns"
                    search-placeholder="Cari ujian..."
                    @select="selectUjian"
                />
            </div>
        </template>

        <template v-else>
            <AppDataTable
                table-key="admin-periode-ujian"
                :data="periodeUjian.data"
                :columns="periodeColumns"
                :page-size="Number(periodeUjian.per_page) || 15"
                :page-size-options="[15, 25, 50, 100]"
                :filters="tableFilters"
                :fixed-filters="tableFixedFilters"
                server-side
                :server-total-rows="periodeUjian.total ?? 0"
                :reload-only="['periodeUjian']"
                searchable
                search-placeholder="Cari periode..."
                title="Daftar Periode Ujian"
            >
                <template v-if="canCreate" #actions>
                    <BaseTambahData @click="openCreatePeriod" />
                </template>
            </AppDataTable>

            <FormPeriodeUjianModal
                :show="showPeriodModal"
                :creating="creatingPeriod"
                :form="modalForm"
                :ujian="ujianTerpilih"
                @close="closePeriodModal"
                @submit="submitPeriod"
            />
        </template>
    </TataLetakDasbor>
</template>
