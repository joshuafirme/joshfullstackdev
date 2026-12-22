<script setup>
import { computed } from "vue";
import RichTextEditor from "./RichTextEditor.vue";
import MediaPicker from "./MediaPicker.vue";
import Icon from "./Icon.vue";
const props = defineProps({
        modelValue: [String, Number, Boolean, Array, Object],
        name: String,
        field: Array,
        error: String,
        options: Object,
    }),
    emit = defineEmits(["update:modelValue"]);
const value = computed({
    get: () => props.modelValue,
    set: (value) => emit("update:modelValue", value),
});
const lines = computed({
    get: () => (props.modelValue || []).join("\n"),
    set: (value) => emit("update:modelValue", value.split("\n")),
});
const id = computed(() => "field-" + props.name);
const icons = [
    "server",
    "code",
    "credit-card",
    "database",
    "cloud",
    "smartphone",
    "workflow",
    "layers",
    "shield",
    "globe",
    "terminal",
];
</script>
<template>
    <div
        class="field"
        :class="{
            wide: [
                'richtext',
                'textarea',
                'lines',
                'social',
                'sections',
            ].includes(field[1]),
        }"
    >
        <label :for="id">{{ field[0] }}</label>
        <RichTextEditor
            v-if="field[1] === 'richtext'"
            :id="id"
            v-model="value"
        />
        <MediaPicker
            v-else-if="['image', 'document'].includes(field[1])"
            v-model="value"
            :type="field[1]"
            :label="field[0]"
        />
        <textarea
            v-else-if="field[1] === 'textarea'"
            :id="id"
            v-model="value"
            rows="4"
        />
        <textarea
            v-else-if="field[1] === 'lines'"
            :id="id"
            v-model="lines"
            rows="5"
            placeholder="One item per line"
        />
        <label v-else-if="field[1] === 'checkbox'" class="checkbox-field"
            ><input :id="id" v-model="value" type="checkbox" />Enabled</label
        >
        <select
            v-else-if="field[1] === 'skillCategory'"
            :id="id"
            v-model="value"
        >
            <option :value="null" disabled>Select a category</option>
            <option
                v-for="category in options.skillCategories"
                :key="category.id"
                :value="category.id"
            >
                {{ category.name }}
            </option>
        </select>
        <select v-else-if="field[1] === 'icon'" :id="id" v-model="value">
            <option value="">Default icon</option>
            <option v-for="icon in icons" :key="icon" :value="icon">
                {{ icon }}
            </option>
        </select>
        <div v-else-if="field[1] === 'social'" class="flex flex-col gap-3">
            <div
                v-for="network in ['github', 'linkedin', 'makopa']"
                :key="network"
            >
                <label
                    :for="id + '-' + network"
                    class="text-xs text-muted capitalize"
                    >{{ network }}</label
                ><input
                    :id="id + '-' + network"
                    :value="modelValue?.[network] || ''"
                    type="url"
                    @input="
                        emit('update:modelValue', {
                            ...(modelValue || {}),
                            [network]: $event.target.value,
                        })
                    "
                />
            </div>
        </div>
        <div v-else-if="field[1] === 'sections'" class="checkbox-options">
            <label
                v-for="section in [
                    'about',
                    'projects',
                    'expertise',
                    'experience',
                    'education',
                    'ai',
                    'contact',
                ]"
                :key="section"
                ><input v-model="value" type="checkbox" :value="section" />{{
                    section
                }}</label
            >
        </div>
        <input
            v-else
            :id="id"
            v-model="value"
            :type="field[1]"
            :min="field[1] === 'number' ? 0 : undefined"
            :aria-invalid="!!error"
            :aria-describedby="error ? id + '-error' : undefined"
        />
        <p v-if="error" :id="id + '-error'" class="field-error" role="alert">
            {{ error }}
        </p>
    </div>
</template>
