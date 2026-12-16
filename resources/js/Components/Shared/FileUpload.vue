<script setup>
import { computed, onUnmounted, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import { IconPencil, IconUpload, IconX } from "@tabler/icons-vue";

const props = defineProps({
    modelValue: { type: Object, default: null },
    label: { type: String, default: "" },
    accept: { type: String, default: "" },
    hint: { type: String, default: "" },
    placeholder: { type: String, default: "" },
    variant: { type: String, default: "inline" },
    mediaType: { type: String, default: "image" },
    previewUrl: { type: String, default: null },
    previewInDropzone: { type: Boolean, default: false },
    previewAction: {
        type: String,
        default: "remove",
        validator: (value) => ["remove", "edit"].includes(value),
    },
    required: { type: Boolean, default: false },
    error: { type: String, default: null },
    maxSizeMb: { type: Number, default: null },
    previewHeightClass: { type: String, default: "max-h-40" },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(["update:modelValue"]);

const page = usePage();

const inputRef = ref(null);
const fileError = ref(null);

const errorMessage = computed(() => props.error || fileError.value);
const modeGantiPratinjau = computed(() => props.previewAction === "edit");
const labelAksiPratinjau = computed(() => {
    const aksi = modeGantiPratinjau.value ? "Ganti" : "Hapus";
    const media = props.mediaType === "audio" ? "audio" : "gambar";

    return `${aksi} ${media}`;
});

function jalankanAksiPratinjau() {
    if (modeGantiPratinjau.value) {
        inputRef.value?.click();

        return;
    }

    remove();
}

const TIPE_GAMBAR_DIIZINKAN = ["image/jpeg", "image/jpg", "image/png", "image/webp"];
const EKSTENSI_AUDIO_DIIZINKAN = ["mp3"];

const batasUkuranMb = computed(() => {
    if (props.maxSizeMb) return props.maxSizeMb;
    if (props.mediaType !== "image") return null;

    const batasGlobal = Number(page.props.image?.uploadMaxMb);

    return Number.isFinite(batasGlobal) && batasGlobal > 0 ? batasGlobal : null;
});

function validateFile(file) {
    fileError.value = null;

    if (!file) return true;

    if (props.mediaType === "image" && !TIPE_GAMBAR_DIIZINKAN.includes(file.type)) {
        fileError.value = "Hanya file JPG, PNG, atau WebP yang diizinkan.";

        return false;
    }

    if (props.mediaType === "audio") {
        const ekstensi = (file.name.split(".").pop() || "").toLowerCase();

        if (!EKSTENSI_AUDIO_DIIZINKAN.includes(ekstensi)) {
            fileError.value = "Hanya file MP3 yang diizinkan.";

            return false;
        }
    }

    if (batasUkuranMb.value && file.size > batasUkuranMb.value * 1024 * 1024) {
        fileError.value = `Ukuran file maksimal ${batasUkuranMb.value}MB.`;

        return false;
    }

    return true;
}

const displayName = computed(
    () =>
        props.modelValue?.name ||
        props.placeholder ||
        (props.previewUrl ? "Ganti file" : "Klik untuk upload"),
);

const objectUrl = ref(null);

const displayPreview = computed(() => objectUrl.value || props.previewUrl);

watch(
    () => props.modelValue,
    (file) => {
        if (objectUrl.value) {
            URL.revokeObjectURL(objectUrl.value);
            objectUrl.value = null;
        }

        if (
            file
            && typeof URL !== "undefined"
            && typeof URL.createObjectURL === "function"
            && typeof Blob !== "undefined"
            && file instanceof Blob
        ) {
            objectUrl.value = URL.createObjectURL(file);
        }
    },
    { immediate: true },
);

onUnmounted(() => {
    if (objectUrl.value) {
        URL.revokeObjectURL(objectUrl.value);
        objectUrl.value = null;
    }
});

const showInlineImagePreview = computed(
    () => props.previewInDropzone && props.mediaType === "image" && displayPreview.value,
);

const hideAudioDropzone = computed(
    () => props.mediaType === "audio" && props.modelValue !== null,
);

function onSelect(e) {
    if (props.disabled) {
        e.target.value = "";

        return;
    }

    const file = e.target.files[0] || null;
    e.target.value = "";

    if (!validateFile(file)) {
        emit("update:modelValue", null);

        return;
    }

    emit("update:modelValue", file);
}

function remove() {
    if (props.disabled) return;

    fileError.value = null;
    emit("update:modelValue", null);
    if (inputRef.value) inputRef.value.value = "";
}
</script>

<template>
    <div>
        <label
            v-if="label"
            class="text-label-md font-medium text-text-heading block mb-1.5"
        >
            {{ label }}
            <span v-if="required" class="text-error-red">*</span>
        </label>

        <!-- INLINE: baris upload kompak -->
        <template v-if="variant === 'inline'">
            <audio
                v-if="mediaType === 'audio' && displayPreview"
                :src="displayPreview"
                controls
                class="w-full max-w-md h-9 mb-2"
            ></audio>
            <img
                v-else-if="mediaType === 'image' && displayPreview"
                :src="displayPreview"
                class="max-h-32 rounded-lg border border-outline-variant/30 object-contain mb-2"
                alt=""
            />
            <label
                class="flex items-center gap-3 border-2 border-dashed border-outline-variant rounded-xl px-4 py-3 cursor-pointer transition-colors"
                :class="props.disabled ? 'pointer-events-none opacity-60' : 'hover:border-secondary'"
                :aria-disabled="props.disabled"
            >
                <IconUpload :size="18" class="text-text-muted" />
                <span class="break-words text-label-md text-text-body">{{ displayName }}</span>
                <input
                    ref="inputRef"
                    type="file"
                    :accept="accept"
                    :disabled="props.disabled"
                    class="hidden"
                    @change="onSelect"
                />
            </label>
        </template>

        <!-- DROPZONE: kotak upload besar -->
        <template v-else>
            <div
                v-if="!hideAudioDropzone"
                class="relative border-2 border-dashed border-outline-variant rounded-2xl text-center hover:border-secondary transition-colors cursor-pointer"
                :class="[
                    {
                        'border-error-red': errorMessage,
                        'pointer-events-none opacity-60': props.disabled,
                    },
                    showInlineImagePreview ? 'p-3' : 'p-4 sm:p-6',
                ]"
                :aria-disabled="props.disabled"
                @click="!props.disabled && inputRef?.click()"
            >
                <template v-if="showInlineImagePreview">
                    <img
                        :src="displayPreview"
                        class="mx-auto h-auto w-auto max-w-full rounded-xl object-contain"
                        :class="previewHeightClass"
                        alt="Pratinjau gambar pendukung"
                    />
                    <button
                        v-if="!props.disabled"
                        type="button"
                        @click.stop="jalankanAksiPratinjau"
                        class="absolute -top-2 -right-2 w-6 h-6 rounded-full flex items-center justify-center transition-colors shadow-xs font-semibold"
                        :class="modeGantiPratinjau
                            ? 'bg-secondary text-on-secondary hover:bg-secondary/90'
                            : 'bg-error-red text-on-error hover:bg-error-container hover:text-on-error-container'"
                        :title="labelAksiPratinjau"
                        :aria-label="labelAksiPratinjau"
                    >
                        <IconPencil v-if="modeGantiPratinjau" :size="14" />
                        <IconX v-else :size="14" />
                    </button>
                </template>
                <template v-else>
                    <IconUpload class="mx-auto text-text-muted mb-2" :size="24" stroke="1.5" />
                    <p class="break-words text-label-md text-text-body font-medium">{{ displayName }}</p>
                </template>
                <p v-if="hint" class="mt-1 break-words text-xs text-text-muted">{{ hint }}</p>
            </div>
            <input
                ref="inputRef"
                type="file"
                :accept="accept"
                :disabled="props.disabled"
                class="hidden"
                @change="onSelect"
            />

            <div v-if="displayPreview && !showInlineImagePreview" class="relative bg-surface-container-low rounded-xl p-3" :class="hideAudioDropzone ? '' : 'mt-3'">
                <p v-if="mediaType === 'audio' && modelValue" class="mb-1 truncate text-xs text-text-muted">
                    {{ modelValue.name }}
                </p>
                <audio
                    v-if="mediaType === 'audio'"
                    :src="displayPreview"
                    controls
                    class="w-full h-10"
                    preload="metadata"
                ></audio>
                <img
                    v-else
                    :src="displayPreview"
                    class="max-h-40 rounded-lg object-contain mx-auto"
                    alt=""
                />
                <button
                    v-if="!props.disabled"
                    type="button"
                    @click="jalankanAksiPratinjau"
                    class="absolute -top-2 -right-2 w-6 h-6 rounded-full flex items-center justify-center transition-colors shadow-xs font-semibold"
                    :class="modeGantiPratinjau
                        ? 'bg-secondary text-on-secondary hover:bg-secondary/90'
                        : 'bg-error-red text-on-error hover:bg-error-container hover:text-on-error-container'"
                    :title="labelAksiPratinjau"
                    :aria-label="labelAksiPratinjau"
                >
                    <IconPencil v-if="modeGantiPratinjau" :size="14" />
                    <IconX v-else :size="14" />
                </button>
            </div>
        </template>

        <p v-if="errorMessage" class="text-error-red text-xs mt-1">
            {{ errorMessage }}
        </p>
    </div>
</template>
