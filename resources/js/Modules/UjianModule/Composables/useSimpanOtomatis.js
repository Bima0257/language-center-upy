import { computed, onUnmounted, ref } from 'vue';
import axios from 'axios';

const RETRY_BASE_MS = 4000;
const RETRY_MAX_MS = 20000;

export function useSimpanOtomatis({ sesiUjianId, debounceMs = 500 } = {}) {
    const storageKey = `ujian:pending-jawaban:${sesiUjianId}`;
    const pending = ref(bacaPending());
    const lastSaved = ref(null);
    const isSaving = ref(false);
    const saveError = ref(null);
    const isOffline = ref(
        typeof navigator === 'undefined' ? false : !navigator.onLine,
    );

    const pendingAnswers = computed(() => ({ ...pending.value }));
    const hasPending = computed(() => Object.keys(pending.value).length > 0);

    let debounceTimer = null;
    let retryTimer = null;
    let retryDelay = RETRY_BASE_MS;
    let activeFlush = null;

    function bacaPending() {
        if (typeof window === 'undefined') return {};

        try {
            const raw = window.localStorage.getItem(storageKey);

            if (!raw) return {};

            const parsed = JSON.parse(raw);

            if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                return {};
            }

            const hasil = {};

            for (const [soalId, nilai] of Object.entries(parsed)) {
                if (nilai === null || typeof nilai === 'string') {
                    hasil[soalId] = nilai;
                }
            }

            return hasil;
        } catch {
            return {};
        }
    }

    function simpanPending() {
        if (typeof window === 'undefined') return;

        try {
            window.localStorage.setItem(storageKey, JSON.stringify(pending.value));
        } catch {
            // localStorage bisa penuh/diblokir; queue tetap hidup di memori.
        }
    }

    async function kirim(soalId, answerText) {
        const response = await axios.post(route('ujian.simpan-jawaban', sesiUjianId), {
            soal_id: soalId,
            teks_jawaban: answerText,
        });

        if (response?.data?.status !== 'saved') {
            const error = new Error('Answer has not been saved.');
            error.response = response;

            throw error;
        }

        if (pending.value[soalId] === answerText) {
            delete pending.value[soalId];
            simpanPending();
        }

        lastSaved.value = new Date().toLocaleTimeString('id-ID');
    }

    function jadwalkanRetry() {
        if (isOffline.value || retryTimer) return;

        retryTimer = window.setTimeout(() => {
            retryTimer = null;
            flush().catch(() => {});
            retryDelay = Math.min(RETRY_MAX_MS, Math.round(retryDelay * 1.5));
        }, retryDelay);
    }

    async function jalankanFlush() {
        if (debounceTimer) {
            window.clearTimeout(debounceTimer);
            debounceTimer = null;
        }

        if (Object.keys(pending.value).length === 0) {
            saveError.value = null;

            return;
        }

        isSaving.value = true;
        let errorPermanen = null;

        try {
            while (Object.keys(pending.value).length > 0) {
                const entries = Object.entries(pending.value);
                const results = await Promise.allSettled(
                    entries.map(([soalId, nilai]) => kirim(soalId, nilai)),
                );

                let gagalSementara = false;

                results.forEach((hasil, index) => {
                    if (hasil.status === 'fulfilled') return;

                    const [soalId, nilai] = entries[index];
                    const status = hasil.reason?.response?.status;

                    if (status === 401 || status === 419) {
                        errorPermanen = 'Your login session has expired. Reload the page and sign in again.';
                        gagalSementara = true;

                        return;
                    }

                    if (status >= 400 && status < 500 && status !== 408 && status !== 429) {
                        if (pending.value[soalId] === nilai) {
                            delete pending.value[soalId];
                            simpanPending();
                        }

                        errorPermanen = status === 409
                            ? 'The examination session is no longer active.'
                            : 'Some answers could not be saved because the time limit for the section has expired.';

                        return;
                    }

                    gagalSementara = true;
                });

                if (gagalSementara) {
                    throw new Error('Answers have not been saved. Please check your connection.');
                }
            }

            saveError.value = errorPermanen;
            retryDelay = RETRY_BASE_MS;
            lastSaved.value = new Date().toLocaleTimeString('en-GB');
        } catch (error) {
            saveError.value = errorPermanen
                || error?.message
                || 'Answers have not been saved.';
            jadwalkanRetry();

            throw error;
        } finally {
            isSaving.value = false;
        }
    }

    function flush() {
        if (debounceTimer) {
            window.clearTimeout(debounceTimer);
            debounceTimer = null;
        }

        if (activeFlush) return activeFlush;

        activeFlush = jalankanFlush().finally(() => {
            activeFlush = null;
        });

        return activeFlush;
    }

    function save(soalId, answerText = null) {
        pending.value[soalId] = answerText;
        simpanPending();
        saveError.value = null;

        if (debounceTimer) window.clearTimeout(debounceTimer);

        if (isOffline.value) return;

        debounceTimer = window.setTimeout(() => {
            debounceTimer = null;
            flush().catch(() => {});
        }, debounceMs);
    }

    function retry() {
        if (retryTimer) {
            window.clearTimeout(retryTimer);
            retryTimer = null;
        }

        return flush().catch(() => {});
    }

    function ambilCsrfToken() {
        if (typeof document === 'undefined') return '';

        const meta = document.querySelector('meta[name="csrf-token"]');

        if (meta?.content) return meta.content;

        const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

        return match ? decodeURIComponent(match[1]) : '';
    }

    function kirimSaatHalamanDitutup() {
        if (typeof window === 'undefined') return;
        if (Object.keys(pending.value).length === 0) return;

        const token = ambilCsrfToken();

        for (const [soalId, nilai] of Object.entries(pending.value)) {
            fetch(`/ujian/sesi/${sesiUjianId}/jawaban`, {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                },
                body: JSON.stringify({
                    soal_id: soalId,
                    teks_jawaban: nilai,
                }),
            }).catch(() => {});
        }
    }

    function tanganiOnline() {
        isOffline.value = false;
        retry();
    }

    function tanganiOffline() {
        isOffline.value = true;
    }

    function tanganiVisibilitas() {
        if (document.visibilityState === 'hidden') {
            kirimSaatHalamanDitutup();
        }
    }

    if (typeof window !== 'undefined') {
        window.addEventListener('online', tanganiOnline);
        window.addEventListener('offline', tanganiOffline);
        window.addEventListener('pagehide', kirimSaatHalamanDitutup);
        document.addEventListener('visibilitychange', tanganiVisibilitas);

        if (hasPending.value && !isOffline.value) {
            window.setTimeout(() => retry(), 0);
        }
    }

    onUnmounted(() => {
        if (debounceTimer) window.clearTimeout(debounceTimer);
        if (retryTimer) window.clearTimeout(retryTimer);

        if (typeof window !== 'undefined') {
            window.removeEventListener('online', tanganiOnline);
            window.removeEventListener('offline', tanganiOffline);
            window.removeEventListener('pagehide', kirimSaatHalamanDitutup);
            document.removeEventListener('visibilitychange', tanganiVisibilitas);
        }
    });

    return {
        lastSaved,
        isSaving,
        isOffline,
        saveError,
        hasPending,
        pendingAnswers,
        save,
        flush,
        retry,
    };
}
