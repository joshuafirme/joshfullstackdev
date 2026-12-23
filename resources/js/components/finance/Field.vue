<script setup>
import { computed } from "vue";
import { label } from "./format.mjs";
const props = defineProps({
    name: String,
    field: Array,
    modelValue: [String, Number, Boolean],
    options: Object,
    contractId: [String, Number],
    prefix: { type: String, default: "finance" },
    error: String,
});
const emit = defineEmits(["update:modelValue"]);
const id = computed(() => props.prefix + "-" + props.name.replaceAll(".", "-"));
const values = computed(() => {
    const key = {
        client: "clients",
        project: "projects",
        contract: "contracts",
        voided_payment: "voided_payments",
    }[props.field[1]];
    return key
        ? (props.options?.[key] || []).filter(
              (x) =>
                  key !== "voided_payments" ||
                  !props.contractId ||
                  x.contract_id === Number(props.contractId),
          )
        : (props.field[2] || []).map((value) => ({
              id: value,
              name: label(value),
          }));
});
</script>
<template>
    <div class="field" :class="{ 'md:col-span-2': field[1] === 'textarea' }">
        <label :for="id" class="block mb-2 text-sm text-muted">{{
            field[0]
        }}</label><input
            v-if="field[1] === 'checkbox'"
            :id="id"
            type="checkbox"
            class="h-4! w-4! accent-teal-400"
            :checked="!!modelValue"
            :aria-invalid="!!error"
            :aria-describedby="error ? id + '-error' : undefined"
            @change="emit('update:modelValue', $event.target.checked)"
        /><textarea
            v-else-if="field[1] === 'textarea'"
            :id="id"
            rows="4"
            :value="modelValue"
            :aria-invalid="!!error"
            :aria-describedby="error ? id + '-error' : undefined"
            @input="emit('update:modelValue', $event.target.value)"
        /><select
            v-else-if="
                [
                    'select',
                    'client',
                    'project',
                    'contract',
                    'voided_payment',
                ].includes(field[1])
            "
            :id="id"
            :value="modelValue ?? ''"
            :aria-invalid="!!error"
            @change="emit('update:modelValue', $event.target.value)"
        >
            <option value="">Select...</option>
            <option v-for="item in values" :key="item.id" :value="item.id">
                {{ item.name }}
            </option></select
        ><input
            v-else
            :id="id"
            :type="['date', 'email'].includes(field[1]) ? field[1] : 'text'"
            :inputmode="
                ['money', 'percentage'].includes(field[1])
                    ? 'decimal'
                    : undefined
            "
            :value="modelValue"
            :aria-invalid="!!error"
            :aria-describedby="error ? id + '-error' : undefined"
            @input="emit('update:modelValue', $event.target.value)"
        />
        <p v-if="error" :id="id + '-error'" class="field-error" role="alert">
            {{ error }}
        </p>
    </div>
</template>
