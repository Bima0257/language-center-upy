import { ref, onUnmounted } from 'vue';
import axios from 'axios';

export function useKeamananUjian({
    sesiUjianId,
    heartbeatInterval = 30000,
    batasPelanggaran: batasPelanggaranInput = 3,
    jumlahPelanggaran: jumlahPelanggaranAwal = 0,
    onHeartbeat = null,
    onSesiDihentikan = null,
}) {
    const violations = ref([]);
    const isFullscreen = ref(false);
    const batasAwal = Number(batasPelanggaranInput);
    const batasPelanggaran = batasPelanggaranInput !== null
        && batasPelanggaranInput !== undefined
        && Number.isFinite(batasAwal)
        ? Math.max(0, batasAwal)
        : 3;
    const strikeCount = ref(Math.max(0, Number(jumlahPelanggaranAwal) || 0));
    let heartbeatTimer = null;
    let abaikanPelanggaranFullscreen = false;

    function activate() {
        isFullscreen.value = Boolean(document.fullscreenElement);
        enterFullscreen();
        addListeners();
        startHeartbeat();
    }

    function deactivate() {
        removeListeners();
        stopHeartbeat();
    }

    function enterFullscreen() {
        if (document.fullscreenElement) {
            isFullscreen.value = true;
            return;
        }

        if (typeof document.documentElement.requestFullscreen !== 'function') {
            return;
        }

        document.documentElement.requestFullscreen()
            .then(() => {
                isFullscreen.value = true;
            })
            .catch(() => {
                isFullscreen.value = false;
            });
    }

    function exitFullscreen() {
        abaikanPelanggaranFullscreen = true;

        if (document.fullscreenElement && typeof document.exitFullscreen === 'function') {
            document.exitFullscreen().catch(() => {});
        }

        isFullscreen.value = false;
    }

    function setAbaikanPelanggaranFullscreen(nilai) {
        abaikanPelanggaranFullscreen = Boolean(nilai);
    }

    function tanganiSesiTidakAktif(error) {
        if (error?.response?.status !== 409) return;

        const data = error.response.data ?? {};

        if (data.dihentikan || data.status_sesi === 'terminated') {
            onSesiDihentikan?.(data);
            return;
        }

        exitFullscreen();
        window.location.href = '/dasbor';
    }

    function logViolation(type, metadata = {}) {
        axios.post(route('ujian.catat-pelanggaran', sesiUjianId), {
            jenis: type,
            metadata,
        }).then(res => {
            const jumlah = res.data?.jumlah_pelanggaran ?? res.data?.jumlahPelanggaran;
            const sesiAktif = res.data?.sesi_aktif ?? res.data?.sesiAktif;

            if (Number.isFinite(Number(jumlah))) {
                strikeCount.value = Number(jumlah);
            }

            if (sesiAktif === false) {
                if (res.data?.dihentikan || res.data?.status_sesi === 'terminated') {
                    onSesiDihentikan?.(res.data);
                    return;
                }

                exitFullscreen();
                window.location.href = '/dasbor';
            }
        }).catch(tanganiSesiTidakAktif);
    }

    function handleVisibilityChange() {
        if (document.hidden) {
            violations.value.push({ type: 'tab_switch', time: Date.now() });
            logViolation('tab_switch');
        }
    }

    function handleFullscreenChange() {
        isFullscreen.value = Boolean(document.fullscreenElement);

        if (document.fullscreenElement || abaikanPelanggaranFullscreen) {
            return;
        }

        violations.value.push({ type: 'fullscreen_exit', time: Date.now() });
        logViolation('fullscreen_exit');
        enterFullscreen();
    }

    function handleKeydown(e) {
        if (e.key === 'F12' ||
            (e.ctrlKey && e.shiftKey && ['I', 'C', 'J'].includes(e.key.toUpperCase())) ||
            (e.ctrlKey && e.key.toUpperCase() === 'U')) {
            e.preventDefault();
            violations.value.push({ type: 'devtools', time: Date.now() });
            logViolation('devtools');
        }
    }

    function preventContextMenu(e) {
        e.preventDefault();
    }

    function cegahClipboard(event) {
        event.preventDefault();
        violations.value.push({ type: 'copy_paste', time: Date.now() });
        logViolation('copy_paste', { aksi: event.type });
    }

    function startHeartbeat() {
        heartbeatTimer = setInterval(() => {
            axios.post(route('ujian.keaktifan', sesiUjianId))
                .then((res) => onHeartbeat?.(res.data))
                .catch(tanganiSesiTidakAktif);
        }, heartbeatInterval);
    }

    function stopHeartbeat() {
        if (heartbeatTimer) clearInterval(heartbeatTimer);
    }

    function addListeners() {
        document.addEventListener('visibilitychange', handleVisibilityChange);
        document.addEventListener('fullscreenchange', handleFullscreenChange);
        document.addEventListener('contextmenu', preventContextMenu);
        document.addEventListener('keydown', handleKeydown);
        document.addEventListener('copy', cegahClipboard);
        document.addEventListener('cut', cegahClipboard);
        document.addEventListener('paste', cegahClipboard);
    }

    function removeListeners() {
        document.removeEventListener('visibilitychange', handleVisibilityChange);
        document.removeEventListener('fullscreenchange', handleFullscreenChange);
        document.removeEventListener('contextmenu', preventContextMenu);
        document.removeEventListener('keydown', handleKeydown);
        document.removeEventListener('copy', cegahClipboard);
        document.removeEventListener('cut', cegahClipboard);
        document.removeEventListener('paste', cegahClipboard);
    }

    onUnmounted(() => deactivate());

    return {
        violations,
        isFullscreen,
        strikeCount,
        batasPelanggaran,
        activate,
        deactivate,
        enterFullscreen,
        exitFullscreen,
        setAbaikanPelanggaranFullscreen,
        logViolation,
    };
}
