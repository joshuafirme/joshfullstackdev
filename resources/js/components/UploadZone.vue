<script setup>
import { ref, useId } from "vue";
import { useForm } from "@inertiajs/vue3";
import Icon from "./Icon.vue";
const emit = defineEmits(["uploaded"]);
const uploadId = useId();
const drag = ref(false),
    input = ref(null),
    form = useForm({ files: [], alt: "" });
function upload(files) {
    if (!files?.length) return;
    form.files = Array.from(files);
    form.post("/admin/media", {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            if (input.value) input.value.value = "";
            emit("uploaded");
        },
    });
}
</script>
<template>
    <div
        class="upload-zone"
        :class="{ 'drag-over': drag }"
        @dragover.prevent="drag = true"
        @dragleave.prevent="drag = false"
        @drop.prevent="
            drag = false;
            upload($event.dataTransfer.files);
        "
    >
        <Icon
            :name="form.processing ? 'loader' : 'upload'"
            :size="28"
            :class="{ spin: form.processing }"
        />
        <div>
            <p>
                {{
                    form.processing
                        ? "Uploading and optimizing…"
                        : "Drop files here or choose from your device"
                }}
            </p>
            <small
                >JPEG, PNG, WebP or PDF · Up to 10 MB per file · 10 files at a
                time</small
            ><label class="sr-only" :for="uploadId">Choose media files</label
            ><input
                :id="uploadId"
                ref="input"
                type="file"
                multiple
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                :disabled="form.processing"
                @change="upload($event.target.files)"
            />
            <p v-if="form.progress" class="mono">
                {{ form.progress.percentage }}%
            </p>
        </div>
    </div>
    <p
        v-for="(error, key) in form.errors"
        :key="key"
        role="alert"
        class="field-error mb-4"
    >
        {{ error }}
    </p>
</template>
