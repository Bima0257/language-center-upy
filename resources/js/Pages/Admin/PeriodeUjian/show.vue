<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import { computed, ref } from 'vue';
import { useConfirm } from '@/Composables/useConfirm';
import { toDateInput } from '@/utils/tanggal';
import DaftarSlotUjian from '@/Pages/Admin/PeriodeUjian/Components/DaftarSlotUjian.vue';
import FormSlotUjianModal from '@/Pages/Admin/PeriodeUjian/Components/FormSlotUjianModal.vue';

const confirm = useConfirm();
const page = usePage();
const userPermissions = computed(() => page.props.auth?.permissions || []);
const punyaIzin = (nama) => userPermissions.value.includes(nama);
const canCreateSlot = computed(() => punyaIzin('admin.periode-ujian.slot.simpan'));
const canEditSlot = computed(() => punyaIzin('admin.periode-ujian.slot.perbarui'));
const canDeleteSlot = computed(() => punyaIzin('admin.periode-ujian.slot.hapus'));
const canViewDaftar = computed(() => punyaIzin('admin.periode-ujian.daftar'));

const props = defineProps({
    periodeUjian: { type: Object, required: true },
    slotUjian: { type: Array, default: () => [] },
});

const showModal = ref(false);
const creating = ref(false);
const editingSlot = ref(null);

const form = useForm({
    tanggal: '',
    waktu_mulai: '08:00',
    waktu_selesai: '10:00',
    toleransi_keterlambatan_menit: 15,
    kapasitas_peserta: 30,
});

const editForm = useForm({
    tanggal: '',
    waktu_mulai: '',
    waktu_selesai: '',
    toleransi_keterlambatan_menit: 15,
    kapasitas_peserta: 30,
    aktif: true,
});

const modalForm = computed(() => (creating.value ? form : editForm));

const slotDateMin = computed(() => toDateInput(props.periodeUjian.tanggal_mulai));
const slotDateMax = computed(() => toDateInput(props.periodeUjian.tanggal_selesai));

function openCreate() {
    if (!canCreateSlot.value) return;

    creating.value = true;
    editingSlot.value = null;
    form.clearErrors();
    form.reset();
    form.tanggal = slotDateMin.value;
    showModal.value = true;
}

function openEdit(slotUjian) {
    if (!canEditSlot.value) return;

    creating.value = false;
    editingSlot.value = slotUjian;
    editForm.clearErrors();
    editForm.reset();
    editForm.tanggal = toDateInput(slotUjian.tanggal);
    editForm.waktu_mulai = slotUjian.waktu_mulai?.substring(0, 5);
    editForm.waktu_selesai = slotUjian.waktu_selesai?.substring(0, 5);
    editForm.toleransi_keterlambatan_menit = slotUjian.toleransi_keterlambatan_menit ?? 15;
    editForm.kapasitas_peserta = slotUjian.kapasitas_peserta ?? 30;
    editForm.aktif = !!slotUjian.aktif;
    showModal.value = true;
}

function submit() {
    if (creating.value && !canCreateSlot.value) return;
    if (!creating.value && !canEditSlot.value) return;

    const target = creating.value ? form : editForm;
    const onSuccess = () => {
        showModal.value = false;
    };

    if (creating.value) {
        target.post(route('admin.periode-ujian.slot.simpan', props.periodeUjian.id), { preserveScroll: true, onSuccess });
    } else {
        target.put(route('admin.periode-ujian.slot.perbarui', editingSlot.value.id), { preserveScroll: true, onSuccess });
    }
}

function closeModal() {
    showModal.value = false;
}

async function destroy(slotUjian) {
    if (!canDeleteSlot.value || slotUjian.sesi_ujian_count > 0 || slotUjian.pendaftaran_ujian_count > 0) return
    if (!await confirm.confirm(`Hapus sesi ${formatDate(slotUjian.tanggal)} ${slotUjian.waktu_mulai?.substring(0, 5)}-${slotUjian.waktu_selesai?.substring(0, 5)}?`)) return
    router.delete(route('admin.periode-ujian.slot.hapus', slotUjian.id), { preserveScroll: true })
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : '-'
}
</script>

<template>
    <Head :title="periodeUjian.judul" />
    <TataLetakDasbor
        :title="periodeUjian.judul"
        :subtitle="formatDate(periodeUjian.tanggal_mulai) + ' – ' + formatDate(periodeUjian.tanggal_selesai)"
        :back-href="canViewDaftar ? route('admin.periode-ujian.daftar') : null"
        back-label="Penjadwalan"
    >
        <div class="space-y-6">
            <DaftarSlotUjian
                :slots="slotUjian"
                :format-date="formatDate"
                :can-create="canCreateSlot"
                :can-edit="canEditSlot"
                :can-delete="canDeleteSlot"
                @create="openCreate"
                @edit="openEdit"
                @delete="destroy"
            />
        </div>

        <FormSlotUjianModal
            :show="showModal"
            :creating="creating"
            :form="modalForm"
            :periode-ujian="periodeUjian"
            :original-slot="editingSlot"
            :slot-date-min="slotDateMin"
            :slot-date-max="slotDateMax"
            :format-date="formatDate"
            @close="closeModal"
            @submit="submit"
        />
    </TataLetakDasbor>
</template>
