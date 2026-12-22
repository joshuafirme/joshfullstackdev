<script setup>
import { Link, useForm } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
import RecordField from "../../../components/workspace/RecordField.vue";
import {
    get,
    set,
    initializeFormData,
} from "../../../components/workspace/formData.mjs";
import Icon from "../../../components/Icon.vue";
const props = defineProps({
    resource: String,
    definition: Object,
    record: Object,
    prefill: Object,
    options: Object,
});
const data = initializeFormData(
    props.record,
    props.prefill,
    props.definition,
    props.resource,
);
const form = useForm(data);
function save() {
    const options = { preserveScroll: true };
    if (props.record)
        form.put(
            "/admin/workspace/records/" +
                props.resource +
                "/" +
                props.record.id,
            options,
        );
    else form.post("/admin/workspace/records/" + props.resource, options);
}
</script>
<template>
    <WorkspaceShell
        :title="(record ? 'Edit ' : 'Create ') + definition.label"
        description="Private workspace content. Review imported material before saving."
        ><template #actions
            ><Link
                :href="'/admin/workspace/records/' + resource"
                class="button button-outline button-small"
                >Back to list</Link
            ></template
        >
        <p v-if="resource === 'handoffs'" class="workspace-notice mb-6">
            Saving generates a continuation prompt from these reviewed notes and
            selected conversation references. Completed tasks are never
            inferred.
        </p>
        <form @submit.prevent="save">
            <div class="panel">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <RecordField
                        v-for="(field, name) in definition.fields"
                        :key="name"
                        :name="name"
                        :field="field"
                        :model-value="get(form, name)"
                        :options="options"
                        :project-id="form.project_id"
                        :error="form.errors[name]"
                        @update:model-value="set(form, name, $event)"
                    />
                </div>
                <div
                    v-if="Object.keys(form.errors).length"
                    class="mt-6"
                    role="alert"
                >
                    <p
                        v-for="(error, key) in form.errors"
                        :key="key"
                        class="field-error"
                    >
                        {{ key }}: {{ error }}
                    </p>
                </div>
            </div>
            <div class="form-actions">
                <button
                    class="button button-primary"
                    :disabled="form.processing"
                >
                    <Icon
                        v-if="form.processing"
                        name="loader"
                        class="spin"
                        :size="16"
                    />{{
                        form.processing
                            ? "Saving..."
                            : resource === "handoffs"
                              ? "Save and generate prompt"
                              : "Save private record"
                    }}
                </button>
            </div>
        </form></WorkspaceShell
    >
</template>
