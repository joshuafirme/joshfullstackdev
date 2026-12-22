<script setup>
import { computed } from "vue";
const props = defineProps({
    name: String,
    field: Array,
    modelValue: [String, Number, Boolean, Array],
    options: Object,
    projectId: [Number, String],
    error: String,
});
const emit = defineEmits(["update:modelValue"]);
const id = computed(() => "ws-" + props.name.replaceAll(".", "-"));
const values = computed(() => {
    const key = {
        project: "projects",
        portfolio: "portfolio",
        conversation: "conversations",
        conversations: "conversations",
        handoff: "handoffs",
    }[props.field[1]];
    return key
        ? (props.options?.[key] || []).filter(
              (x) =>
                  !["conversation", "conversations", "handoff"].includes(
                      props.field[1],
                  ) ||
                  !props.projectId ||
                  x.project_id === Number(props.projectId),
          )
        : (props.field[2] || []).map((v) => ({
              id: v,
              name: v.replaceAll("_", " "),
          }));
});
function update(event) {
    const type = props.field[1];
    emit(
        "update:modelValue",
        type === "checkbox"
            ? event.target.checked
            : type === "lines"
              ? event.target.value.split("\n")
              : type === "conversations"
                ? [...event.target.selectedOptions].map((x) => Number(x.value))
                : [
                        "project",
                        "portfolio",
                        "conversation",
                        "handoff",
                        "number",
                    ].includes(type)
                  ? event.target.value === ""
                      ? null
                      : Number(event.target.value)
                  : event.target.value,
    );
}
</script>
<template>
    <div
        class="field"
        :class="{
            'md:col-span-2': ['textarea', 'markdown', 'lines'].includes(
                field[1],
            ),
        }"
    >
        <label :for="id" class="block mb-2 text-sm text-muted">{{
            field[0]
        }}</label
        ><textarea
            v-if="['textarea', 'markdown', 'lines'].includes(field[1])"
            :id="id"
            :rows="field[1] === 'markdown' ? 12 : 4"
            :class="{ 'font-mono text-sm': field[1] === 'markdown' }"
            :value="
                Array.isArray(modelValue) ? modelValue.join('\n') : modelValue
            "
            :aria-invalid="!!error"
            @input="update"
        /><input
            v-else-if="field[1] === 'checkbox'"
            :id="id"
            type="checkbox"
            :checked="!!modelValue"
            @change="update"
        /><select
            v-else-if="
                [
                    'select',
                    'project',
                    'portfolio',
                    'conversation',
                    'conversations',
                    'handoff',
                ].includes(field[1])
            "
            :id="id"
            :multiple="field[1] === 'conversations'"
            :value="modelValue"
            :aria-invalid="!!error"
            @change="update"
        >
            <option v-if="field[1] !== 'conversations'" value="">
                Select...
            </option>
            <option v-for="value in values" :key="value.id" :value="value.id">
                {{ value.name || value.title }}
            </option></select
        ><input
            v-else
            :id="id"
            :type="
                field[1] === 'number'
                    ? 'number'
                    : field[1] === 'date'
                      ? 'date'
                      : 'text'
            "
            :value="modelValue"
            :aria-invalid="!!error"
            @input="update"
        />
        <p v-if="error" class="field-error" role="alert">{{ error }}</p>
    </div>
</template>
