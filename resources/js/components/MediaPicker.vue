<script setup>
import { ref, computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import Icon from "./Icon.vue";
import UploadZone from "./UploadZone.vue";
const props = defineProps({
        modelValue: [Number, String],
        type: { type: String, default: "image" },
        label: { type: String, default: "Choose media" },
    }),
    emit = defineEmits(["update:modelValue"]);
const page = usePage(),
    dialog = ref(null),
    search = ref("");
const media = computed(() => page.props.admin?.media || []);
const selected = computed(() =>
    media.value.find((m) => m.id === Number(props.modelValue)),
);
const items = computed(() =>
    media.value.filter(
        (m) =>
            (props.type === "document"
                ? m.mime_type === "application/pdf"
                : m.mime_type.startsWith("image/")) &&
            m.name.toLowerCase().includes(search.value.toLowerCase()),
    ),
);
function choose(item) {
    emit("update:modelValue", item.id);
    dialog.value.close();
}
</script>
<template>
    <div class="media-selection">
        <template v-if="selected"
            ><img
                v-if="selected.mime_type.startsWith('image/')"
                :src="selected.url"
                :alt="selected.alt || ''" /><Icon
                v-else
                name="file"
                :size="27" /><span>{{ selected.name }}</span
            ><button
                type="button"
                class="icon-button"
                aria-label="Remove selected media"
                @click="emit('update:modelValue', null)"
            >
                <Icon name="x" :size="16" /></button></template
        ><button
            type="button"
            class="button button-outline button-small"
            @click="dialog.showModal()"
        >
            {{ selected ? "Replace" : label }}
        </button>
    </div>
    <dialog ref="dialog" class="media-modal" :aria-label="label">
        <div class="panel-title">
            <h2>{{ label }}</h2>
            <button
                type="button"
                class="icon-button"
                aria-label="Close media picker"
                @click="dialog.close()"
            >
                <Icon name="x" />
            </button>
        </div>
        <UploadZone /><input
            v-model="search"
            type="search"
            placeholder="Search the media library…"
            aria-label="Search media"
        />
        <div class="media-picker-grid">
            <button
                v-for="item in items"
                :key="item.id"
                type="button"
                @click="choose(item)"
            >
                <img
                    v-if="item.mime_type.startsWith('image/')"
                    :src="item.url"
                    :alt="item.alt || ''"
                    loading="lazy"
                /><Icon v-else name="file" :size="50" /><span>{{
                    item.name
                }}</span>
            </button>
        </div>
        <p v-if="!items.length" class="admin-note">
            No matching files. Upload a file above.
        </p>
    </dialog>
</template>
