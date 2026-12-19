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
    const audioMemulaiId = ref(null);
    const adaAudioAktif = computed(() => audioAktifId.value !== null);
    const adaAudioTerkunci = computed(
        () => audioMemulaiId.value !== null || audioAktifId.value !== null,
    );
    const idAudioTerkunci = computed(
        () => audioMemulaiId.value ?? audioAktifId.value,
    );
    const sedangMemulaiAudio = computed(() => audioMemulaiId.value !== null);

    function tandaiSudahDiputar(materiId) {
        if (!materiId || audioTerputar.value.includes(materiId)) return;

        audioTerputar.value = [...audioTerputar.value, materiId];
    }

    function mulaiMemintaAudio(materiId) {
        if (!materiId) return;
        if (audioAktifId.value !== null && audioAktifId.value !== materiId) return;

        audioMemulaiId.value = materiId;
    }

    function batalkanMulaiAudio(materiId) {
        if (!materiId || audioMemulaiId.value !== materiId) return;

        audioMemulaiId.value = null;
    }

    function mulaiPutarAudio(materiId) {
        if (!materiId) return;

        tandaiSudahDiputar(materiId);

        if (audioMemulaiId.value === materiId) {
            audioMemulaiId.value = null;
        }

        audioAktifId.value = materiId;
    }

    function selesaikanAudio(materiId) {
        if (!materiId) return;

        if (audioAktifId.value === materiId) {
            audioAktifId.value = null;
        }

        if (audioMemulaiId.value === materiId) {
            audioMemulaiId.value = null;
        }
    }

    function lepasKunciAudio(materiId = null) {
        if (materiId === null || audioAktifId.value === materiId) {
            audioAktifId.value = null;
        }

        if (materiId === null || audioMemulaiId.value === materiId) {
            audioMemulaiId.value = null;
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
        audioMemulaiId,
        adaAudioAktif,
        adaAudioTerkunci,
        idAudioTerkunci,
        sedangMemulaiAudio,
        tandaiSudahDiputar,
        mulaiMemintaAudio,
        batalkanMulaiAudio,
        mulaiPutarAudio,
        selesaikanAudio,
        lepasKunciAudio,
        sinkronkanDaftarAudio,
    };
}
