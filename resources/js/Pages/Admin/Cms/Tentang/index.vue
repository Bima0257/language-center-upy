<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { IconArrowDown, IconArrowUp, IconCircleCheck, IconPencil, IconPlus, IconTrash } from '@tabler/icons-vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BaseToggle from '@/Components/Base/BaseToggle.vue';
import FileUpload from '@/Components/Shared/FileUpload.vue';
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';
import RichTextViewer from '@/Components/Shared/RichTextViewer.vue';

const props = defineProps({
    tentang: { type: Object, default: null },
});

const page = usePage();
const canUpdate = computed(() => {
    const roles = page.props.auth?.roles || [];
    const permissions = page.props.auth?.permissions || [];

    return roles.includes('superadmin') || permissions.includes('admin.cms.tentang.perbarui');
});

const isEditing = ref(false);

const form = useForm({
    judul: props.tentang?.judul ?? '',
    nama: props.tentang?.nama ?? '',
    deskripsi: props.tentang?.deskripsi ?? '',
    poin: (props.tentang?.poin ?? []).map((poin) => ({
        judul: poin.judul ?? '',
        deskripsi: poin.deskripsi ?? '',
    })),
    aktif: props.tentang?.aktif ?? true,
    gambar: null,
});

const previewGambar = computed(() => (form.gambar ? null : props.tentang?.gambar_url || null));

const poinTampil = computed(() => (
    (props.tentang?.poin ?? []).filter((poin) => poin.judul || poin.deskripsi)
));

function resetFormDefaults() {
    form.defaults({
        judul: props.tentang?.judul ?? '',
        nama: props.tentang?.nama ?? '',
        deskripsi: props.tentang?.deskripsi ?? '',
        poin: (props.tentang?.poin ?? []).map((poin) => ({
            judul: poin.judul ?? '',
            deskripsi: poin.deskripsi ?? '',
        })),
        aktif: props.tentang?.aktif ?? true,
        gambar: null,
    });
}

function mulaiEdit() {
    if (!canUpdate.value) return;

    form.clearErrors();
    resetFormDefaults();
    form.reset();
    isEditing.value = true;
}

function batalEdit() {
    form.reset();
    form.clearErrors();
    isEditing.value = false;
}

function submit() {
    if (!canUpdate.value) return;

    form.put(route('admin.cms.tentang.perbarui'), {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            form.reset('gambar');
            isEditing.value = false;
        },
        onError: () => {
            isEditing.value = true;
        },
    });
}

function tambahPoin() {
    if (form.poin.length >= 10) return;

    form.poin.push({ judul: '', deskripsi: '' });
}

function hapusPoin(index) {
    form.poin.splice(index, 1);
}

function naikkanPoin(index) {
    if (index === 0) return;

    const sebelumnya = form.poin[index - 1];
    form.poin[index - 1] = form.poin[index];
    form.poin[index] = sebelumnya;
}

function turunkanPoin(index) {
    if (index === form.poin.length - 1) return;

    const berikutnya = form.poin[index + 1];
    form.poin[index + 1] = form.poin[index];
    form.poin[index] = berikutnya;
}
</script>

<template>
    <Head title="CMS - Tentang" />
    <TataLetakDasbor
        title="Tentang"
        subtitle="Kelola konten section Tentang pada landing page."
    >
        <BaseCard>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-title-lg font-semibold text-text-heading">Konten Tentang</h2>
                        <BaseBadge
                            v-if="props.tentang"
                            :variant="props.tentang.aktif ? 'success' : 'neutral'"
                        >
                            {{ props.tentang.aktif ? 'Aktif' : 'Nonaktif' }}
                        </BaseBadge>
                    </div>
                    <p class="mt-1 text-label-md text-text-muted">
                        Konten section Tentang yang tampil di landing page.
                    </p>
                </div>

                <BaseButton
                    v-if="!isEditing && canUpdate"
                    type="button"
                    variant="secondary"
                    size="sm"
                    @click="mulaiEdit"
                >
                    <IconPencil :size="16" />
                    {{ props.tentang ? 'Edit' : 'Tambah Konten' }}
                </BaseButton>
            </div>

            <div v-if="!isEditing" class="mt-4">
                <div
                    v-if="!props.tentang"
                    class="rounded-xl border border-dashed border-outline-variant/60 px-4 py-6 text-center text-label-md text-text-muted"
                >
                    Belum ada konten Tentang. Klik “Tambah Konten” untuk mengisi.
                </div>

                <div
                    v-else
                    class="grid gap-5"
                    :class="props.tentang.gambar_url ? 'lg:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)] lg:items-start' : ''"
                >
                    <div>
                        <div v-if="props.tentang.nama" class="mb-4">
                            <p class="text-label-md text-text-muted">Nama Lengkap Lembaga</p>
                            <p class="mt-1 text-body-md font-semibold text-text-heading">
                                {{ props.tentang.nama }}
                            </p>
                        </div>

                        <p class="text-label-md text-text-muted">Judul</p>
                        <h3 class="mt-1 text-title-lg font-semibold text-text-heading">
                            {{ props.tentang.judul }}
                        </h3>

                        <p class="mt-4 text-label-md text-text-muted">Deskripsi</p>
                        <RichTextViewer
                            :content="props.tentang.deskripsi"
                            variant="muted"
                            class="mt-1 text-body-md leading-relaxed"
                        />

                        <div v-if="poinTampil.length" class="mt-5">
                            <p class="text-label-md font-semibold text-text-heading">Poin Tentang</p>
                            <ul class="mt-3 space-y-3">
                                <li
                                    v-for="(poin, index) in poinTampil"
                                    :key="index"
                                    class="flex items-start gap-2.5"
                                >
                                    <IconCircleCheck
                                        :size="18"
                                        class="mt-0.5 shrink-0 text-primary"
                                        stroke="1.5"
                                    />
                                    <div class="min-w-0">
                                        <p class="text-body-md font-semibold leading-snug text-text-heading">
                                            {{ poin.judul }}
                                        </p>
                                        <p
                                            v-if="poin.deskripsi"
                                            class="mt-1 text-label-md leading-relaxed text-text-muted"
                                        >
                                            {{ poin.deskripsi }}
                                        </p>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div
                        v-if="props.tentang.gambar_url"
                        class="self-start overflow-hidden rounded-xl border border-outline-variant/50 bg-surface-container-low"
                    >
                        <img
                            :src="props.tentang.gambar_url"
                            :alt="props.tentang.judul"
                            class="aspect-[3/2] max-h-[280px] w-full object-cover"
                            loading="lazy"
                        />
                    </div>
                </div>
            </div>

            <form v-else class="mt-4" @submit.prevent="submit">
                <div class="grid gap-4">
                    <div>
                        <label class="mb-1.5 block text-label-md font-medium text-text-heading">Nama Lengkap Lembaga *</label>
                        <input
                            v-model="form.nama"
                            type="text"
                            required
                            maxlength="150"
                            placeholder="Universitas PGRI Yogyakarta"
                            class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                        />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-error-red">{{ form.errors.nama }}</p>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Judul *</label>
                    <input
                        v-model="form.judul"
                        type="text"
                        required
                        maxlength="120"
                        placeholder="Tentang UPY Language Test"
                        class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                    />
                    <p v-if="form.errors.judul" class="mt-1 text-xs text-error-red">{{ form.errors.judul }}</p>
                </div>

                <div class="mt-4 grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start">
                    <div>
                        <label class="mb-1.5 block text-label-md font-medium text-text-heading">Deskripsi *</label>
                        <RichTextEditor
                            v-model="form.deskripsi"
                            placeholder="Tuliskan informasi mengenai UPY Language Test..."
                            :min-height="'220px'"
                        />
                        <p class="mt-1 text-xs text-text-muted">Maksimal 10.000 karakter termasuk format.</p>
                        <p v-if="form.errors.deskripsi" class="mt-1 text-xs text-error-red">{{ form.errors.deskripsi }}</p>
                    </div>

                    <div class="space-y-3">
                        <FileUpload
                            v-model="form.gambar"
                            label="Gambar Tentang"
                            accept="image/jpeg,image/png,image/webp"
                            media-type="image"
                            variant="dropzone"
                            preview-in-dropzone
                            preview-action="edit"
                            preview-height-class="max-h-40"
                            placeholder="Pilih gambar tentang"
                            :hint="`JPG, PNG, atau WebP. Maks. ${$page.props.image?.uploadMaxMb ?? 5}MB, otomatis dikompres ke maks ${$page.props.image?.outputMaxMb ?? 2}MB.`"
                            :preview-url="previewGambar"
                            :error="form.errors.gambar"
                        />

                        <BaseToggle
                            :model-value="form.aktif"
                            label="Tampilkan section Tentang"
                            on-label="Aktif"
                            off-label="Nonaktif"
                            @update:model-value="form.aktif = $event"
                        />
                    </div>
                </div>

                <div class="mt-5 border-t border-outline-variant/30 pt-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-title-lg font-semibold text-text-heading">Poin Tentang</h3>
                            <p class="mt-0.5 text-xs text-text-muted">Informasi tambahan yang tampil di bawah deskripsi. Maksimal 10 poin.</p>
                        </div>
                        <BaseButton
                            type="button"
                            variant="secondary"
                            size="sm"
                            :disabled="form.poin.length >= 10"
                            @click="tambahPoin"
                        >
                            <IconPlus :size="16" /> Tambah Poin
                        </BaseButton>
                    </div>

                    <div v-if="form.poin.length" class="mt-4 space-y-3">
                        <div
                            v-for="(poin, index) in form.poin"
                            :key="index"
                            class="rounded-xl border border-outline-variant/60 p-4"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wide text-text-muted">Poin {{ index + 1 }}</span>
                                <div class="flex items-center gap-1">
                                    <BaseIconButton
                                        :size="32"
                                        :disabled="index === 0"
                                        aria-label="Naikkan poin"
                                        @click="naikkanPoin(index)"
                                    >
                                        <IconArrowUp :size="16" />
                                    </BaseIconButton>
                                    <BaseIconButton
                                        :size="32"
                                        :disabled="index === form.poin.length - 1"
                                        aria-label="Turunkan poin"
                                        @click="turunkanPoin(index)"
                                    >
                                        <IconArrowDown :size="16" />
                                    </BaseIconButton>
                                    <BaseIconButton
                                        :size="32"
                                        variant="ghost-danger"
                                        aria-label="Hapus poin"
                                        @click="hapusPoin(index)"
                                    >
                                        <IconTrash :size="16" />
                                    </BaseIconButton>
                                </div>
                            </div>

                            <div class="mt-3 space-y-3">
                                <div>
                                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Judul Poin *</label>
                                    <input
                                        v-model="poin.judul"
                                        type="text"
                                        required
                                        maxlength="150"
                                        placeholder="Contoh: Standar Validitas Internasional & Mitra Resmi ETS"
                                        class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                                    />
                                    <p v-if="form.errors['poin.' + index + '.judul']" class="mt-1 text-xs text-error-red">
                                        {{ form.errors['poin.' + index + '.judul'] }}
                                    </p>
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-label-md font-medium text-text-heading">Deskripsi</label>
                                    <textarea
                                        v-model="poin.deskripsi"
                                        rows="2"
                                        maxlength="500"
                                        placeholder="Deskripsi singkat poin..."
                                        class="w-full resize-none rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md leading-relaxed text-text-body focus:border-secondary focus:outline-none"
                                    ></textarea>
                                    <p v-if="form.errors['poin.' + index + '.deskripsi']" class="mt-1 text-xs text-error-red">
                                        {{ form.errors['poin.' + index + '.deskripsi'] }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p v-else class="mt-4 rounded-xl border border-dashed border-outline-variant/60 px-4 py-3 text-sm text-text-muted">
                        Belum ada poin. Klik “Tambah Poin” untuk menambahkan.
                    </p>
                </div>

                <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-outline-variant/30 pt-4">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        :disabled="form.processing"
                        @click="batalEdit"
                    >
                        Batal
                    </BaseButton>
                    <BaseButton type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </BaseButton>
                </div>
            </form>
        </BaseCard>
    </TataLetakDasbor>
</template>
