import { nextTick, watch } from 'vue';
import { toast } from 'vue-sonner';
import { useGlobalLoading } from './useGlobalLoading';

const { isLoading, isVisible } = useGlobalLoading();
const antrean = [];
let sedangMenampilkan = false;

export function queueNotification(type, message) {
    if (!message) return;

    antrean.push({ type, message });
    tampilkanJikaSiap();
}

function tampilkanJikaSiap() {
    if (isLoading.value || isVisible.value || sedangMenampilkan) return;

    sedangMenampilkan = true;

    nextTick(() => {
        if (isLoading.value || isVisible.value) {
            sedangMenampilkan = false;
            return;
        }

        while (antrean.length > 0) {
            const { type, message } = antrean.shift();

            if (type === 'success') {
                toast.success(message);
            } else if (type === 'error') {
                toast.error(message);
            } else {
                toast(message);
            }
        }

        sedangMenampilkan = false;
    });
}

watch([isLoading, isVisible], ([loading, visible]) => {
    if (!loading && !visible) {
        tampilkanJikaSiap();
    }
});
