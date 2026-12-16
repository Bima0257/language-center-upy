<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { IconArrowDown, IconArrowUp, IconPencil, IconPlus, IconTrash } from '@tabler/icons-vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import BaseBadge from '@/Components/Base/BaseBadge.vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseCard from '@/Components/Base/BaseCard.vue';
import BaseToggle from '@/Components/Base/BaseToggle.vue';
import DropDown from '@/Components/Shared/DropDown.vue';
import { sosialMediaMeta, sosialMediaOptions } from '@/constants/sosialMedia';

const props = defineProps({
    kontak: { type: Object, default: null },
});

const page = usePage();
const canUpdate = computed(() => {
    const roles = page.props.auth?.roles || [];
    const permissions = page.props.auth?.permissions || [];

    return roles.includes('superadmin') || permissions.includes('admin.cms.kontak.perbarui');
});

const isEditing = ref(false);

const form = useForm({
    alamat: props.kontak?.alamat ?? '',
    telepon: props.kontak?.telepon ?? '',
    email: props.kontak?.email ?? '',
    jam_operasional: props.kontak?.jam_operasional ?? '',
    maps_url: props.kontak?.maps_url ?? '',
    maps_embed_url: props.kontak?.maps_embed_url ?? '',
    sosial_media: (props.kontak?.sosial_media ?? []).map((item) => ({
        platform: item.platform ?? 'instagram',
        url: item.url ?? '',
    })),
    aktif: props.kontak?.aktif ?? true,
});

const sosialMedia = computed(() => (
    (props.kontak?.sosial_media ?? []).map((item) => ({
        ...item,
        meta: sosialMediaMeta(item.platform),
    }))
));

const barisKontak = computed(() => {
    const kontak = props.kontak;

    if (!kontak) return [];

    return [
        { label: 'Alamat', value: kontak.alamat, multiline: true },
        {
            label: 'Telepon',
            value: kontak.telepon,
            href: kontak.telepon ? `tel:${String(kontak.telepon).replace(/\s+/g, '')}` : null,
        },
        {
            label: 'Email',
            value: kontak.email,
            href: kontak.email ? `mailto:${kontak.email}` : null,
        },
        { label: 'Jam Operasional', value: kontak.jam_operasional },
        {
            label: 'Maps',
            value: kontak.maps_url,
            href: kontak.maps_url,
            linkLabel: 'Buka di Google Maps',
            external: true,
        },
    ].filter((baris) => baris.value !== null && baris.value !== undefined && String(baris.value).trim() !== '');
});

const mapsEmbedPattern = /^https:\/\/(www\.|maps\.)?google\.com\/maps\/embed\?/i;

const mapsEmbedPreview = computed(() => {
    const url = String(form.maps_embed_url || '').trim();

    return mapsEmbedPattern.test(url) ? url : null;
});

const mapsEmbedTidakValid = computed(() => {
    const url = String(form.maps_embed_url || '').trim();

    return url !== '' && !mapsEmbedPattern.test(url);
});

const mapsEmbedTersimpan = computed(() => {
    const url = String(props.kontak?.maps_embed_url || '').trim();

    return mapsEmbedPattern.test(url) ? url : null;
});

function resetFormDefaults() {
    form.defaults({
        alamat: props.kontak?.alamat ?? '',
        telepon: props.kontak?.telepon ?? '',
        email: props.kontak?.email ?? '',
        jam_operasional: props.kontak?.jam_operasional ?? '',
        maps_url: props.kontak?.maps_url ?? '',
        maps_embed_url: props.kontak?.maps_embed_url ?? '',
        sosial_media: (props.kontak?.sosial_media ?? []).map((item) => ({
            platform: item.platform ?? 'instagram',
            url: item.url ?? '',
        })),
        aktif: props.kontak?.aktif ?? true,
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

    form.put(route('admin.cms.kontak.perbarui'), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            isEditing.value = false;
        },
        onError: () => {
            isEditing.value = true;
        },
    });
}

function tambahSocialMedia() {
    if (form.sosial_media.length >= 10) return;

    form.sosial_media.push({ platform: 'instagram', url: '' });
}

function hapusSocialMedia(index) {
    form.sosial_media.splice(index, 1);
}

function naikkanSocialMedia(index) {
    if (index === 0) return;

    const sebelumnya = form.sosial_media[index - 1];
    form.sosial_media[index - 1] = form.sosial_media[index];
    form.sosial_media[index] = sebelumnya;
}

function turunkanSocialMedia(index) {
    if (index === form.sosial_media.length - 1) return;

    const berikutnya = form.sosial_media[index + 1];
    form.sosial_media[index + 1] = form.sosial_media[index];
    form.sosial_media[index] = berikutnya;
}
</script>

<template>
    <Head title="CMS - Kontak" />
    <TataLetakDasbor
        title="Kontak & Social Media"
        subtitle="Kelola informasi kontak dan tautan social media pada landing page."
    >
        <BaseCard>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-title-lg font-semibold text-text-heading">Informasi Kontak</h2>
                        <BaseBadge
                            v-if="props.kontak"
                            :variant="props.kontak.aktif ? 'success' : 'neutral'"
                        >
                            {{ props.kontak.aktif ? 'Aktif' : 'Nonaktif' }}
                        </BaseBadge>
                    </div>
                    <p class="mt-1 text-label-md text-text-muted">
                        Kontak dan social media yang tampil di landing page.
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
                    {{ props.kontak ? 'Edit' : 'Tambah Kontak' }}
                </BaseButton>
            </div>

            <div v-if="!isEditing" class="mt-4">
                <div
                    v-if="!props.kontak"
                    class="rounded-xl border border-dashed border-outline-variant/60 px-4 py-6 text-center text-label-md text-text-muted"
                >
                    {{ canUpdate
                        ? 'Belum ada informasi kontak. Klik “Tambah Kontak” untuk mengisi.'
                        : 'Belum ada informasi kontak.' }}
                </div>

                <template v-else>
                    <dl v-if="barisKontak.length" class="divide-y divide-outline-variant/40">
                        <div
                            v-for="baris in barisKontak"
                            :key="baris.label"
                            class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[minmax(0,12rem)_1fr] sm:gap-4"
                        >
                            <dt class="text-label-md text-text-muted">{{ baris.label }}</dt>
                            <dd
                                class="min-w-0 break-words text-body-md text-text-heading"
                                :class="baris.multiline ? 'whitespace-pre-line' : ''"
                            >
                                <a
                                    v-if="baris.href"
                                    :href="baris.href"
                                    :target="baris.external ? '_blank' : undefined"
                                    :rel="baris.external ? 'noopener noreferrer' : undefined"
                                    class="font-medium text-secondary hover:underline"
                                >
                                    {{ baris.linkLabel || baris.value }}
                                </a>
                                <span v-else>{{ baris.value }}</span>
                            </dd>
                        </div>
                    </dl>

                    <div v-if="sosialMedia.length" class="mt-5 border-t border-outline-variant/40 pt-5">
                        <h3 class="text-label-md font-semibold text-text-heading">Social Media</h3>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a
                                v-for="item in sosialMedia"
                                :key="`${item.platform}-${item.url}`"
                                :href="item.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 rounded-full border border-outline-variant px-3 py-1.5 text-label-md font-medium text-text-body transition-colors hover:border-secondary hover:text-secondary"
                            >
                                <component :is="item.meta.icon" :size="16" />
                                {{ item.meta.label }}
                            </a>
                        </div>
                    </div>

                    <div v-if="mapsEmbedTersimpan" class="mt-5 border-t border-outline-variant/40 pt-5">
                        <h3 class="text-label-md font-semibold text-text-heading">Peta Lokasi</h3>
                        <div class="mt-3 overflow-hidden rounded-xl border border-outline-variant/50 bg-surface-container-low">
                            <iframe
                                :src="mapsEmbedTersimpan"
                                class="h-64 w-full border-0"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen
                                title="Peta lokasi"
                            ></iframe>
                        </div>
                    </div>
                </template>
            </div>

            <form v-else class="mt-5" @submit.prevent="submit">
                <div class="space-y-5">
                    <div>
                        <label class="mb-1.5 block text-label-md font-medium text-text-heading">Alamat</label>
                        <textarea
                            v-model="form.alamat"
                            rows="3"
                            maxlength="500"
                            placeholder="Alamat kantor atau pusat layanan..."
                            class="w-full resize-none rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md leading-relaxed text-text-body focus:border-secondary focus:outline-none"
                        ></textarea>
                        <p class="mt-1 text-xs text-text-muted">Minimal salah satu dari alamat, telepon, atau email harus diisi.</p>
                        <p v-if="form.errors.alamat" class="mt-1 text-xs text-error-red">{{ form.errors.alamat }}</p>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-label-md font-medium text-text-heading">Telepon</label>
                            <input
                                v-model="form.telepon"
                                type="text"
                                maxlength="30"
                                placeholder="+62 813-2581-5705"
                                class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                            />
                            <p v-if="form.errors.telepon" class="mt-1 text-xs text-error-red">{{ form.errors.telepon }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-label-md font-medium text-text-heading">Email</label>
                            <input
                                v-model="form.email"
                                type="email"
                                maxlength="150"
                                placeholder="languagecenter@upy.ac.id"
                                class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                            />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-error-red">{{ form.errors.email }}</p>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-label-md font-medium text-text-heading">Jam Operasional</label>
                            <input
                                v-model="form.jam_operasional"
                                type="text"
                                maxlength="150"
                                placeholder="Senin–Jumat, 08.00–16.00 WIB"
                                class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                            />
                            <p v-if="form.errors.jam_operasional" class="mt-1 text-xs text-error-red">{{ form.errors.jam_operasional }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-label-md font-medium text-text-heading">Link Google Maps</label>
                            <input
                                v-model="form.maps_url"
                                type="url"
                                maxlength="2048"
                                placeholder="https://maps.google.com/..."
                                class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                            />
                            <p v-if="form.errors.maps_url" class="mt-1 text-xs text-error-red">{{ form.errors.maps_url }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-label-md font-medium text-text-heading">URL Embed Google Maps</label>
                        <input
                            v-model="form.maps_embed_url"
                            type="url"
                            maxlength="2048"
                            placeholder="https://www.google.com/maps/embed?pb=..."
                            class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                        />
                        <p class="mt-1 text-xs text-text-muted">Tempel nilai src dari iframe Google Maps, bukan seluruh tag iframe.</p>
                        <p v-if="form.errors.maps_embed_url" class="mt-1 text-xs text-error-red">{{ form.errors.maps_embed_url }}</p>

                        <div v-if="mapsEmbedPreview" class="mt-3 overflow-hidden rounded-xl border border-outline-variant/50 bg-surface-container-low">
                            <iframe
                                :src="mapsEmbedPreview"
                                class="h-64 w-full border-0"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen
                                title="Pratinjau Google Maps"
                            ></iframe>
                        </div>
                        <p
                            v-else-if="mapsEmbedTidakValid && !form.errors.maps_embed_url"
                            class="mt-2 text-xs text-error-red"
                        >
                            URL embed belum valid. Gunakan URL Google Maps Embed, contoh https://www.google.com/maps/embed?pb=...
                        </p>
                        <p
                            v-else-if="!form.errors.maps_embed_url"
                            class="mt-2 text-xs text-text-muted"
                        >
                            Pratinjau peta akan muncul setelah URL valid diisi.
                        </p>
                    </div>

                    <div class="border-t border-outline-variant/30 pt-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-title-lg font-semibold text-text-heading">Social Media</h3>
                                <p class="mt-0.5 text-xs text-text-muted">Tambahkan tautan social media. Maksimal 10.</p>
                            </div>
                            <BaseButton
                                type="button"
                                variant="secondary"
                                size="sm"
                                :disabled="form.sosial_media.length >= 10"
                                @click="tambahSocialMedia"
                            >
                                <IconPlus :size="16" /> Tambah Social Media
                            </BaseButton>
                        </div>

                        <div v-if="form.sosial_media.length" class="mt-4 space-y-3">
                            <div
                                v-for="(item, index) in form.sosial_media"
                                :key="index"
                                class="rounded-xl border border-outline-variant/60 p-4"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-wide text-text-muted">Social {{ index + 1 }}</span>
                                    <div class="flex items-center gap-1">
                                        <BaseIconButton
                                            :size="32"
                                            :disabled="index === 0"
                                            aria-label="Naikkan social media"
                                            @click="naikkanSocialMedia(index)"
                                        >
                                            <IconArrowUp :size="16" />
                                        </BaseIconButton>
                                        <BaseIconButton
                                            :size="32"
                                            :disabled="index === form.sosial_media.length - 1"
                                            aria-label="Turunkan social media"
                                            @click="turunkanSocialMedia(index)"
                                        >
                                            <IconArrowDown :size="16" />
                                        </BaseIconButton>
                                        <BaseIconButton
                                            :size="32"
                                            variant="ghost-danger"
                                            aria-label="Hapus social media"
                                            @click="hapusSocialMedia(index)"
                                        >
                                            <IconTrash :size="16" />
                                        </BaseIconButton>
                                    </div>
                                </div>

                                <div class="mt-3 grid gap-3 md:grid-cols-[220px_minmax(0,1fr)] md:items-start">
                                    <div>
                                        <DropDown
                                            v-model="item.platform"
                                            :options="sosialMediaOptions"
                                            option-label="label"
                                            option-value="value"
                                            placeholder="Pilih platform"
                                        />
                                        <p v-if="form.errors['sosial_media.' + index + '.platform']" class="mt-1 text-xs text-error-red">
                                            {{ form.errors['sosial_media.' + index + '.platform'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <input
                                            v-model="item.url"
                                            type="url"
                                            maxlength="2048"
                                            placeholder="https://..."
                                            class="w-full rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 text-body-md text-text-body focus:border-secondary focus:outline-none"
                                        />
                                        <p class="mt-1 text-xs text-text-muted">Gunakan URL lengkap, contoh https://wa.me/62813...</p>
                                        <p v-if="form.errors['sosial_media.' + index + '.url']" class="mt-1 text-xs text-error-red">
                                            {{ form.errors['sosial_media.' + index + '.url'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p v-else class="mt-4 rounded-xl border border-dashed border-outline-variant/60 px-4 py-3 text-sm text-text-muted">
                            Belum ada social media. Klik “Tambah Social Media” untuk menambahkan.
                        </p>
                    </div>

                    <BaseToggle
                        :model-value="form.aktif"
                        label="Tampilkan kontak & social media"
                        on-label="Aktif"
                        off-label="Nonaktif"
                        @update:model-value="form.aktif = $event"
                    />
                </div>

                <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-outline-variant/30 pt-5">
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
