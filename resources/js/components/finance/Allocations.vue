<script setup>
import { computed } from "vue";
import { money } from "./format.mjs";
const props = defineProps({
    modelValue: Array,
    options: Object,
    contractId: [String, Number],
});
const emit = defineEmits(["update:modelValue"]);
const bills = computed(() =>
    (props.options?.billings || []).filter(
        (row) => row.contract_id === Number(props.contractId),
    ),
);
function change(index, key, value) {
    emit(
        "update:modelValue",
        props.modelValue.map((row, i) =>
            i === index ? { ...row, [key]: value } : row,
        ),
    );
}
</script>
<template>
    <div class="finance-allocations">
        <h3>Payment allocations</h3>
        <p class="text-sm text-muted mb-4">
            Allocate only to issued billing in this contract. Leave empty to
            keep the receipt unallocated. The server validates every amount.
        </p>
        <div
            v-for="(row, index) in modelValue"
            :key="index"
            class="finance-allocation-row"
        >
            <label
                >Billing<select
                    :value="row.billing_id"
                    @change="change(index, 'billing_id', $event.target.value)"
                >
                    <option value="">Select issued billing...</option>
                    <option
                        v-for="bill in bills"
                        :key="bill.id"
                        :value="bill.id"
                    >
                        {{ bill.name }} / balance {{ money(bill.balance) }}
                    </option>
                </select></label
            ><label
                >Allocation (PHP)<input
                    :value="row.amount"
                    inputmode="decimal"
                    @input="
                        change(index, 'amount', $event.target.value)
                    " /></label
            ><button
                type="button"
                class="button button-quiet button-small"
                :aria-label="'Remove allocation ' + (index + 1)"
                @click="
                    emit(
                        'update:modelValue',
                        modelValue.filter((_, i) => i !== index),
                    )
                "
            >
                Remove
            </button>
        </div>
        <button
            type="button"
            class="button button-outline button-small"
            @click="
                emit('update:modelValue', [
                    ...modelValue,
                    { billing_id: '', amount: '' },
                ])
            "
        >
            Add allocation
        </button>
    </div>
</template>
