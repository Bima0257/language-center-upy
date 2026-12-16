<script setup>
import { Link, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import {
    IconBell,
    IconBellRinging,
    IconCheck,
} from '@tabler/icons-vue';
import { useNotifikasi } from '@/Composables/useNotifikasi';
import {
    formatWaktuNotifikasi,
    ikonNotifikasi,
    urlNotifikasiAman,
    varianIconNotifikasi,
} from '@/constants/notifikasi';

const {
    jumlahBelumDibaca,
    terbaru,
    loading,
    muat,
    tandaiDibaca,
    tandaiSemuaDibaca,
} = useNotifikasi();

const open = ref(false);
const menuRef = ref(null);
const memprosesSemua = ref(false);
const membukaId = ref(null);
const errorMessage = ref('');

function toggleMenu() {
    open.value = !open.value;

    if (open.value) {
        muat();
    }
}

function tutupMenu() {
    open.value = false;
}

function onDocumentClick(event) {
    if (menuRef.value && !menuRef.value.contains(event.target)) {
        tutupMenu();
    }
}

function onEscape(event) {
    if (event.key === 'Escape') {
        tutupMenu();
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onEscape);
});

onUnmounted(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onEscape);
});

async function bukaNotifikasi(notifikasi) {
    if (membukaId.value !== null) return;

    membukaId.value = notifikasi.id;

    try {
        await tandaiDibaca(notifikasi);
    } catch {
        // Tetap buka halaman tujuan meski penandaan gagal.
    } finally {
        tutupMenu();
        membukaId.value = null;

        const tujuan = urlNotifikasiAman(notifikasi.url);

        if (tujuan !== null) {
            router.visit(tujuan);
        }
    }
}

async function tandaiSemua() {
    if (memprosesSemua.value) return;

    memprosesSemua.value = true;
    errorMessage.value = '';

    try {
        await tandaiSemuaDibaca();
    } catch {
        errorMessage.value = 'Gagal menandai semua notifikasi.';
    } finally {
        memprosesSemua.value = false;
    }
}
</script>

<template>
    <div ref="menuRef" class="relative">
        <button
            type="button"
            class="relative flex h-10 w-10 items-center justify-center rounded-full font-semibold text-text-body transition-colors hover:bg-surface-container-low dark:hover:bg-surface-container"
            :title="jumlahBelumDibaca > 0 ? `${jumlahBelumDibaca} notifikasi belum dibaca` : 'Notifikasi'"
            :aria-label="jumlahBelumDibaca > 0 ? `${jumlahBelumDibaca} notifikasi belum dibaca` : 'Notifikasi'"
            :aria-expanded="open"
            @click="toggleMenu"
        >
            <IconBellRinging v-if="jumlahBelumDibaca > 0" :size="22" stroke="1.5" />
            <IconBell v-else :size="22" stroke="1.5" />
            <span
                v-if="jumlahBelumDibaca > 0"
                class="absolute -right-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full border-2 border-surface-white bg-error-red px-1 text-[10px] font-bold leading-none text-on-error dark:border-surface-container-lowest"
            >
                {{ jumlahBelumDibaca > 99 ? '99+' : jumlahBelumDibaca }}
            </span>
        </button>

        <Transition
            enter-active-class="transition duration-100 ease-out"
            enter-from-class="transform scale-95 opacity-0"
            enter-to-class="transform scale-100 opacity-100"
            leave-active-class="transition duration-75 ease-in"
            leave-from-class="transform scale-100 opacity-100"
            leave-to-class="transform scale-95 opacity-0"
        >
            <div
                v-show="open"
                class="fixed left-4 right-4 top-[72px] z-50 overflow-hidden rounded-2xl border border-outline-variant bg-surface-white shadow-soft dark:border-outline-variant/60 dark:bg-surface-container-low sm:absolute sm:left-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-[360px] sm:max-w-[calc(100vw-2rem)]"
            >
                <div class="flex items-center justify-between gap-3 border-b border-outline-variant/30 px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-body-md font-semibold text-text-heading">Notifikasi</p>
                        <p class="text-label-md text-text-muted">
                            {{ jumlahBelumDibaca > 0 ? `${jumlahBelumDibaca} belum dibaca` : 'Semua sudah dibaca' }}
                        </p>
                    </div>
                    <button
                        v-if="jumlahBelumDibaca > 0"
                        type="button"
                        class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1.5 text-[11px] font-semibold text-secondary transition-colors hover:bg-surface-container-low disabled:opacity-50"
                        :disabled="memprosesSemua"
                        @click="tandaiSemua"
                    >
                        <IconCheck :size="14" />
                        Tandai semua
                    </button>
                </div>

                <div v-if="loading && terbaru.length === 0" class="px-4 py-8 text-center text-label-md text-text-muted">
                    Memuat notifikasi...
                </div>

                <div v-else-if="terbaru.length === 0" class="px-4 py-8 text-center">
                    <IconBell :size="32" stroke="1.5" class="mx-auto mb-2 text-text-muted" />
                    <p class="text-label-md text-text-muted">Belum ada notifikasi.</p>
                </div>

                <ul v-else class="max-h-[360px] divide-y divide-outline-variant/30 overflow-y-auto app-scrollbar">
                    <li v-for="notifikasi in terbaru" :key="notifikasi.id">
                        <button
                            type="button"
                            class="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors hover:bg-surface-container-low/70"
                            :class="notifikasi.dibaca ? '' : 'bg-primary-container/5'"
                            :aria-busy="membukaId === notifikasi.id"
                            @click="bukaNotifikasi(notifikasi)"
                        >
                            <BaseIconBadge :size="36" :variant="varianIconNotifikasi(notifikasi.tipe)">
                                <component :is="ikonNotifikasi(notifikasi.tipe)" :size="18" stroke="1.5" />
                            </BaseIconBadge>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-start gap-2">
                                    <span
                                        class="line-clamp-1 text-body-md font-semibold"
                                        :class="notifikasi.dibaca ? 'text-text-body' : 'text-text-heading'"
                                    >
                                        {{ notifikasi.judul }}
                                    </span>
                                    <span
                                        v-if="!notifikasi.dibaca"
                                        class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-secondary"
                                    ></span>
                                </span>
                                <span class="mt-0.5 line-clamp-2 block text-label-md text-text-muted">
                                    {{ notifikasi.pesan }}
                                </span>
                                <span class="mt-1 block text-[11px] text-text-muted">
                                    {{ formatWaktuNotifikasi(notifikasi.created_at) }}
                                </span>
                            </span>
                        </button>
                    </li>
                </ul>

                <p v-if="errorMessage" class="border-t border-outline-variant/30 px-4 py-2 text-[11px] text-error-red">
                    {{ errorMessage }}
                </p>

                <div class="border-t border-outline-variant/30 p-2">
                    <Link
                        :href="route('notifikasi.daftar')"
                        class="flex items-center justify-center rounded-xl px-3 py-2 text-label-md font-semibold text-secondary transition-colors hover:bg-surface-container-low"
                        @click="tutupMenu"
                    >
                        Lihat semua notifikasi
                    </Link>
                </div>
            </div>
        </Transition>
    </div>
</template>
