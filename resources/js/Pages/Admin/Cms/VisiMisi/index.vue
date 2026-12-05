<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { IconArrowDown, IconArrowUp, IconPlus, IconTrash } from '@tabler/icons-vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BaseToggle from '@/Components/Base/BaseToggle.vue';
import RichTextEditor from '@/Components/Shared/RichTextEditor.vue';

const props = defineProps({
    visiMisi: { type: Object, default: null },
});

const form = useForm({
    visi: props.visiMisi?.visi ?? '',
    misi: props.visiMisi?.misi?.length ? [...props.visiMisi.misi] : [''],
    aktif: props.visiMisi?.aktif ?? true,
});

function submit() {
    form.put(route('admin.cms.visi-misi.perbarui'), {
        preserveScroll: true,
    });
}

function tambahMisi() {
    if (form.misi.length >= 10) return;

    form.misi.push('');
}

function hapusMisi(index) {
    if (form.misi.length <= 1) return;

    form.misi.splice(index, 1);
}

function naikkanMisi(index) {
    if (index === 0) return;

    const sebelumnya = form.misi[index - 1];
    form.misi[index - 1] = form.misi[index];
    form.misi[index] = sebelumnya;
}

function turunkanMisi(index) {
    if (index === form.misi.length - 1) return;

    const berikutnya = form.misi[index + 1];
    form.misi[index + 1] = form.misi[index];
    form.misi[index] = berikutnya;
}
</script>

<template>
    <Head title="CMS - Visi & Misi" />
    <TataLetakDasbor
        title="Visi & Misi"
        subtitle="Kelola visi dan misi pada landing page."
    >
        <form @submit.prevent="submit">
            <BaseCard>
                <div class="space-y-5">
                    <div>
                        <label class="mb-1.5 block text-label-md font-medium text-text-heading">Visi *</label>
                        <RichTextEditor
                            v-model="form.visi"
                            placeholder="Tuliskan visi UPY Language Test..."
                            :min-height="'160px'"
                        />
                        <p class="mt-1 text-xs text-text-muted">Maksimal 10.000 karakter termasuk format.</p>
                        <p v-if="form.errors.visi" class="mt-1 text-xs text-error-red">{{ form.errors.visi }}</p>
                    </div>

                    <div class="border-t border-outline-variant/30 pt-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-title-lg font-semibold text-text-heading">Misi</h3>
                                <p class="mt-0.5 text-xs text-text-muted">Tambahkan poin misi. Minimal 1, maksimal 10. Maksimal 2.000 karakter per misi.</p>
                            </div>
                            <BaseButton
                                type="button"
                                variant="secondary"
                                size="sm"
                                :disabled="form.misi.length >= 10"
                                @click="tambahMisi"
                            >
                                <IconPlus :size="16" /> Tambah Misi
                            </BaseButton>
                        </div>

                        <div class="mt-4 space-y-3">
                            <div
                                v-for="(misi, index) in form.misi"
                                :key="index"
                                class="rounded-xl border border-outline-variant/60 p-4"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-wide text-text-muted">Misi {{ index + 1 }}</span>
                                    <div class="flex items-center gap-1">
                                        <BaseIconButton
                                            :size="32"
                                            :disabled="index === 0"
                                            aria-label="Naikkan misi"
                                            @click="naikkanMisi(index)"
                                        >
                                            <IconArrowUp :size="16" />
                                        </BaseIconButton>
                                        <BaseIconButton
                                            :size="32"
                                            :disabled="index === form.misi.length - 1"
                                            aria-label="Turunkan misi"
                                            @click="turunkanMisi(index)"
                                        >
                                            <IconArrowDown :size="16" />
                                        </BaseIconButton>
                                        <BaseIconButton
                                            :size="32"
                                            variant="ghost-danger"
                                            :disabled="form.misi.length <= 1"
                                            aria-label="Hapus misi"
                                            @click="hapusMisi(index)"
                                        >
                                            <IconTrash :size="16" />
                                        </BaseIconButton>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <RichTextEditor
                                        v-model="form.misi[index]"
                                        placeholder="Tuliskan poin misi..."
                                        :min-height="'110px'"
                                    />
                                    <p v-if="form.errors['misi.' + index]" class="mt-1 text-xs text-error-red">
                                        {{ form.errors['misi.' + index] }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <BaseToggle
                        :model-value="form.aktif"
                        label="Tampilkan section Visi & Misi"
                        on-label="Aktif"
                        off-label="Nonaktif"
                        @update:model-value="form.aktif = $event"
                    />
                </div>

                <div class="mt-6 flex justify-end border-t border-outline-variant/30 pt-5">
                    <BaseButton type="submit" :disabled="form.processing">
                        Simpan Perubahan
                    </BaseButton>
                </div>
            </BaseCard>
        </form>
    </TataLetakDasbor>
</template>
