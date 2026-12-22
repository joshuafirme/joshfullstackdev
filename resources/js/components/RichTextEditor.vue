<script setup>
import { watch } from "vue";
import { useEditor, EditorContent } from "@tiptap/vue-3";
import StarterKit from "@tiptap/starter-kit";
import Icon from "./Icon.vue";
const props = defineProps({ modelValue: String, id: String }),
    emit = defineEmits(["update:modelValue"]);
const editor = useEditor({
    extensions: [StarterKit],
    content: props.modelValue || "",
    immediatelyRender: false,
    editorProps: {
        attributes: {
            role: "textbox",
            "aria-multiline": "true",
            "aria-label": props.id?.replaceAll("-", " ") || "Rich text content",
        },
    },
    onUpdate: ({ editor }) => emit("update:modelValue", editor.getHTML()),
});
watch(
    () => props.modelValue,
    (value) => {
        if (editor.value && editor.value.getHTML() !== (value || "")) {
            editor.value.commands.setContent(value || "", {
                emitUpdate: false,
            });
        }
    },
);
function action(name) {
    const chain = editor.value.chain().focus();
    ({
        bold: () => chain.toggleBold(),
        italic: () => chain.toggleItalic(),
        heading: () => chain.toggleHeading({ level: 2 }),
        list: () => chain.toggleBulletList(),
        "list-ordered": () => chain.toggleOrderedList(),
        quote: () => chain.toggleBlockquote(),
        undo: () => chain.undo(),
        redo: () => chain.redo(),
    })
        [name]()
        .run();
}
const controls = [
    ["bold", "Bold"],
    ["italic", "Italic"],
    ["heading", "Heading"],
    ["list", "Bullet list"],
    ["list-ordered", "Numbered list"],
    ["quote", "Quote"],
    ["undo", "Undo"],
    ["redo", "Redo"],
];
</script>
<template>
    <div :id="id" class="rich-editor">
        <div class="editor-toolbar" role="toolbar" aria-label="Text formatting">
            <button
                v-for="[name, label] in controls"
                :key="name"
                type="button"
                class="icon-button"
                :aria-label="label"
                :title="label"
                :disabled="!editor"
                @click="action(name)"
            >
                <Icon :name="name" :size="16" />
            </button>
        </div>
        <EditorContent :editor="editor" />
    </div>
</template>
