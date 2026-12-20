<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import TataLetakDasbor from '@/Layouts/TataLetakDasbor.vue';
import PrecheckHeader from '@/Pages/Ujian/PemeriksaanAwal/Components/PrecheckHeader.vue';
import DeviceCheckSection from '@/Pages/Ujian/PemeriksaanAwal/Components/DeviceCheckSection.vue';
import CameraCheckSection from '@/Pages/Ujian/PemeriksaanAwal/Components/CameraCheckSection.vue';
import SelfieCaptureSection from '@/Pages/Ujian/PemeriksaanAwal/Components/SelfieCaptureSection.vue';
import ConnectionCheckSection from '@/Pages/Ujian/PemeriksaanAwal/Components/ConnectionCheckSection.vue';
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
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';

const props = defineProps({
    slotUjian: { type: Object, required: true },
    asetUjian: { type: Array, default: () => [] },
});

const toast = useToast();
const { beginGlobalLoading, endGlobalLoading } = useGlobalLoading();
const { preload } = usePreloadAsetUjian();
const sedangMenyiapkan = ref(false);
let tokenLoadingMulai = null;

const selfieSectionRef = ref(null);
const photoPreview = ref(null);
const photoBlob = ref(null);
const cameraStream = ref(null);
const cameraChecking = ref(false);
const cameraError = ref('');

const deviceType = ref(null);
const deviceOk = ref(false);
const cameraOk = ref(false);
const connectionStatus = ref('memeriksa');

const connectionOk = computed(() => connectionStatus.value === 'stabil');
const allChecked = computed(() => deviceOk.value && cameraOk.value && photoBlob.value !== null && connectionOk.value);

let connectionController = null;

async function checkConnection() {
    connectionController?.abort();

    if (!navigator.onLine) {
        connectionStatus.value = 'bermasalah';
        return;
    }

    connectionController = new AbortController();
    connectionStatus.value = 'memeriksa';

    const timeout = setTimeout(() => connectionController.abort(), 5000);

    try {
        const response = await fetch('/up', {
            method: 'GET',
            cache: 'no-store',
            headers: { Accept: 'application/json' },
            signal: connectionController.signal,
        });

        connectionStatus.value = response.ok ? 'stabil' : 'bermasalah';
    } catch {
        connectionStatus.value = 'bermasalah';
    } finally {
        clearTimeout(timeout);
    }
}

function tandaiKoneksiTerputus() {
    connectionController?.abort();
    connectionStatus.value = 'bermasalah';
}

const lateDeadline = computed(() => {
    const start = (props.slotUjian.waktu_mulai || '00:00').substring(0, 5);
    const [h, m] = start.split(':').map(Number);
    const tolerance = props.slotUjian.toleransi_keterlambatan_menit ?? 15;
    const totalMin = h * 60 + m + tolerance;
    const dh = Math.floor(totalMin / 60) % 24;
    const dm = totalMin % 60;
    return String(dh).padStart(2, '0') + ':' + String(dm).padStart(2, '0');
});

const form = useForm({
    jenis_perangkat: '',
    agen_pengguna_perangkat: '',
    platform_perangkat: '',
    max_touch_points: 0,
    swafoto: null,
});

function detectDevice() {
    const ua = navigator.userAgent || '';
    const platform = navigator.platform || navigator.userAgentData?.platform || '';
    const maxTouchPoints = Number(navigator.maxTouchPoints || 0);
    const mobileHint = navigator.userAgentData?.mobile === true;

    if (
        /(iPad|Tablet|PlayBook|Silk|Kindle|Android(?!.*Mobile))/i.test(ua)
        || (platform === 'MacIntel' && maxTouchPoints > 1)
    ) {
        deviceType.value = 'tablet';
        deviceOk.value = false;
        return;
    }

    if (
        mobileHint
        || /(Android|iPhone|iPod|Mobile|Opera Mini|Opera Mobi|IEMobile)/i.test(ua)
    ) {
        deviceType.value = 'mobile';
        deviceOk.value = false;
        return;
    }

    deviceType.value = 'desktop';
    deviceOk.value = true;
}

function checkCamera() {
    cameraChecking.value = true;
    cameraError.value = '';
    navigator.mediaDevices?.getUserMedia({ video: true })
        .then((stream) => {
            cameraStream.value = stream;
            cameraOk.value = true;
            cameraChecking.value = false;
            nextTick(() => {
                selfieSectionRef.value?.attachStream(stream);
            });
        })
        .catch(() => {
            cameraOk.value = false;
            cameraChecking.value = false;
            cameraError.value = 'Kamera tidak terdeteksi. Izinkan akses kamera di browser, lalu coba lagi.';
        });
}

async function capturePhoto() {
    const blob = await selfieSectionRef.value?.captureFrame();
    if (!blob) return;

    photoBlob.value = blob;
    photoPreview.value = URL.createObjectURL(blob);
    form.swafoto = new File([blob], 'swafoto.jpg', { type: 'image/jpeg' });
}

function retakePhoto() {
    if (photoPreview.value) {
        URL.revokeObjectURL(photoPreview.value);
    }
    photoPreview.value = null;
    photoBlob.value = null;
    form.swafoto = null;
}

function stopTracks() {
    if (cameraStream.value) {
        cameraStream.value.getTracks().forEach(t => t.stop());
        cameraStream.value = null;
    }
}

function selesaikanLoadingMulai() {
    if (tokenLoadingMulai === null) return;

    endGlobalLoading(tokenLoadingMulai);
    tokenLoadingMulai = null;
    sedangMenyiapkan.value = false;
}

async function startExam() {
    if (sedangMenyiapkan.value || form.processing) return;

    const permintaanLayarPenuh = masukLayarPenuh();
    form.jenis_perangkat = deviceType.value;
    form.agen_pengguna_perangkat = navigator.userAgent || '';
    form.platform_perangkat = navigator.platform || navigator.userAgentData?.platform || '';
    form.max_touch_points = Number(navigator.maxTouchPoints || 0);

    sedangMenyiapkan.value = true;
    tokenLoadingMulai = beginGlobalLoading({
        message: PREPARING_EXAM_MESSAGE,
        timeout: 0,
    });

    try {
        await preload(props.asetUjian);
    } catch (error) {
        selesaikanLoadingMulai();
        keluarLayarPenuh();

        if (error?.name === 'AbortError') return;

        toast.error(error?.message || PREPARING_EXAM_ERROR);

        return;
    }

    await permintaanLayarPenuh;

    form.post(route('ujian.mulai', props.slotUjian.id), {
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

onMounted(() => {
    window.addEventListener('online', checkConnection);
    window.addEventListener('offline', tandaiKoneksiTerputus);
    checkConnection();
});

onUnmounted(() => {
    stopTracks();
    selesaikanLoadingMulai();
    connectionController?.abort();
    window.removeEventListener('online', checkConnection);
    window.removeEventListener('offline', tandaiKoneksiTerputus);
    if (photoPreview.value) {
        URL.revokeObjectURL(photoPreview.value);
    }
});

detectDevice();
</script>

<template>
    <Head title="Persiapan Ujian" />
    <TataLetakDasbor
        title="Persiapan Ujian"
        subtitle="Periksa perangkat dan identitas sebelum mulai"
        hide-header
        :back-href="route('ujian.resmi')"
        back-label="Kembali ke Ujian Resmi"
    >
        <div class="mx-auto max-w-4xl">
            <BaseCard padding="p-5 sm:p-6">
                <div class="space-y-4">
                    <PrecheckHeader :slot-ujian="slotUjian" :late-deadline="lateDeadline" />

                    <SelfieCaptureSection
                        ref="selfieSectionRef"
                        :camera-ok="cameraOk"
                        :camera-checking="cameraChecking"
                        :camera-error="cameraError"
                        :photo-preview="photoPreview"
                        @check="checkCamera"
                        @capture="capturePhoto"
                        @retake="retakePhoto"
                    />

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        <DeviceCheckSection :device-type="deviceType" :device-ok="deviceOk" />
                        <CameraCheckSection
                            :camera-ok="cameraOk"
                            :camera-checking="cameraChecking"
                            :camera-error="cameraError"
                            :photo-preview="photoPreview"
                        />
                        <ConnectionCheckSection :status="connectionStatus" @retry="checkConnection" />
                    </div>

                    <BaseButton
                        @click="startExam"
                        :disabled="!allChecked || form.processing || sedangMenyiapkan"
                        size="xl"
                        class="w-full"
                    >
                        {{ form.processing ? 'Memulai...' : 'Mulai Ujian' }}
                    </BaseButton>
                </div>
            </BaseCard>
        </div>
    </TataLetakDasbor>
</template>
