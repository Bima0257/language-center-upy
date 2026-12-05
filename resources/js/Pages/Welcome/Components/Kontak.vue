<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
    IconArrowRight,
    IconClock,
    IconExternalLink,
    IconFileText,
    IconMail,
    IconMapPin,
    IconPencil,
    IconPhone,
    IconUser,
} from '@tabler/icons-vue';
import BaseButton from '@/Components/Base/BaseButton.vue';
import BaseFieldLabel from '@/Components/Base/BaseFieldLabel.vue';
import BaseInput from '@/Components/Base/BaseInput.vue';
import BaseTextarea from '@/Components/Base/BaseTextarea.vue';
import { sosialMediaMeta } from '@/constants/sosialMedia';

const props = defineProps({
    kontak: { type: Object, required: true },
    subjekKontak: { type: Array, default: () => [] },
});

const form = useForm({
    nama: '',
    email: '',
    subjek: '',
    pesan: '',
    website: '',
});

const sukses = ref(false);

const infoKontak = computed(() => [
    props.kontak.alamat && {
        key: 'alamat',
        label: 'Alamat',
        value: props.kontak.alamat,
        href: props.kontak.maps_url || null,
        external: Boolean(props.kontak.maps_url),
        icon: IconMapPin,
    },
    props.kontak.email && {
        key: 'email',
        label: 'Email',
        value: props.kontak.email,
        href: `mailto:${props.kontak.email}`,
        external: false,
        icon: IconMail,
    },
    props.kontak.telepon && {
        key: 'telepon',
        label: 'Telepon',
        value: props.kontak.telepon,
        href: teleponHref(props.kontak.telepon),
        external: false,
        icon: IconPhone,
    },
    props.kontak.jam_operasional && {
        key: 'jam-operasional',
        label: 'Jam Operasional',
        value: props.kontak.jam_operasional,
        href: null,
        external: false,
        icon: IconClock,
    },
].filter(Boolean));

const socialLinks = computed(() => (props.kontak.sosial_media ?? []).map((item) => {
    const meta = sosialMediaMeta(item.platform);

    return {
        platform: item.platform,
        url: item.url,
        label: meta.label,
        icon: meta.icon,
    };
}));

function teleponHref(value) {
    return `tel:${String(value).replace(/[^\d+]/g, '')}`;
}

function kirim() {
    sukses.value = false;

    form.post(route('kontak.kirim'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            sukses.value = true;
        },
        onError: () => {
            sukses.value = false;
        },
    });
}
</script>

<template>
    <section id="kontak" class="mb-12 w-full scroll-mt-[88px] md:scroll-mt-4" aria-labelledby="kontak-heading">
        <div class="contact-layout">
            <div class="contact-header">
                <span class="block h-[3px] w-10 rounded-full bg-accent" aria-hidden="true" />

                <h2 id="kontak-heading" class="mt-3 text-[26px] font-bold leading-tight text-text-heading md:text-[28px]">
                    Contact Us
                </h2>
                <p class="mt-2 max-w-[640px] text-[14px] leading-relaxed text-text-muted">
                    Hubungi kami untuk informasi program tes, jadwal, pendaftaran, dan layanan lainnya.
                </p>
            </div>

            <div class="contact-info">
                <div v-if="infoKontak.length" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div
                        v-for="item in infoKontak"
                        :key="item.key"
                        class="flex h-full min-w-0 items-center gap-3 rounded-lg border border-outline-variant/60 bg-surface-white p-3"
                        :class="{ 'sm:col-span-3': item.key === 'alamat' }"
                    >
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            aria-hidden="true"
                        >
                            <component :is="item.icon" :size="18" stroke="1.5" />
                        </span>

                        <span class="h-8 w-px shrink-0 bg-outline-variant/60" aria-hidden="true" />

                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold text-text-heading">{{ item.label }}</p>
                            <a
                                v-if="item.href"
                                :href="item.href"
                                :target="item.external ? '_blank' : undefined"
                                :rel="item.external ? 'noopener noreferrer' : undefined"
                                class="mt-1 inline-flex max-w-full items-center gap-1 break-words text-[13px] leading-relaxed text-text-muted transition-colors hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2"
                                :class="{ 'break-all': item.key === 'email' }"
                            >
                                {{ item.value }}
                                <IconExternalLink v-if="item.external" :size="13" class="shrink-0" aria-hidden="true" />
                            </a>
                            <p
                                v-else
                                class="mt-1 break-words text-[13px] leading-relaxed text-text-muted"
                            >
                                {{ item.value }}
                            </p>
                        </div>
                    </div>
                </div>

                <div v-if="socialLinks.length" class="mt-4 flex flex-wrap items-center gap-3">
                    <h3 class="text-[14px] font-semibold text-text-heading">Ikuti Kami</h3>
                    <span class="h-6 w-px bg-outline-variant/60" aria-hidden="true" />

                    <div class="flex flex-wrap gap-2">
                        <a
                            v-for="item in socialLinks"
                            :key="item.platform"
                            :href="item.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="item.label"
                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-surface-container-low text-text-body transition-colors hover:bg-surface-white hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2 motion-reduce:transition-none"
                        >
                            <component :is="item.icon" :size="17" aria-hidden="true" />
                        </a>
                    </div>
                </div>
            </div>

            <form
                class="contact-form self-start rounded-xl border border-outline-variant/60 bg-surface-white p-4 md:p-5 lg:p-6"
                aria-label="Formulir kontak"
                @submit.prevent="kirim"
            >
                <div class="mb-5">
                    <h3 class="text-[18px] font-semibold text-text-heading md:text-[20px]">
                        Kirim Pesan Kepada Kami
                    </h3>
                    <p class="mt-1.5 text-[13px] leading-relaxed text-text-muted">
                        Sampaikan pertanyaan, masukan, atau informasi yang Anda butuhkan melalui formulir berikut.
                    </p>
                </div>

                <div class="space-y-4">
                    <div
                        v-if="form.errors.form"
                        role="alert"
                        class="rounded-lg border border-error-red/30 bg-error-container px-3.5 py-3 text-[13px] leading-relaxed text-on-error-container"
                    >
                        {{ form.errors.form }}
                    </div>

                    <div>
                        <BaseFieldLabel for="kontak-nama">Nama Lengkap</BaseFieldLabel>
                        <BaseInput
                            id="kontak-nama"
                            v-model="form.nama"
                            size="sm"
                            type="text"
                            autocomplete="name"
                            placeholder="Masukkan nama lengkap Anda"
                            required
                            maxlength="100"
                            :leading-icon="IconUser"
                            :error="Boolean(form.errors.nama)"
                            :aria-invalid="Boolean(form.errors.nama)"
                            :aria-describedby="form.errors.nama ? 'kontak-nama-error' : undefined"
                            :class="{ 'border-error-red': form.errors.nama }"
                            class="placeholder:text-text-muted"
                        />
                        <p v-if="form.errors.nama" id="kontak-nama-error" class="mt-1 text-[12px] text-error-red">
                            {{ form.errors.nama }}
                        </p>
                    </div>

                    <div>
                        <BaseFieldLabel for="kontak-email">Email</BaseFieldLabel>
                        <BaseInput
                            id="kontak-email"
                            v-model="form.email"
                            size="sm"
                            type="email"
                            autocomplete="email"
                            placeholder="Masukkan email Anda"
                            required
                            maxlength="150"
                            :leading-icon="IconMail"
                            :error="Boolean(form.errors.email)"
                            :aria-invalid="Boolean(form.errors.email)"
                            :aria-describedby="form.errors.email ? 'kontak-email-error' : undefined"
                            :class="{ 'border-error-red': form.errors.email }"
                            class="placeholder:text-text-muted"
                        />
                        <p v-if="form.errors.email" id="kontak-email-error" class="mt-1 text-[12px] text-error-red">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <BaseFieldLabel for="kontak-subjek">Subjek</BaseFieldLabel>
                        <div class="relative">
                            <IconFileText
                                :size="18"
                                class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-muted"
                                aria-hidden="true"
                            />
                            <select
                                id="kontak-subjek"
                                v-model="form.subjek"
                                required
                                class="h-11 w-full rounded-lg border border-outline-variant bg-surface-container-lowest pl-10 pr-3.5 text-[16px] text-text-body transition-all focus:border-secondary focus:outline-none focus:ring-2 focus:ring-secondary/20 sm:text-[14px]"
                                :class="{ 'border-error-red': form.errors.subjek }"
                                :aria-invalid="Boolean(form.errors.subjek)"
                                :aria-describedby="form.errors.subjek ? 'kontak-subjek-error' : undefined"
                            >
                                <option value="" disabled>Pilih subjek pesan</option>
                                <option
                                    v-for="option in subjekKontak"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>
                        <p v-if="form.errors.subjek" id="kontak-subjek-error" class="mt-1 text-[12px] text-error-red">
                            {{ form.errors.subjek }}
                        </p>
                    </div>

                    <div>
                        <BaseFieldLabel for="kontak-pesan">Pesan</BaseFieldLabel>
                        <BaseTextarea
                            id="kontak-pesan"
                            v-model="form.pesan"
                            size="sm"
                            rows="5"
                            required
                            maxlength="2000"
                            placeholder="Tulis pesan Anda di sini..."
                            :leading-icon="IconPencil"
                            :error="Boolean(form.errors.pesan)"
                            :aria-invalid="Boolean(form.errors.pesan)"
                            :aria-describedby="form.errors.pesan ? 'kontak-pesan-error' : undefined"
                            :class="{ 'border-error-red': form.errors.pesan }"
                            class="resize-y placeholder:text-text-muted"
                        />
                        <p v-if="form.errors.pesan" id="kontak-pesan-error" class="mt-1 text-[12px] text-error-red">
                            {{ form.errors.pesan }}
                        </p>
                    </div>

                    <input
                        v-model="form.website"
                        type="text"
                        name="website"
                        tabindex="-1"
                        autocomplete="off"
                        class="hidden"
                        aria-hidden="true"
                    />

                    <BaseButton
                        type="submit"
                        variant="primary"
                        shape="rounded"
                        size="xs"
                        class="h-11 w-full"
                        :disabled="form.processing"
                    >
                        <span
                            v-if="form.processing"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent motion-reduce:animate-none"
                            aria-hidden="true"
                        />
                        {{ form.processing ? 'Mengirim Pesan...' : 'Kirim Pesan' }}
                        <IconArrowRight v-if="!form.processing" :size="16" aria-hidden="true" />
                    </BaseButton>

                    <div
                        v-if="sukses"
                        role="status"
                        aria-live="polite"
                        class="rounded-lg border border-success/30 bg-success-container px-3.5 py-3 text-[13px] leading-relaxed text-on-success-container"
                    >
                        Pesan Anda berhasil dikirim. Terima kasih telah menghubungi kami.
                    </div>
                </div>
            </form>

            <div class="contact-map">
                <div
                    v-if="kontak.maps_embed_url"
                    class="overflow-hidden rounded-lg border border-outline-variant/60 bg-surface-container-low"
                >
                    <iframe
                        :src="kontak.maps_embed_url"
                        title="Lokasi UPY Language Test"
                        class="h-[200px] w-full border-0 sm:h-[220px] lg:h-[240px]"
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen
                    ></iframe>
                </div>

                <div
                    v-else
                    class="rounded-lg border border-outline-variant/60 bg-surface-container-low p-4"
                >
                    <p class="text-[13px] leading-relaxed text-text-muted">
                        {{ kontak.alamat || 'Lokasi belum tersedia.' }}
                    </p>
                    <a
                        v-if="kontak.maps_url"
                        :href="kontak.maps_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-2 inline-flex items-center gap-1 text-[13px] font-medium text-primary transition-colors hover:text-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2"
                    >
                        Lihat di Google Maps
                        <IconExternalLink :size="13" aria-hidden="true" />
                    </a>
                </div>

                <div
                    v-if="kontak.maps_embed_url && kontak.maps_url"
                    class="mt-2 flex flex-wrap items-center justify-between gap-2"
                >
                    <a
                        :href="kontak.maps_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-9 items-center gap-1 rounded-lg px-2 py-1.5 text-[13px] font-medium text-primary transition-colors hover:bg-surface-container-low hover:text-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-secondary/40 focus-visible:ring-offset-2"
                    >
                        Lihat di Google Maps
                        <IconExternalLink :size="13" aria-hidden="true" />
                    </a>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.contact-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    grid-template-areas:
        "header"
        "info"
        "form"
        "map";
    gap: 1.5rem;
}

.contact-header {
    grid-area: header;
}

.contact-info {
    grid-area: info;
}

.contact-form {
    grid-area: form;
}

.contact-map {
    grid-area: map;
}

@media (min-width: 1024px) {
    .contact-layout {
        grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
        grid-template-areas:
            "header form"
            "info form"
            "map form";
        gap: 2rem;
        align-items: start;
    }
}
</style>
