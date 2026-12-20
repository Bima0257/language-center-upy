<script setup>
import { Head, router } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import { IconClipboardCheck, IconClock, IconPlayerPlay } from '@tabler/icons-vue';
import { useGlobalLoading } from '@/Composables/useGlobalLoading';
import { useToast } from '@/Composables/useToast';
import {
    PREPARING_EXAM_ERROR,
    PREPARING_EXAM_MESSAGE,
    usePreloadAsetUjian,
} from '@/Modules/UjianModule/Composables/usePreloadAsetUjian';
import {
    keluarLayarPenuh,
    masukLayarPenuh,
} from '@/Modules/UjianModule/Composables/useLayarPenuhUjian';

defineProps({
    ujian: { type: Array, default: () => [] },
});

const toast = useToast();
const { beginGlobalLoading, endGlobalLoading } = useGlobalLoading();
const { preload } = usePreloadAsetUjian();
const memproses = ref(null);
let tokenLoadingMulai = null;

function selesaikanLoadingMulai() {
    if (tokenLoadingMulai === null) return;

    endGlobalLoading(tokenLoadingMulai);
    tokenLoadingMulai = null;
    memproses.value = null;
}

async function mulaiTryout(dataUjian) {
    if (memproses.value !== null) return;

    const permintaanLayarPenuh = masukLayarPenuh();
    memproses.value = dataUjian.id;
    tokenLoadingMulai = beginGlobalLoading({
        message: PREPARING_EXAM_MESSAGE,
        timeout: 0,
    });

    try {
        await preload(dataUjian.aset);
    } catch (error) {
        selesaikanLoadingMulai();
        keluarLayarPenuh();

        if (error?.name === 'AbortError') return;

        toast.error(error?.message || PREPARING_EXAM_ERROR);

        return;
    }

    await permintaanLayarPenuh;

    router.post(route('ujian.tryout.mulai', dataUjian.id), {}, {
        onFinish: () => selesaikanLoadingMulai(),
        onError: () => {
            selesaikanLoadingMulai();
            keluarLayarPenuh();
        },
        onException: () => {
            selesaikanLoadingMulai();
            keluarLayarPenuh();
        },
    });
}

onUnmounted(() => selesaikanLoadingMulai());
</script>

<template>
    <Head title="Tryout Tersedia" />
    <TataLetakDasbor title="Tryout Tersedia" subtitle="Pilih tryout yang ingin Anda kerjakan — bisa diulang kapan saja">
        <div v-if="ujian.length === 0" class="rounded-2xl border border-outline-variant/30 bg-surface-white p-6 text-center shadow-soft sm:p-10">
            <h2 class="mb-2 text-title-lg font-semibold text-text-heading">Belum Ada Tryout</h2>
            <p class="break-words text-body-md text-text-body">Saat ini belum ada ujian tryout yang dapat diikuti.</p>
        </div>

        <div v-else class="space-y-4">
            <BaseCard
                v-for="dataUjian in ujian"
                :key="dataUjian.id"
                padding="p-4 sm:p-6"
                class="flex flex-col justify-between gap-4 md:flex-row md:items-center"
            >
                <div class="min-w-0">
                    <div class="mb-1 flex flex-wrap items-center gap-2">
                        <h3 class="min-w-0 break-words text-lg font-semibold text-text-heading sm:text-title-lg">{{ dataUjian.judul }}</h3>
                        <span class="max-w-full break-words rounded-full bg-pastel-blue px-2.5 py-1 text-[12px] font-medium text-text-heading sm:px-3 sm:text-label-md">
                            {{ dataUjian.program_tes?.nama }}
                        </span>
                    </div>
                    <div v-if="dataUjian.deskripsi" class="prose prose-sm max-w-none break-words text-body-md text-text-body" v-html="dataUjian.deskripsi" />
                    <p class="mt-2 flex items-center gap-1.5 text-[12px] text-text-muted sm:text-label-md">
                        <IconClock :size="14" class="shrink-0" />
                        Durasi {{ dataUjian.durasi_menit }} menit
                    </p>
                </div>

                <BaseButton
                    type="button"
                    :disabled="memproses !== null"
                    class="w-full shrink-0 md:w-auto"
                    @click="mulaiTryout(dataUjian)"
                >
                    <IconPlayerPlay v-if="memproses !== dataUjian.id" :size="18" />
                    <IconClipboardCheck v-else :size="18" />
                    {{ memproses === dataUjian.id ? 'Menyiapkan...' : 'Mulai Tryout' }}
                </BaseButton>
            </BaseCard>
        </div>
    </TataLetakDasbor>
</template>
