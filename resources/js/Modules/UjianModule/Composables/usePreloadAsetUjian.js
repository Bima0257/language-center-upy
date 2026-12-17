import { onBeforeUnmount } from 'vue';

export const PREPARING_EXAM_MESSAGE = 'Preparing your examination...';
export const PREPARING_EXAM_ERROR = 'Failed to load the examination materials. Please try again.';

const CONCURRENCY = 2;

export function usePreloadAsetUjian() {
    let activeController = null;

    async function unduhAset(url, signal) {
        const response = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'default',
            signal,
        });

        if (! response.ok) {
            throw new Error(PREPARING_EXAM_ERROR);
        }

        if (! response.body) {
            return;
        }

        const reader = response.body.getReader();

        try {
            while (true) {
                const { done } = await reader.read();

                if (done) break;
            }
        } finally {
            reader.releaseLock();
        }
    }

    async function preload(urls) {
        abort();

        const daftarUrl = [
            ...new Set(
                (Array.isArray(urls) ? urls : [])
                    .filter((url) => typeof url === 'string' && url.trim() !== '')
                    .map((url) => url.trim()),
            ),
        ];

        if (daftarUrl.length === 0) {
            return;
        }

        const controller = new AbortController();
        activeController = controller;
        const { signal } = controller;
        let nextIndex = 0;

        async function worker() {
            while (nextIndex < daftarUrl.length) {
                if (signal.aborted) {
                    throw new DOMException('Aborted', 'AbortError');
                }

                const url = daftarUrl[nextIndex];
                nextIndex += 1;
                await unduhAset(url, signal);
            }
        }

        try {
            const jumlahWorker = Math.min(CONCURRENCY, daftarUrl.length);
            await Promise.all(
                Array.from({ length: jumlahWorker }, () => worker()),
            );
        } catch (error) {
            controller.abort();
            throw error;
        } finally {
            if (activeController === controller) {
                activeController = null;
            }
        }
    }

    function abort() {
        activeController?.abort();
        activeController = null;
    }

    onBeforeUnmount(abort);

    return { preload, abort };
}
