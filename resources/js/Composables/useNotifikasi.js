import { onMounted, onUnmounted, ref } from 'vue';
import axios from 'axios';

export function useNotifikasi({ pollInterval = 30000 } = {}) {
    const jumlahBelumDibaca = ref(0);
    const terbaru = ref([]);
    const loading = ref(false);

    let timer = null;
    let sedangMemuat = false;

    async function muat() {
        if (sedangMemuat) return;

        sedangMemuat = true;
        loading.value = true;

        try {
            const { data } = await axios.get(route('notifikasi.ringkasan'));

            jumlahBelumDibaca.value = Number(data?.jumlah_belum_dibaca || 0);
            terbaru.value = Array.isArray(data?.terbaru) ? data.terbaru : [];
        } catch {
            // Polling bersifat best-effort; biarkan data terakhir tetap tampil.
        } finally {
            sedangMemuat = false;
            loading.value = false;
        }
    }

    async function tandaiDibaca(notifikasi) {
        if (!notifikasi || notifikasi.dibaca) return;

        await axios.patch(route('notifikasi.baca', notifikasi.id));

        notifikasi.dibaca = true;
        jumlahBelumDibaca.value = Math.max(0, jumlahBelumDibaca.value - 1);
    }

    async function tandaiSemuaDibaca() {
        await axios.patch(route('notifikasi.semua.baca'));

        terbaru.value = terbaru.value.map((notifikasi) => ({
            ...notifikasi,
            dibaca: true,
        }));
        jumlahBelumDibaca.value = 0;
    }

    onMounted(() => {
        muat();
        timer = window.setInterval(muat, pollInterval);
    });

    onUnmounted(() => {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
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
