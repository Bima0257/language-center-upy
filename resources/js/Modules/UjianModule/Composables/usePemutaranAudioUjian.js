import { computed, ref } from 'vue';

function normalisasiDaftar(daftar) {
    if (!Array.isArray(daftar)) return [];

    return Array.from(
        new Set(
            daftar.filter((id) => typeof id === 'string' && id.trim() !== ''),
        ),
    );
}

export function usePemutaranAudioUjian({ daftarAwal = [] } = {}) {
    const audioTerputar = ref(normalisasiDaftar(daftarAwal));
    const audioAktifId = ref(null);
    const adaAudioAktif = computed(() => audioAktifId.value !== null);

    function tandaiSudahDiputar(materiId) {
        if (!materiId || audioTerputar.value.includes(materiId)) return;

        audioTerputar.value = [...audioTerputar.value, materiId];
    }

    function mulaiPutarAudio(materiId) {
        if (!materiId) return;

        tandaiSudahDiputar(materiId);
        audioAktifId.value = materiId;
    }

    function selesaikanAudio(materiId) {
        if (!materiId || audioAktifId.value !== materiId) return;

        audioAktifId.value = null;
    }

    function lepasKunciAudio(materiId = null) {
        if (materiId === null || audioAktifId.value === materiId) {
            audioAktifId.value = null;
        }
    }

    function sinkronkanDaftarAudio(daftar) {
        const dariServer = normalisasiDaftar(daftar);

        audioTerputar.value = Array.from(
            new Set([...audioTerputar.value, ...dariServer]),
        );
    }

    return {
        audioTerputar,
        audioAktifId,
        adaAudioAktif,
        tandaiSudahDiputar,
        mulaiPutarAudio,
        selesaikanAudio,
        lepasKunciAudio,
        sinkronkanDaftarAudio,
    };
}
