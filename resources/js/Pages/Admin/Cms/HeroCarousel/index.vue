<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import HeroSlideTable from './Components/HeroSlideTable.vue';
import HeroSlideFormModal from './Components/HeroSlideFormModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    slides: { type: Array, default: () => [] },
});

const page = usePage();
const confirm = useConfirm();
const toast = useToast();

const showModal = ref(false);
const creating = ref(true);
const editingSlide = ref(null);
const reordering = ref(false);
const originalOrder = ref('');

const isSuperadmin = computed(() => (page.props.auth?.roles || []).includes('superadmin'));
const permissions = computed(() => page.props.auth?.permissions || []);

function hasPermission(action) {
    return isSuperadmin.value || permissions.value.includes(`admin.cms.hero-carousel.${action}`);
}

const canCreate = computed(() => hasPermission('simpan'));
const canEdit = computed(() => hasPermission('perbarui'));
const canDelete = computed(() => hasPermission('hapus'));
const canReorder = computed(() => hasPermission('urutkan'));

function formData() {
    return {
        judul: '',
        subjudul: '',
        teks_alternatif: '',
        label_cta: '',
        url_cta: '',
        aktif: true,
        gambar: null,
        hapus_gambar: false,
    };
}

const form = useForm(formData());
const editForm = useForm(formData());

const modalForm = computed(() => (creating.value ? form : editForm));

watch(
    () => props.slides,
    (slides) => {
        originalOrder.value = slides.map((slide) => slide.id).join(',');
    },
    { immediate: true },
);

function openCreate() {
    if (!canCreate.value) return;

    creating.value = true;
    editingSlide.value = null;
    form.clearErrors();
    form.reset();
    showModal.value = true;
}

function startEdit(slide) {
    if (!canEdit.value) return;

    creating.value = false;
    editingSlide.value = slide;
    editForm.clearErrors();
    editForm.judul = slide.judul;
    editForm.subjudul = slide.subjudul || '';
    editForm.teks_alternatif = slide.teks_alternatif || '';
    editForm.label_cta = slide.label_cta || '';
    editForm.url_cta = slide.url_cta || '';
    editForm.aktif = !!slide.aktif;
    editForm.gambar = null;
    editForm.hapus_gambar = false;
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
}

function submit() {
    if (creating.value) {
        form.post(route('admin.cms.hero-carousel.simpan'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: closeModal,
        });

        return;
    }

    if (!editingSlide.value) return;

    editForm.put(route('admin.cms.hero-carousel.perbarui', editingSlide.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

async function destroy(slide) {
    if (!canDelete.value) return;

    if (!await confirm.confirm(`Hapus slide "${slide.judul}"?`)) return;

    router.delete(route('admin.cms.hero-carousel.hapus', slide.id), {
        preserveScroll: true,
        onError: () => toast.error('Gagal menghapus slide.'),
    });
}

function onReorder(event) {
    if (!canReorder.value || reordering.value) return;

    const previousIds = originalOrder.value.split(',').filter(Boolean);

    if (
        previousIds.length === 0
        || typeof event.oldIndex !== 'number'
        || typeof event.newIndex !== 'number'
    ) {
        return;
    }

    const ids = [...previousIds];
    const [moved] = ids.splice(event.oldIndex, 1);
    ids.splice(event.newIndex, 0, moved);

    if (ids.join(',') === previousIds.join(',')) return;

    reordering.value = true;

    router.post(route('admin.cms.hero-carousel.urutkan'), { slide: ids }, {
        preserveScroll: true,
        onError: () => {
            toast.error('Gagal menyimpan urutan.');
            router.reload({ only: ['slides'] });
        },
        onFinish: () => {
            reordering.value = false;
        },
    });
}
</script>

<template>
    <Head title="CMS - Hero Carousel" />
    <TataLetakDasbor
        title="Hero Carousel"
        subtitle="Kelola slide konten pada bagian hero landing page."
    >
        <HeroSlideTable
            :slides="props.slides"
            :reordering="reordering"
            :can-create="canCreate"
            :can-edit="canEdit"
            :can-delete="canDelete"
            :can-reorder="canReorder"
            @create="openCreate"
            @edit="startEdit"
            @delete="destroy"
            @reorder="onReorder"
        />

        <HeroSlideFormModal
            :show="showModal"
            :creating="creating"
            :form="modalForm"
            :editing-slide="editingSlide"
            @close="closeModal"
            @submit="submit"
        />
    </TataLetakDasbor>
</template>
