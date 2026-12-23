<script setup>
import { computed } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import FinanceShell from "../../../components/finance/FinanceShell.vue";
import Field from "../../../components/finance/Field.vue";
import Allocations from "../../../components/finance/Allocations.vue";
import {
    base,
    initialize,
    get,
    set,
    money,
} from "../../../components/finance/format.mjs";
const props = defineProps({
    resource: String,
    definition: Object,
    record: Object,
    prefill: Object,
    options: Object,
});
const initial = initialize(
    props.definition,
    props.record || {},
    props.prefill || {},
);
if (props.resource === "payments") initial.allocations = [];
const form = useForm(initial);
const contract = computed(() =>
    props.options.contracts.find((row) => row.id === Number(form.contract_id)),
);
function save() {
    const url = base + "/" + props.resource;
    const settings = { preserveScroll: true };
    props.record
        ? form.put(url + "/" + props.record.id, settings)
        : form.post(url, settings);
}
</script>
<template>
    <FinanceShell
        :title="
            resource === 'payments'
                ? 'Record payment'
                : (record ? 'Edit ' : 'New ') +
                  {
                      clients: 'client',
                      contracts: 'contract',
                      billings: 'billing',
                  }[resource]
        "
        description="Amounts are recorded in Philippine pesos. Enter verified dates; leave optional unknown dates blank."
        ><template #actions
            ><Link
                :href="
                    record
                        ? base + '/' + resource + '/' + record.id
                        : base + '/' + resource
                "
                class="button button-outline button-small"
                >Cancel</Link
            ></template
        >
        <p class="workspace-notice mb-6" v-if="resource === 'contracts'">
            Only Approved, In Progress, and Completed contracts with verified
            approval dates or explicit historical verification count as
            receivables. Completed does not mean paid. Additional contract value
            requires an authorization note.
        </p>
        <p class="workspace-notice mb-6" v-if="resource === 'billings'">
            Planned schedules do not create issued receivables. Percentages are
            calculated by the server against the authorized contract value.
            Settlement is derived from confirmed payment allocations.
        </p>
        <p class="workspace-notice mb-6" v-if="resource === 'payments'">
            Record money already received. Opening balances require an explicit
            verification and authorization note and are excluded from cash
            collections. Confirmed receipt details cannot be overwritten.
        </p>
        <form @submit.prevent="save">
            <div class="panel">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <Field
                        v-for="(field, name) in definition.fields"
                        :key="name"
                        :name="name"
                        :field="field"
                        :model-value="get(form, name)"
                        :options="options"
                        :contract-id="form.contract_id"
                        :error="form.errors[name]"
                        @update:model-value="set(form, name, $event)"
                    />
                </div>
                <p v-if="contract" class="finance-context">
                    {{ contract.name }} / {{ money(contract.amount) }} /
                    {{ contract.status.replaceAll("_", " ") }}
                </p>
            </div>
            <div v-if="resource === 'payments'" class="panel">
                <Allocations
                    v-model="form.allocations"
                    :options="options"
                    :contract-id="form.contract_id"
                />
            </div>
            <div
                v-if="Object.keys(form.errors).length"
                class="finance-error"
                role="alert"
            >
                <p v-for="(error, key) in form.errors" :key="key">
                    {{ key }}: {{ error }}
                </p>
            </div>
            <div class="form-actions">
                <button
                    class="button button-primary"
                    :disabled="form.processing"
                >
                    {{
                        form.processing
                            ? "Saving..."
                            : resource === "payments"
                              ? "Confirm and record payment"
                              : "Save financial record"
                    }}
                </button>
            </div>
        </form></FinanceShell
    >
</template>
