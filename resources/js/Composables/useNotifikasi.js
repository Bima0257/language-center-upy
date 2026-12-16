import { onMounted, onUnmounted, ref } from 'vue';
import axios from 'axios';

export function useNotifikasi({ pollInterval = 30000 } = {}) {
    const jumlahBelumDibaca = ref(0);
    const terbaru = ref([]);
    const loading = ref(false);

    let timer = null;
    let sedangMemuat = false;
    let gagalBerturutTurut = 0;
    let jedaSampai = 0;

    async function muat() {
        if (sedangMemuat) return;

        sedangMemuat = true;
        loading.value = true;

        try {
            const { data } = await axios.get(route('notifikasi.ringkasan'));

            jumlahBelumDibaca.value = Number(data?.jumlah_belum_dibaca || 0);
            terbaru.value = Array.isArray(data?.terbaru) ? data.terbaru : [];
            gagalBerturutTurut = 0;
            jedaSampai = 0;
        } catch {
            // Polling bersifat best-effort; beri jeda agar tidak membanjiri server.
            gagalBerturutTurut += 1;
            const jeda = Math.min(
                pollInterval * 2 ** gagalBerturutTurut,
                5 * 60 * 1000,
            );
            jedaSampai = Date.now() + jeda;
        } finally {
            sedangMemuat = false;
            loading.value = false;
        }
    }

    function poll() {
        if (document.hidden) return;
        if (Date.now() < jedaSampai) return;

        muat();
    }

    async function tandaiDibaca(notifikasi) {
        if (!notifikasi || notifikasi.dibaca) return;

        await axios.patch(
            route('notifikasi.baca', notifikasi.id),
            {},
            { headers: { Accept: 'application/json' } },
        );

        notifikasi.dibaca = true;
        jumlahBelumDibaca.value = Math.max(0, jumlahBelumDibaca.value - 1);
    }

    async function tandaiSemuaDibaca() {
        await axios.patch(
            route('notifikasi.semua.baca'),
            {},
            { headers: { Accept: 'application/json' } },
        );

        terbaru.value = terbaru.value.map((notifikasi) => ({
            ...notifikasi,
            dibaca: true,
        }));
        jumlahBelumDibaca.value = 0;
    }

    onMounted(() => {
        poll();
        timer = window.setInterval(poll, pollInterval);
        document.addEventListener('visibilitychange', poll);
    });

    onUnmounted(() => {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }

        document.removeEventListener('visibilitychange', poll);
    });

    return {
        jumlahBelumDibaca,
        terbaru,
        loading,
        muat,
        tandaiDibaca,
        tandaiSemuaDibaca,
    };
}
