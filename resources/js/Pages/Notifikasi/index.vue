<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { ref } from 'vue';
import { IconBell, IconChecks } from '@tabler/icons-vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import EmptyState from '@/Components/Shared/EmptyState.vue';
import Pagination from '@/Components/Shared/Pagination.vue';
import {
    formatWaktuNotifikasi,
    ikonNotifikasi,
    urlNotifikasiAman,
    varianBadgeNotifikasi,
    varianIconNotifikasi,
} from '@/constants/notifikasi';

defineProps({
    notifikasi: { type: Object, required: true },
    filters: { type: Object, default: () => ({ status: 'semua' }) },
    jumlahBelumDibaca: { type: Number, default: 0 },
});

const memprosesSemua = ref(false);
const membukaId = ref(null);
const errorMessage = ref('');

function filterClass(aktif) {
    return aktif
        ? 'bg-primary-container text-on-primary-container'
        : 'text-text-body hover:bg-surface-container-low';
}

async function bukaNotifikasi(notifikasi) {
    if (membukaId.value !== null) return;

    const tujuan = urlNotifikasiAman(notifikasi.url);

    if (notifikasi.dibaca) {
        if (tujuan !== null) router.visit(tujuan);
        return;
    }

    membukaId.value = notifikasi.id;
    errorMessage.value = '';

    try {
        await axios.patch(
            route('notifikasi.baca', notifikasi.id),
            {},
            { headers: { Accept: 'application/json' } },
        );

        membukaId.value = null;

        if (tujuan !== null) {
            router.visit(tujuan);
        } else {
            router.reload({
                only: ['notifikasi', 'jumlahBelumDibaca'],
                preserveScroll: true,
            });
        }
    } catch {
        errorMessage.value = 'Gagal menandai notifikasi sebagai dibaca. Coba lagi.';
    } finally {
        membukaId.value = null;
    }
}

async function tandaiSemua() {
    if (memprosesSemua.value) return;

    memprosesSemua.value = true;
    errorMessage.value = '';

    try {
        await axios.patch(
            route('notifikasi.semua.baca'),
            {},
            { headers: { Accept: 'application/json' } },
        );

        router.reload({
            only: ['notifikasi', 'jumlahBelumDibaca'],
            preserveScroll: true,
        });
    } catch {
        errorMessage.value = 'Gagal menandai semua notifikasi sebagai dibaca. Coba lagi.';
    } finally {
        memprosesSemua.value = false;
    }
}
</script>

<template>
    <Head title="Notifikasi" />

    <TataLetakDasbor
        title="Notifikasi"
        subtitle="Pantau aktivitas pendaftaran, ujian, sertifikat, dan pesan terbaru."
    >
        <div class="space-y-4">
            <p
                v-if="errorMessage"
                role="alert"
                class="rounded-2xl border border-error-red/30 bg-error-red/5 px-4 py-3 text-label-md text-error-red"
            >
                {{ errorMessage }}
            </p>

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-outline-variant/30 bg-surface-white px-3 py-2 shadow-standard dark:bg-surface-container-low">
                <div class="flex items-center gap-1">
                    <Link
                        :href="route('notifikasi.daftar')"
                        class="rounded-full px-4 py-2 text-label-md font-semibold transition-colors"
                        :class="filterClass(filters.status === 'semua')"
                        preserve-scroll
                    >
                        Semua
                    </Link>
                    <Link
                        :href="route('notifikasi.daftar', { status: 'belum' })"
                        class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-label-md font-semibold transition-colors"
                        :class="filterClass(filters.status === 'belum')"
                        preserve-scroll
                    >
                        Belum dibaca
                        <BaseBadge v-if="jumlahBelumDibaca > 0" variant="secondary">
                            {{ jumlahBelumDibaca }}
                        </BaseBadge>
                    </Link>
                </div>

                <BaseButton
                    v-if="jumlahBelumDibaca > 0"
                    variant="secondary"
                    size="sm"
                    :disabled="memprosesSemua"
                    @click="tandaiSemua"
                >
                    <IconChecks :size="16" />
                    Tandai semua dibaca
                </BaseButton>
            </div>

            <EmptyState
                v-if="notifikasi.data.length === 0"
                :icon="IconBell"
                title="Belum ada notifikasi"
                description="Notifikasi akan muncul di sini saat ada aktivitas pada akun Anda."
            />

            <div
                v-else
                class="divide-y divide-outline-variant/30 overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-white shadow-standard dark:bg-surface-container-low"
            >
                <article
                    v-for="item in notifikasi.data"
                    :key="item.id"
                >
                    <button
                        type="button"
                        class="flex w-full items-start gap-3 px-4 py-4 text-left transition-colors hover:bg-surface-container-low/70"
                        :class="item.dibaca ? '' : 'bg-primary-container/5'"
                        :aria-busy="membukaId === item.id"
                        @click="bukaNotifikasi(item)"
                    >
                        <BaseIconBadge :size="40" :variant="varianIconNotifikasi(item.tipe)">
                            <component :is="ikonNotifikasi(item.tipe)" :size="20" stroke="1.5" />
                        </BaseIconBadge>

                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <BaseBadge :variant="varianBadgeNotifikasi(item.tipe)">
                                    {{ item.tipe_label }}
                                </BaseBadge>
                                <span
                                    v-if="!item.dibaca"
                                    class="h-1.5 w-1.5 rounded-full bg-secondary"
                                    aria-label="Belum dibaca"
                                ></span>
                                <span class="ml-auto text-[11px] text-text-muted">
                                    {{ formatWaktuNotifikasi(item.created_at) }}
                                </span>
                            </span>

                            <span
                                class="mt-1 block text-body-md font-semibold"
                                :class="item.dibaca ? 'text-text-body' : 'text-text-heading'"
                            >
                                {{ item.judul }}
                            </span>
                            <span class="mt-0.5 block text-label-md leading-relaxed text-text-muted">
                                {{ item.pesan }}
                            </span>
                        </span>
                    </button>
                </article>
            </div>

            <Pagination
                :links="notifikasi.links"
                :total="notifikasi.total"
                :per-page="notifikasi.per_page"
                :current-page="notifikasi.current_page"
                :last-page="notifikasi.last_page"
            />
        </div>
    </TataLetakDasbor>
</template>
