<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { useEditor, EditorContent } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import Underline from '@tiptap/extension-underline';
import TextAlign from '@tiptap/extension-text-align';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import {
    IconBold,
    IconItalic,
    IconUnderline,
    IconStrikethrough,
    IconHeading,
    IconList,
    IconListNumbers,
    IconQuote,
    IconAlignLeft,
    IconAlignCenter,
    IconAlignRight,
    IconAlignJustified,
    IconLink,
    IconArrowBackUp,
    IconArrowForwardUp,
} from '@tabler/icons-vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Tulis konten di sini...' },
    minHeight: { type: String, default: '160px' },
});

const emit = defineEmits(['update:modelValue']);
const linkDialogOpen = ref(false);
const linkUrl = ref('');
const linkSelection = ref(null);

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit.configure({
            heading: { levels: [1, 2, 3] },
        }),
        Underline,
        TextAlign.configure({ types: ['heading', 'paragraph'] }),
        Link.configure({ openOnClick: false, autolink: true }),
        Placeholder.configure({ placeholder: props.placeholder }),
    ],
    onUpdate: ({ editor }) => {
        emit('update:modelValue', editor.getHTML());
    },
});

watch(() => props.modelValue, (value) => {
    if (editor.value && value !== editor.value.getHTML()) {
        editor.value.commands.setContent(value || '', { emitUpdate: false });
    }
});

function isActive(name, attrs) {
    return editor.value?.isActive(name, attrs) ?? false;
}

function setLink() {
    if (!editor.value) return;

    const { from, to } = editor.value.state.selection;
    linkSelection.value = { from, to };
    linkUrl.value = editor.value.getAttributes('link').href || '';
    linkDialogOpen.value = true;
}

function closeLinkDialog() {
    linkDialogOpen.value = false;
    linkUrl.value = '';
    linkSelection.value = null;
}

function applyLink() {
    if (!editor.value || !linkSelection.value) {
        closeLinkDialog();
        return;
    }

    const { from, to } = linkSelection.value;
    const chain = editor.value
        .chain()
        .focus()
        .setTextSelection({ from, to })
        .extendMarkRange('link');

    if (linkUrl.value.trim() === '') {
        chain.unsetLink().run();
    } else {
        chain.setLink({ href: linkUrl.value.trim() }).run();
    }

    closeLinkDialog();
}

onBeforeUnmount(() => {
    editor.value?.destroy();
});
</script>

<template>
    <div class="border border-outline-variant rounded-2xl overflow-hidden bg-surface-container-lowest">
        <div v-if="editor" class="flex flex-wrap items-center gap-1 px-2 py-1.5 border-b border-outline-variant/50 bg-surface-container-low">
            <BaseIconButton :size="28" variant="toolbar" :active="isActive('bold')" title="Bold" @click="editor.chain().focus().toggleBold().run()">
                <IconBold :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive('italic')" title="Italic" @click="editor.chain().focus().toggleItalic().run()">
                <IconItalic :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive('underline')" title="Underline" @click="editor.chain().focus().toggleUnderline().run()">
                <IconUnderline :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive('strike')" title="Strikethrough" @click="editor.chain().focus().toggleStrike().run()">
                <IconStrikethrough :size="16" />
            </BaseIconButton>

            <span class="w-px h-5 bg-outline-variant mx-1"></span>

            <BaseIconButton :size="28" variant="toolbar" :active="isActive('heading', { level: 1 })" title="Heading 1" @click="editor.chain().focus().toggleHeading({ level: 1 }).run()">
                <IconHeading :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive('heading', { level: 2 })" title="Heading 2" @click="editor.chain().focus().toggleHeading({ level: 2 }).run()">
                <span class="text-xs font-bold">H2</span>
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive('heading', { level: 3 })" title="Heading 3" @click="editor.chain().focus().toggleHeading({ level: 3 }).run()">
                <span class="text-xs font-bold">H3</span>
            </BaseIconButton>

            <span class="w-px h-5 bg-outline-variant mx-1"></span>

            <BaseIconButton :size="28" variant="toolbar" :active="isActive('bulletList')" title="Bullet List" @click="editor.chain().focus().toggleBulletList().run()">
                <IconList :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive('orderedList')" title="Numbered List" @click="editor.chain().focus().toggleOrderedList().run()">
                <IconListNumbers :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive('blockquote')" title="Quote" @click="editor.chain().focus().toggleBlockquote().run()">
                <IconQuote :size="16" />
            </BaseIconButton>

            <span class="w-px h-5 bg-outline-variant mx-1"></span>

            <BaseIconButton :size="28" variant="toolbar" :active="isActive({ textAlign: 'left' })" title="Align Left" @click="editor.chain().focus().setTextAlign('left').run()">
                <IconAlignLeft :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive({ textAlign: 'center' })" title="Align Center" @click="editor.chain().focus().setTextAlign('center').run()">
                <IconAlignCenter :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive({ textAlign: 'right' })" title="Align Right" @click="editor.chain().focus().setTextAlign('right').run()">
                <IconAlignRight :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :active="isActive({ textAlign: 'justify' })" title="Justify" @click="editor.chain().focus().setTextAlign('justify').run()">
                <IconAlignJustified :size="16" />
            </BaseIconButton>

            <span class="w-px h-5 bg-outline-variant mx-1"></span>

            <BaseIconButton :size="28" variant="toolbar" :active="isActive('link')" title="Link" @click="setLink">
                <IconLink :size="16" />
            </BaseIconButton>

            <span class="w-px h-5 bg-outline-variant mx-1"></span>

            <BaseIconButton :size="28" variant="toolbar" :disabled="!editor.can().undo()" title="Undo" @click="editor.chain().focus().undo().run()">
                <IconArrowBackUp :size="16" />
            </BaseIconButton>
            <BaseIconButton :size="28" variant="toolbar" :disabled="!editor.can().redo()" title="Redo" @click="editor.chain().focus().redo().run()">
                <IconArrowForwardUp :size="16" />
            </BaseIconButton>
        </div>
        <div class="px-4 py-3 rich-text-content text-text-body text-body-md" :style="{ minHeight }">
            <EditorContent :editor="editor" />
        </div>
    </div>

    <BaseModal
        :show="linkDialogOpen"
        max-width="md"
        fit-content
        aria-labelledby="rich-text-link-title"
        @close="closeLinkDialog"
    >
        <template #header>
            <BaseModalHeader>
                <div class="px-6 py-4">
                    <h3 id="rich-text-link-title" class="text-title-lg font-semibold text-text-heading">
                        Tambahkan Tautan
                    </h3>
                </div>
            </BaseModalHeader>
        </template>

        <template #default>
            <form class="px-6 py-5" @submit.prevent="applyLink">
                <BaseFieldLabel for="rich-text-link-url">URL</BaseFieldLabel>
                <BaseInput
                    id="rich-text-link-url"
                    v-model="linkUrl"
                    type="text"
                    autofocus
                    placeholder="https://example.com"
                />
            </form>
        </template>

        <template #footer>
            <BaseModalFooter>
                <div class="flex justify-end gap-3 px-6 py-3">
                    <BaseButton type="button" variant="secondary" size="sm" @click="closeLinkDialog">
                        Batal
                    </BaseButton>
                    <BaseButton type="button" size="sm" @click="applyLink">
                        Simpan
                    </BaseButton>
                </div>
            </BaseModalFooter>
        </template>
    </BaseModal>
</template>
