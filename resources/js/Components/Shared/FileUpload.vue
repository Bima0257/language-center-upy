<script setup>
import { computed, ref } from "vue";
import { IconUpload, IconX } from "@tabler/icons-vue";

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
    required: { type: Boolean, default: false },
    error: { type: String, default: null },
    maxSizeMb: { type: Number, default: null },
    previewHeightClass: { type: String, default: "max-h-40" },
});

const emit = defineEmits(["update:modelValue"]);

const inputRef = ref(null);
const sizeError = ref(null);

const errorMessage = computed(() => props.error || sizeError.value);

function validateSize(file) {
    if (!file || !props.maxSizeMb) return true;

    if (file.size > props.maxSizeMb * 1024 * 1024) {
        sizeError.value = `Ukuran file maksimal ${props.maxSizeMb}MB.`;

        return false;
    }

    sizeError.value = null;

    return true;
}

const displayName = computed(
    () =>
        props.modelValue?.name ||
        props.placeholder ||
        (props.previewUrl ? "Ganti file" : "Klik untuk upload"),
);

const displayPreview = computed(
    () => props.previewUrl || (props.modelValue ? URL.createObjectURL(props.modelValue) : null),
);

const showInlineImagePreview = computed(
    () => props.previewInDropzone && props.mediaType === "image" && displayPreview.value,
);

const hideAudioDropzone = computed(
    () => props.mediaType === "audio" && props.modelValue !== null,
);

function onSelect(e) {
    const file = e.target.files[0] || null;
    e.target.value = "";

    if (!validateSize(file)) {
        emit("update:modelValue", null);

        return;
    }

    emit("update:modelValue", file);
}

function remove() {
    sizeError.value = null;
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
                class="flex items-center gap-3 border-2 border-dashed border-outline-variant rounded-xl px-4 py-3 cursor-pointer hover:border-secondary transition-colors"
            >
                <IconUpload :size="18" class="text-text-muted" />
                <span class="text-label-md text-text-body">{{ displayName }}</span>
                <input
                    ref="inputRef"
                    type="file"
                    :accept="accept"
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
                    { 'border-error-red': errorMessage },
                    showInlineImagePreview ? 'p-3' : 'p-6',
                ]"
                @click="inputRef?.click()"
            >
                <template v-if="showInlineImagePreview">
                    <img
                        :src="displayPreview"
                        class="mx-auto h-auto w-auto max-w-full rounded-xl object-contain"
                        :class="previewHeightClass"
                        alt="Pratinjau gambar pendukung"
                    />
                    <button
                        type="button"
                        @click.stop="remove"
                        class="absolute -top-2 -right-2 w-6 h-6 bg-error-red text-on-error rounded-full flex items-center justify-center hover:bg-error-container hover:text-on-error-container transition-colors shadow-xs font-semibold"
                        title="Hapus gambar"
                    >
                        <IconX :size="14" />
                    </button>
                </template>
                <template v-else>
                    <IconUpload class="mx-auto text-text-muted mb-2" :size="24" stroke="1.5" />
                    <p class="text-label-md text-text-body font-medium">{{ displayName }}</p>
                </template>
                <p v-if="hint" class="text-xs text-text-muted mt-1">{{ hint }}</p>
            </div>
            <input
                ref="inputRef"
                type="file"
                :accept="accept"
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
                    type="button"
                    @click="remove"
                     class="absolute -top-2 -right-2 w-6 h-6 bg-error-red text-on-error rounded-full flex items-center justify-center hover:bg-error-container hover:text-on-error-container transition-colors shadow-xs font-semibold"
                    :title="mediaType === 'audio' ? 'Hapus audio' : 'Hapus gambar'"
                >
                    <IconX :size="14" />
                </button>
            </div>
        </template>

        <p v-if="errorMessage" class="text-error-red text-xs mt-1">
            {{ errorMessage }}
        </p>
    </div>
</template>
