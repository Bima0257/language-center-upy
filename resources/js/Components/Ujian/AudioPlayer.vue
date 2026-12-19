<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import axios from 'axios';
import { useMediaLoad } from '@/Composables/useMediaLoad';
import { IconVolume, IconPlayerPlayFilled, IconPlayerPauseFilled } from '@tabler/icons-vue';

const props = defineProps({
    src: { type: String, required: true },
    title: { type: String, default: '' },
    strip: { type: Boolean, default: false },
    bar: { type: Boolean, default: false },
    compact: { type: Boolean, default: false },
    sekaliPutar: { type: Boolean, default: false },
    sesiUjianId: { type: String, default: null },
    materiSoalId: { type: String, default: null },
    playbackKey: { type: String, default: '' },
    sudahDiputar: { type: Boolean, default: false },
    terkunciAudioLain: { type: Boolean, default: false },
});

const emit = defineEmits([
    'audio-requested',
    'audio-request-failed',
    'audio-started',
    'audio-ended',
    'audio-sudah-diputar',
    'audio-error',
]);

const { loading, onLoad, onError } = useMediaLoad(() => props.src);
const isPlaying = ref(false);
const audioRef = ref(null);
const barRef = ref(null);
const currentTime = ref(0);
const duration = ref(0);
const progress = ref(0);
const sudahDimulaiLokal = ref(false);
const audioSelesaiLokal = ref(false);
const ditolakServer = ref(false);
const sedangMemulai = ref(false);
let dibongkar = false;

const sekaliAktif = computed(
    () => props.sekaliPutar && Boolean(props.materiSoalId),
);

const terkunciPermanen = computed(() => (
    sekaliAktif.value
    && (
        audioSelesaiLokal.value
        || ditolakServer.value
        || (props.sudahDiputar && !sudahDimulaiLokal.value)
    )
));

const tombolNonaktif = computed(() => (
    sekaliAktif.value
    && (
        terkunciPermanen.value
        || sedangMemulai.value
        || props.terkunciAudioLain
        || (!sudahDimulaiLokal.value && !props.sesiUjianId)
    )
));

const judulTombol = computed(() => {
    if (!sekaliAktif.value) return '';

    if (terkunciPermanen.value) {
        return 'Audio sudah diputar dan tidak dapat diputar ulang.';
    }

    if (props.terkunciAudioLain) {
        return 'Selesaikan audio yang sedang diputar terlebih dahulu.';
    }

    return '';
});

function onPlay() {
    if (sekaliAktif.value && !sudahDimulaiLokal.value) {
        audioRef.value?.pause();
        return;
    }

    isPlaying.value = true;
}

function onPause() {
    isPlaying.value = false;
}

function onEnded() {
    isPlaying.value = false;

    if (!sekaliAktif.value) return;

    audioSelesaiLokal.value = true;
    emit('audio-ended', props.materiSoalId);
}

async function mulaiSekaliPutar() {
    if (!audioRef.value || sedangMemulai.value) return;

    const materiId = props.materiSoalId;
    const sesiId = props.sesiUjianId;
    const playbackKey = props.playbackKey;
    sedangMemulai.value = true;
    emit('audio-requested', materiId);

    try {
        await axios.post(route('ujian.putar-audio', [sesiId, materiId]));

        if (
            dibongkar
            || props.materiSoalId !== materiId
            || props.playbackKey !== playbackKey
        ) {
            emit('audio-request-failed', materiId);
            emit('audio-sudah-diputar', materiId);
            return;
        }

        sudahDimulaiLokal.value = true;
        emit('audio-started', materiId);

        try {
            await audioRef.value.play();
        } catch {
            audioSelesaiLokal.value = true;
            emit('audio-ended', materiId);
            emit('audio-error', 'Gagal memutar audio.');
        }
    } catch (error) {
        emit('audio-request-failed', materiId);

        if (error?.response?.status === 409) {
            ditolakServer.value = true;
            emit('audio-sudah-diputar', materiId);
            emit(
                'audio-error',
                error?.response?.data?.message || 'Audio hanya dapat diputar 1 kali.',
            );
        } else {
            emit(
                'audio-error',
                error?.response?.data?.message || error?.message || 'Gagal memutar audio.',
            );
        }
    } finally {
        sedangMemulai.value = false;
    }
}

async function togglePlay() {
    if (!audioRef.value) return;

    if (!sekaliAktif.value) {
        if (audioRef.value.paused) {
            audioRef.value.play().catch(() => {});
        } else {
            audioRef.value.pause();
        }

        return;
    }

    if (tombolNonaktif.value) return;

    if (sudahDimulaiLokal.value) {
        if (audioRef.value.paused) {
            audioRef.value.play().catch(() => {});
        } else {
            audioRef.value.pause();
        }

        return;
    }

    await mulaiSekaliPutar();
}

function onTimeUpdate() {
    currentTime.value = audioRef.value?.currentTime || 0;
    progress.value = duration.value > 0 ? (currentTime.value / duration.value) * 100 : 0;
}

function onLoadedMetadata() {
    duration.value = audioRef.value?.duration || 0;
    onLoad();
}

function onSeek(e) {
    if (sekaliAktif.value) return;

    const bar = barRef.value;
    if (!bar || !audioRef.value || !duration.value) return;
    const rect = bar.getBoundingClientRect();
    const ratio = Math.min(Math.max((e.clientX - rect.left) / rect.width, 0), 1);
    audioRef.value.currentTime = ratio * duration.value;
    onTimeUpdate();
}

function formatTime(seconds) {
    if (!seconds || isNaN(seconds)) return '0:00';
    const m = Math.floor(seconds / 60);
    const s = Math.floor(seconds % 60);
    return `${m}:${s.toString().padStart(2, '0')}`;
}

function resetPemutaranLokal(materiId = props.materiSoalId) {
    if (sudahDimulaiLokal.value && !audioSelesaiLokal.value) {
        emit('audio-ended', materiId);
    }

    audioRef.value?.pause();
    isPlaying.value = false;
    sudahDimulaiLokal.value = false;
    audioSelesaiLokal.value = false;
    ditolakServer.value = false;
    sedangMemulai.value = false;
    currentTime.value = 0;
    duration.value = 0;
    progress.value = 0;
}

watch(
    () => [props.materiSoalId, props.src, props.playbackKey],
    ([materiBaru, srcBaru, playbackKeyBaru], [materiLama, srcLama, playbackKeyLama]) => {
        if (
            materiBaru === materiLama
            && srcBaru === srcLama
            && playbackKeyBaru === playbackKeyLama
        ) {
            return;
        }

        resetPemutaranLokal(materiLama);
    },
);

onBeforeUnmount(() => {
    dibongkar = true;
    resetPemutaranLokal(props.materiSoalId);
});
</script>

<template>
    <!-- MODE BAR: horizontal compact untuk fixed bottom -->
    <div v-if="bar"
         class="bg-surface-white flex items-center"
         :class="compact ? 'gap-2 px-3 py-2' : 'gap-4 px-6 py-3.5'">
        <audio ref="audioRef" :src="src" preload="metadata" class="hidden"
               @timeupdate="onTimeUpdate"
               @loadedmetadata="onLoadedMetadata"
               @error="onError"
               @play="onPlay"
               @pause="onPause"
               @ended="onEnded"></audio>

        <div v-if="loading" class="flex-1">
             <BaseMediaLoader
                 media-type="audio"
                 :skeleton-class="compact ? 'h-8' : 'h-10'"
             />
        </div>

        <template v-else>
            <button
                type="button"
                :disabled="tombolNonaktif"
                :title="judulTombol || undefined"
                :aria-label="judulTombol || 'Play audio'"
                @click="togglePlay"
                class="rounded-full bg-pastel-blue flex items-center justify-center text-secondary hover:bg-secondary hover:text-on-secondary transition-colors shrink-0 font-semibold disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-pastel-blue disabled:hover:text-secondary"
                :class="compact ? 'h-8 w-8' : 'h-10 w-10'">
                 <IconPlayerPlayFilled v-if="!isPlaying" :size="compact ? 16 : 18" />
                 <IconPlayerPauseFilled v-else :size="compact ? 16 : 18" />
            </button>

             <span
                 class="font-mono tabular-nums text-text-heading shrink-0"
                 :class="compact ? 'text-xs' : 'text-label-md'"
             >{{ formatTime(currentTime) }}</span>

            <div ref="barRef" @click="onSeek"
                 class="relative flex-1 h-[6px] bg-track-neutral rounded-full group"
                 :class="sekaliAktif ? 'cursor-default' : 'cursor-pointer'">
                <div class="absolute top-0 left-0 h-full bg-secondary rounded-full"
                     :style="{ width: progress + '%' }"></div>
                <div class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-3 h-3 bg-surface-white border-2 border-secondary rounded-full opacity-0 group-hover:opacity-100 group-active:opacity-100 pointer-coarse:opacity-100 transition-opacity"
                     :style="{ left: progress + '%' }"></div>
            </div>

             <span
                 class="font-mono tabular-nums text-text-muted shrink-0"
                 :class="compact ? 'text-xs' : 'text-label-md'"
             >{{ formatTime(duration) }}</span>

            <BaseIconButton :size="compact ? 28 : 32" title="Volume" aria-label="Volume">
                <IconVolume :size="compact ? 18 : 20" />
            </BaseIconButton>
        </template>
    </div>

    <!-- MODE LAMA: strip (menempel kartu) / kartu vertikal -->
    <div v-else
         class="bg-surface-white flex flex-col gap-4"
         :class="strip ? 'p-6 border-t border-outline-variant' : 'p-6 rounded-2xl border border-outline-variant/30'">
        <audio ref="audioRef" :src="src" preload="metadata" class="hidden"
               @timeupdate="onTimeUpdate"
               @loadedmetadata="onLoadedMetadata"
               @error="onError"
               @play="onPlay"
               @pause="onPause"
               @ended="onEnded"></audio>

        <BaseMediaLoader
            v-if="loading"
            media-type="audio"
            skeleton-class="h-12"
        />

        <template v-else>
        <div class="flex justify-between items-center text-text-heading font-label-md text-label-md">
            <span>{{ formatTime(currentTime) }}</span>
            <span class="text-text-muted">{{ formatTime(duration) }}</span>
        </div>

        <div ref="barRef" @click="onSeek"
             class="relative w-full h-[6px] bg-track-neutral rounded-full group"
             :class="sekaliAktif ? 'cursor-default' : 'cursor-pointer'">
            <div class="absolute top-0 left-0 h-full bg-secondary rounded-full"
                 :style="{ width: progress + '%' }"></div>
            <div class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-3 h-3 bg-surface-white border-2 border-secondary rounded-full opacity-0 group-hover:opacity-100 group-active:opacity-100 pointer-coarse:opacity-100 transition-opacity"
                 :style="{ left: progress + '%' }"></div>
        </div>

        <div class="flex justify-between items-center mt-2">
            <div class="flex items-center gap-4">
                <button
                    type="button"
                    :disabled="tombolNonaktif"
                    :title="judulTombol || undefined"
                    :aria-label="judulTombol || 'Play audio'"
                    @click="togglePlay"
                    class="w-10 h-10 rounded-full bg-pastel-blue flex items-center justify-center text-secondary hover:bg-secondary hover:text-on-secondary transition-colors shrink-0 font-semibold disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-pastel-blue disabled:hover:text-secondary">
                    <IconPlayerPlayFilled v-if="!isPlaying" :size="18" />
                    <IconPlayerPauseFilled v-else :size="18" />
                </button>
                <span v-if="title" class="font-title-lg text-title-lg text-text-heading">{{ title }}</span>
            </div>
            <BaseIconButton :size="32" title="Volume" aria-label="Volume">
                <IconVolume :size="20" />
            </BaseIconButton>
        </div>
        </template>
    </div>
</template>
