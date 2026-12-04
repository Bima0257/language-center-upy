import { ref, onUnmounted } from 'vue';
import axios from 'axios';

export function useKeamananUjian({ sesiUjianId, heartbeatInterval = 30000, onHeartbeat = null }) {
    const violations = ref([]);
    const isFullscreen = ref(false);
    const strikeCount = ref(0);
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

    function setAbaikanPelanggaranFullscreen(nilai) {
        abaikanPelanggaranFullscreen = Boolean(nilai);
    }

    function logViolation(type, metadata = {}) {
        axios.post(`/ujian/sesi/${sesiUjianId}/catat-pelanggaran`, {
            jenis: type,
            metadata,
        }).then(res => {
            strikeCount.value = res.data.jumlahPelanggaran;
            if (!res.data.sesiAktif) {
                window.location.href = '/dasbor';
            }
        }).catch(() => {});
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
            logViolation('devtools');
        }
    }

    function preventContextMenu(e) {
        e.preventDefault();
    }

    function startHeartbeat() {
        heartbeatTimer = setInterval(() => {
            axios.post(`/ujian/sesi/${sesiUjianId}/keaktifan`)
                .then((res) => onHeartbeat?.(res.data))
                .catch(() => {});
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
    }

    function removeListeners() {
        document.removeEventListener('visibilitychange', handleVisibilityChange);
        document.removeEventListener('fullscreenchange', handleFullscreenChange);
        document.removeEventListener('contextmenu', preventContextMenu);
        document.removeEventListener('keydown', handleKeydown);
    }

    onUnmounted(() => deactivate());

    return {
        violations,
        isFullscreen,
        strikeCount,
        activate,
        deactivate,
        enterFullscreen,
        setAbaikanPelanggaranFullscreen,
        logViolation,
    };
}
