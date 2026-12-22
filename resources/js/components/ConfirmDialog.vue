<script setup>
import { ref } from "vue";
defineProps({
    title: { type: String, default: "Delete this item?" },
    message: { type: String, default: "This action cannot be undone." },
    label: { type: String, default: "Delete" },
});
const emit = defineEmits(["confirm"]),
    dialog = ref(null);
defineExpose({ open: () => dialog.value.showModal() });
</script>
<template>
    <dialog ref="dialog" class="confirm-dialog" aria-labelledby="confirm-title">
        <h2 id="confirm-title">{{ title }}</h2>
        <p>{{ message }}</p>
        <div class="confirm-actions">
            <button
                type="button"
                class="button button-outline button-small"
                autofocus
                @click="dialog.close()"
            >
                Cancel</button
            ><button
                type="button"
                class="button button-danger button-small"
                @click="
                    dialog.close();
                    emit('confirm');
                "
            >
                {{ label }}
            </button>
        </div>
    </dialog>
</template>
