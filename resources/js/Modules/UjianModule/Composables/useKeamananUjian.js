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
    const fullscreenExitAktif = ref(false);
    const batasAwal = Number(batasPelanggaranInput);
    const batasPelanggaran = batasPelanggaranInput !== null
        && batasPelanggaranInput !== undefined
        && Number.isFinite(batasAwal)
        ? Math.max(0, batasAwal)
        : 3;
    const strikeCount = ref(Math.max(0, Number(jumlahPelanggaranAwal) || 0));
    let heartbeatTimer = null;
    let blurTimer = null;
    let abaikanPelanggaranFullscreen = false;
    let permintaanFullscreen = null;
    const kunciPenandaSesi = `ujian:sesi:${sesiUjianId}:sudah-dimulai`;

    function bacaPenandaSesi() {
        if (typeof window === 'undefined') return null;

        try {
            return window.sessionStorage.getItem(kunciPenandaSesi);
        } catch {
            return null;
        }
    }

    function tulisPenandaSesi() {
        if (typeof window === 'undefined') return;

        try {
            window.sessionStorage.setItem(kunciPenandaSesi, '1');
        } catch {
            // sessionStorage tidak tersedia; lewati deteksi reload.
        }
    }

    function hapusPenandaSesi() {
        if (typeof window === 'undefined') return;

        try {
            window.sessionStorage.removeItem(kunciPenandaSesi);
        } catch {
            // Abaikan jika sessionStorage diblokir.
        }
    }

    function activate() {
        isFullscreen.value = Boolean(document.fullscreenElement);
        fullscreenExitAktif.value = false;
        enterFullscreen();
        addListeners();
        startHeartbeat();

        if (bacaPenandaSesi() === '1') {
            catatPelanggaran('refresh', 'Memuat ulang halaman saat ujian.');
        } else {
            tulisPenandaSesi();
        }
    }

    function deactivate() {
        removeListeners();
        stopHeartbeat();
        fullscreenExitAktif.value = false;

        if (blurTimer) {
            clearTimeout(blurTimer);
            blurTimer = null;
        }

        hapusPenandaSesi();
    }

    function enterFullscreen() {
        if (document.fullscreenElement) {
            isFullscreen.value = true;
            fullscreenExitAktif.value = false;

            return Promise.resolve(true);
        }

        if (typeof document.documentElement.requestFullscreen !== 'function') {
            return Promise.resolve(false);
        }

        if (permintaanFullscreen !== null) {
            return permintaanFullscreen;
        }

        permintaanFullscreen = document.documentElement.requestFullscreen()
            .then(() => {
                isFullscreen.value = true;
                fullscreenExitAktif.value = false;

                return true;
            })
            .catch(() => {
                isFullscreen.value = false;

                return false;
            })
            .finally(() => {
                permintaanFullscreen = null;
            });

        return permintaanFullscreen;
    }

    function exitFullscreen() {
        abaikanPelanggaranFullscreen = true;
        fullscreenExitAktif.value = false;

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
        window.location.href = data.status_sesi === 'submitted'
            ? route('ujian.hasil', sesiUjianId)
            : '/dasbor';
    }

    function catatPelanggaran(jenis, metadata = {}) {
        violations.value.push({ type: jenis, time: Date.now() });
        logViolation(jenis, typeof metadata === 'string' ? { keterangan: metadata } : metadata);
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
            catatPelanggaran('tab_switch');
        }
    }

    function handleFullscreenChange() {
        const masuk = Boolean(document.fullscreenElement);
        isFullscreen.value = masuk;

        if (masuk) {
            fullscreenExitAktif.value = false;
            return;
        }

        if (abaikanPelanggaranFullscreen) {
            return;
        }

        fullscreenExitAktif.value = true;
        catatPelanggaran('fullscreen_exit');
    }

    function targetInput(event) {
        const target = event?.target;

        return target instanceof HTMLElement
            && (
                target.isContentEditable
                || target.closest('input, textarea, select, [contenteditable="true"]')
            );
    }

    function klasifikasiShortcut(event) {
        const key = String(event.key || '').toLowerCase();
        const mod = event.ctrlKey || event.metaKey;
        const alt = event.altKey;
        const shift = event.shiftKey;
        const diInput = targetInput(event);

        if (key === 'f5' || (mod && key === 'r')) {
            return 'refresh';
        }

        if (key === 'f12') {
            return 'devtools';
        }

        if (mod && shift && ['i', 'j', 'c', 'k', 'm', 'p'].includes(key)) {
            return 'devtools';
        }

        if (mod && alt && ['i', 'j', 'c', 'u'].includes(key)) {
            return 'devtools';
        }

        if (mod && !shift && !alt && key === 'u') {
            return 'devtools';
        }

        if (mod && key === 'p') {
            return 'print_attempt';
        }

        if (['f1', 'f3', 'f6', 'f7', 'f11'].includes(key)) {
            return 'browser_shortcut';
        }

        if (mod && ['t', 'n', 'w', 'l', 'f', 'h', 'j', 'd', 'k', 'e', 's', 'o'].includes(key)) {
            return 'browser_shortcut';
        }

        if (mod && /^[1-9]$/.test(key)) {
            return 'browser_shortcut';
        }

        if (mod && key === 'tab') {
            return 'browser_shortcut';
        }

        if (mod && shift && ['delete', 'backspace'].includes(key)) {
            return 'browser_shortcut';
        }

        if (mod && (key === '[' || key === ']')) {
            return 'browser_shortcut';
        }

        if (mod && ['arrowleft', 'arrowright'].includes(key) && !diInput) {
            return 'browser_shortcut';
        }

        if (alt && !mod && ['arrowleft', 'arrowright', 'd'].includes(key)) {
            return 'browser_shortcut';
        }

        if (key === 'backspace' && !diInput) {
            return 'browser_shortcut';
        }

        if (mod && key === 'a') {
            return 'browser_shortcut';
        }

        return null;
    }

    function handleKeydown(e) {
        if (e.repeat) return;

        const jenis = klasifikasiShortcut(e);

        if (jenis) {
            e.preventDefault();
            e.stopPropagation();
            catatPelanggaran(jenis, {
                shortcut: [e.ctrlKey ? 'Ctrl' : null, e.metaKey ? 'Meta' : null, e.altKey ? 'Alt' : null, e.shiftKey ? 'Shift' : null, e.key]
                    .filter(Boolean)
                    .join('+'),
            });
            return;
        }
    }

    function preventContextMenu(e) {
        e.preventDefault();
        catatPelanggaran('right_click');
    }

    function cegahClipboard(event) {
        event.preventDefault();
        catatPelanggaran('copy_paste', { aksi: event.type });
    }

    function handleBeforePrint() {
        catatPelanggaran('print_attempt');
    }

    function handleWindowBlur() {
        if (blurTimer) clearTimeout(blurTimer);

        blurTimer = window.setTimeout(() => {
            blurTimer = null;

            if (document.hidden || document.visibilityState !== 'visible') {
                return;
            }

            catatPelanggaran('window_blur');
        }, 200);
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
        document.addEventListener('keydown', handleKeydown, true);
        document.addEventListener('copy', cegahClipboard);
        document.addEventListener('cut', cegahClipboard);
        document.addEventListener('paste', cegahClipboard);
        window.addEventListener('blur', handleWindowBlur);
        window.addEventListener('beforeprint', handleBeforePrint);
    }

    function removeListeners() {
        document.removeEventListener('visibilitychange', handleVisibilityChange);
        document.removeEventListener('fullscreenchange', handleFullscreenChange);
        document.removeEventListener('contextmenu', preventContextMenu);
        document.removeEventListener('keydown', handleKeydown, true);
        document.removeEventListener('copy', cegahClipboard);
        document.removeEventListener('cut', cegahClipboard);
        document.removeEventListener('paste', cegahClipboard);
        window.removeEventListener('blur', handleWindowBlur);
        window.removeEventListener('beforeprint', handleBeforePrint);
    }

    onUnmounted(() => deactivate());

    return {
        violations,
        isFullscreen,
        fullscreenExitAktif,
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
