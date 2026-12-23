<script setup>
import { useForm } from "@inertiajs/vue3";
import { base } from "./format.mjs";
const props = defineProps({ documents: Array, resource: String, id: Number });
const form = useForm({ file: null });
function upload() {
    form.post(base + "/documents/" + props.resource + "/" + props.id, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>
<template>
    <section class="panel">
        <h2>Private supporting documents</h2>
        <ul class="finance-document-list">
            <li v-for="document in documents" :key="document.id">
                <a :href="base + '/documents/' + document.id">{{
                    document.name
                }}</a><small>{{ Math.ceil(document.size / 1024) }} KB</small>
            </li>
        </ul>
        <p v-if="!documents?.length" class="text-sm text-muted mb-5">
            No documents attached.
        </p>
        <form class="finance-upload finance-actions" @submit.prevent="upload">
            <label
                >PDF, JPEG, or PNG / up to 10 MB<input
                    :key="String(form.wasSuccessful)"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    required
                    @change="form.file = $event.target.files[0]" /></label
            ><button
                class="button button-outline button-small"
                :disabled="!form.file || form.processing"
            >
                {{
                    form.processing ? "Uploading..." : "Attach private document"
                }}</button
            ><progress
                v-if="form.progress"
                :value="form.progress.percentage"
                max="100"
            >
                {{ form.progress.percentage }}%
            </progress>
            <p v-if="form.errors.file" class="field-error" role="alert">
                {{ form.errors.file }}
            </p>
        </form>
    </section>
</template>
