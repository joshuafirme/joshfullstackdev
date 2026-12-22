<script setup>
import { Link, useForm } from "@inertiajs/vue3";
import AdminLayout from "../../../layouts/AdminLayout.vue";
import DynamicField from "../../../components/DynamicField.vue";
import Icon from "../../../components/Icon.vue";
const props = defineProps({
    resource: String,
    definition: Object,
    record: Object,
    options: Object,
});
const defaults = Object.fromEntries(
    Object.entries(props.definition.fields).map(([key, field]) => [
        key,
        props.record?.[key] ??
            (["lines", "sections"].includes(field[1])
                ? []
                : field[1] === "social"
                  ? {}
                  : field[1] === "checkbox"
                    ? false
                    : field[1] === "number"
                      ? 0
                      : ["image", "document", "skillCategory"].includes(
                              field[1],
                          )
                        ? null
                        : ""),
    ]),
);
const form = useForm(defaults);
function save() {
    form.transform((data) => ({
        ...data,
        ...Object.fromEntries(
            Object.entries(props.definition.fields)
                .filter(([, field]) => field[1] === "lines")
                .map(([key]) => [
                    key,
                    (data[key] || []).map((s) => s.trim()).filter(Boolean),
                ]),
        ),
    }));
    if (props.record) {
        form.put("/admin/content/" + props.resource + "/" + props.record.id, {
            preserveScroll: true,
        });
    } else {
        form.post("/admin/content/" + props.resource);
    }
}
</script>
<template>
    <AdminLayout :title="definition.label"
        ><div class="admin-page-heading">
            <div>
                <h1>
                    {{ record ? "Edit" : "Add" }}
                    {{ definition.label.toLowerCase() }}
                </h1>
                <p>Changes are reflected on the public website after saving.</p>
            </div>
            <Link
                v-if="!definition.singleton"
                :href="'/admin/content/' + resource"
                class="button button-outline button-small"
                >Back to list</Link
            >
        </div>
        <form class="admin-form-single" @submit.prevent="save">
            <div class="panel">
                <div class="field-grid">
                    <DynamicField
                        v-for="(field, name) in definition.fields"
                        :key="name"
                        v-model="form[name]"
                        :name="name"
                        :field="field"
                        :error="form.errors[name]"
                        :options="options"
                    />
                </div>
            </div>
            <p
                v-for="(error, key) in Object.fromEntries(
                    Object.entries(form.errors).filter(([key]) =>
                        key.includes('.'),
                    ),
                )"
                :key="key"
                class="field-error mt-3"
            >
                {{ error }}
            </p>
            <div class="form-actions">
                <button
                    class="button button-primary"
                    :disabled="form.processing"
                >
                    <Icon
                        v-if="form.processing"
                        name="loader"
                        class="spin"
                        :size="17"
                    />{{ form.processing ? "Saving…" : "Save changes" }}
                </button>
            </div>
        </form></AdminLayout
    >
</template>
