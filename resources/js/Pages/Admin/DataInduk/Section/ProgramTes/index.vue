<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import SectionFormModal from '@/Components/Ujian/SectionFormModal.vue';
import SectionTable from '../Components/SectionTable.vue';
import DetailSectionModal from '../Components/DetailSectionModal.vue';
import { computed, ref, watch } from 'vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    programTes: { type: Object, required: true },
    section: { type: Array, default: () => [] },
    kebijakanMateriSoal: { type: Array, default: () => [] },
    memilikiUjianAktif: { type: Boolean, default: false },
});

const confirm = useConfirm();
const toast = useToast();
const page = usePage();

const form = useForm({
    program_tes_id: props.programTes.id,
    kode: '',
    nama: '',
    system_key: '',
    deskripsi: '',
    petunjuk_pengerjaan: '',
    durasi_menit: '',
    aktif: true,
    ketentuan_materi: '',
    aturan_media: { text: '', audio: '', image: '' },
});

const editForm = useForm({
    program_tes_id: props.programTes.id,
    kode: '',
    nama: '',
    system_key: '',
    deskripsi: '',
    petunjuk_pengerjaan: '',
    durasi_menit: '',
    aktif: true,
    ketentuan_materi: '',
    aturan_media: { text: '', audio: '', image: '' },
});

const showModal = ref(false);
const showDetailModal = ref(false);
const creating = ref(false);
const editingSection = ref(null);
const detailSection = ref(null);
const reordering = ref(false);
const originalOrder = ref('');

const modalForm = computed(() => creating.value ? form : editForm);
const userPermissions = computed(() => page.props.auth?.permissions || []);
const hasPermission = (permission) => userPermissions.value.includes(permission);
const canCreateSection = computed(() =>
    hasPermission('admin.data-induk.section.simpan') && props.programTes.aktif === true,
);
const canEditSection = computed(() => hasPermission('admin.data-induk.section.perbarui'));
const canDeleteSection = computed(() => hasPermission('admin.data-induk.section.hapus'));
const canReorderSection = computed(() => hasPermission('admin.data-induk.section.urutkan'));

function policyForSection(sectionId) {
    return props.kebijakanMateriSoal.find((policy) =>
        String(policy.section_id) === String(sectionId),
    ) || null;
}

const detailPolicy = computed(() => detailSection.value ? policyForSection(detailSection.value.id) : null);

watch(() => props.section, (list) => {
    originalOrder.value = list.map((section) => section.id).join(',');
}, { immediate: true });

function onReorder(evt) {
    if (!canReorderSection.value || reordering.value || props.memilikiUjianAktif) return;

    const previousIds = originalOrder.value.split(',').filter(Boolean);
    if (previousIds.length === 0 || typeof evt.oldIndex !== 'number' || typeof evt.newIndex !== 'number') return;

    const ids = [...previousIds];
    const [moved] = ids.splice(evt.oldIndex, 1);
    ids.splice(evt.newIndex, 0, moved);

    if (ids.join(',') === previousIds.join(',')) return;

    reordering.value = true;
    router.post(route('admin.data-induk.section.urutkan'), {
        section: ids,
        program_tes_id: props.programTes.id,
    }, {
        preserveScroll: true,
        onError: () => {
            toast.error('Gagal menyimpan urutan.');
            router.reload({ only: ['section'] });
        },
        onFinish: () => { reordering.value = false; },
    });
}

function openCreate() {
    if (!canCreateSection.value) return;

    creating.value = true;
    editingSection.value = null;
    form.clearErrors();
    form.reset();
    form.program_tes_id = props.programTes.id;
    showModal.value = true;
}

function submit() {
    form.post(route('admin.data-induk.section.simpan'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.program_tes_id = props.programTes.id;
            closeModal();
        },
    });
}

function openDetail(section) {
    detailSection.value = section;
    showDetailModal.value = true;
}

function closeDetail() {
    showDetailModal.value = false;
}

function startEdit(section) {
    if (!canEditSection.value || section.dipakai_ujian_aktif) return;

    creating.value = false;
    editingSection.value = section;
    editForm.clearErrors();
    editForm.reset();
    editForm.kode = section.kode;
    editForm.program_tes_id = props.programTes.id;
    editForm.nama = section.nama;
    editForm.system_key = section.system_key || '';
    editForm.deskripsi = section.deskripsi || '';
    editForm.petunjuk_pengerjaan = section.petunjuk_pengerjaan || '';
    editForm.durasi_menit = section.durasi_menit ?? 30;
    editForm.aktif = !!section.aktif;
    const policy = policyForSection(section.id);
    editForm.ketentuan_materi = policy?.ketentuan_materi || '';
    editForm.aturan_media = {
        text: policy?.aturan_media?.text || '',
        audio: policy?.aturan_media?.audio || '',
        image: policy?.aturan_media?.image || '',
    };
    showModal.value = true;
}

function saveEdit() {
    if (!canEditSection.value || !editingSection.value) return;

    editForm.put(route('admin.data-induk.section.perbarui', editingSection.value.id), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

function closeModal() {
    showModal.value = false;
}

async function destroy(section) {
    if (!canDeleteSection.value || section.dipakai_ujian_aktif) return;

    if (!await confirm.confirm(`Hapus section "${section.nama}"?`)) return;
    router.delete(route('admin.data-induk.section.hapus', section.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Section - ${props.programTes.nama}`" />
    <TataLetakDasbor
        :title="`Section - ${props.programTes.nama}`"
        :subtitle="`Kelola section pada ${props.programTes.nama}`"
        :back-href="route('admin.data-induk.section.daftar')"
    >
        <SectionTable
            :section="props.section"
            :reordering="reordering"
            :can-create="canCreateSection"
            :can-edit="canEditSection"
            :can-delete="canDeleteSection"
            :can-reorder="canReorderSection"
            :reorder-locked="props.memilikiUjianAktif"
            @create="openCreate"
            @reorder="onReorder"
            @edit="startEdit"
            @delete="destroy"
            @detail="openDetail"
        />

        <SectionFormModal
            :show="showModal"
            :creating="creating"
            :form="modalForm"
            :program-tes="[props.programTes]"
            lock-program-tes
            @close="closeModal"
            @submit="creating ? submit() : saveEdit()"
        />

        <DetailSectionModal
            :show="showDetailModal"
            :section="detailSection"
            :policy="detailPolicy"
            @close="closeDetail"
        />
    </TataLetakDasbor>
</template>
