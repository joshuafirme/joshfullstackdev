<script setup>
import { ref } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import FinanceShell from "../../../components/finance/FinanceShell.vue";
import Metrics from "../../../components/finance/Metrics.vue";
import LedgerTable from "../../../components/finance/LedgerTable.vue";
import Documents from "../../../components/finance/Documents.vue";
import Audit from "../../../components/finance/Audit.vue";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
import {
    base,
    money,
    label,
    get,
} from "../../../components/finance/format.mjs";
const props = defineProps({
    resource: String,
    definition: Object,
    record: Object,
    context: Object,
    summary: Object,
    audit: Array,
});
const dialog = ref(null);
const remove = useForm({});
function destroy() {
    remove.delete(base + "/" + props.resource + "/" + props.record.id);
}
function fieldValue(name, field) {
    const value = get(props.record, name);
    if (field[1] === "checkbox") return value ? "Verified" : "Not verified";
    if (["money", "percentage"].includes(field[1]))
        return field[1] === "money" ? money(value) : value;
    if (name === "client_id") return props.record.client?.name;
    if (name === "project_id") return props.record.project?.name;
    if (name === "contract_id") return props.record.contract?.reference;
    return value ? label(value) : "\u2014";
}
</script>
<template>
    <FinanceShell
        :title="record.title"
        :description="
            resource === 'clients'
                ? 'Client relationships and financial history.'
                : record.reference + ' / ' + label(record.status)
        "
        ><template #actions
            ><Link
                :href="base + '/' + resource + '/' + record.id + '/edit'"
                class="button button-outline button-small"
                >Edit record</Link
            ><Link
                v-if="resource === 'clients'"
                :href="base + '/contracts/create?client_id=' + record.id"
                class="button button-primary button-small"
                >New contract</Link
            ><template v-if="resource === 'contracts'"
                ><Link
                    :href="base + '/billings/create?contract_id=' + record.id"
                    class="button button-outline button-small"
                    >Create billing</Link
                ><Link
                    :href="base + '/payments/create?contract_id=' + record.id"
                    class="button button-primary button-small"
                    >Record payment</Link
                ></template
            ><button
                class="button button-quiet button-small"
                @click="dialog.open()"
            >
                Delete unused record
            </button></template
        >
        <div
            v-if="Object.keys(remove.errors).length"
            class="finance-error"
            role="alert"
        >
            <p v-for="(error, key) in remove.errors" :key="key">{{ error }}</p>
        </div>
        <Metrics
            v-if="resource !== 'billings'"
            :totals="summary.totals"
            :period="summary.period" />
        <section class="panel">
            <h2>Record details</h2>
            <dl class="finance-detail-grid">
                <template v-for="(field, name) in definition.fields" :key="name"
                    ><dt>{{ field[0] }}</dt>
                    <dd>{{ fieldValue(name, field) }}</dd></template
                >
            </dl>
            <div v-if="resource === 'billings'" class="finance-secondary">
                <span
                    >Allocated <b>{{ money(record.received) }}</b></span
                ><span
                    >Billing balance <b>{{ money(record.balance) }}</b></span
                ><span
                    >Settlement
                    <b>{{ label(record.metrics.settlement) }}</b></span
                ><span v-if="record.metrics.overdue" class="finance-red"
                    >Overdue</span
                >
            </div>
        </section>
        <section v-if="resource === 'clients'" class="panel">
            <h2>Associated projects</h2>
            <div
                v-for="project in summary.projects"
                :key="project.id"
                class="finance-total-row"
            >
                <Link :href="base + '/projects/' + project.id">{{
                    project.name
                }}</Link><span>{{ label(project.status) }}</span>
            </div>
        </section>
        <Documents
            v-if="resource !== 'clients'"
            :resource="resource"
            :id="record.id"
            :documents="record.documents" />
        <section
            v-for="kind in ['contracts', 'billings', 'payments'].filter(
                (kind) => kind !== resource,
            )"
            :key="kind"
            class="panel finance-table-panel"
        >
            <h2>
                {{
                    {
                        contracts: "Contracts and quotations",
                        billings: "Billing history",
                        payments: "Payment history",
                    }[kind]
                }}
            </h2>
            <LedgerTable :rows="context[kind]" :resource="kind" />
        </section>
        <Audit :entries="audit" /><ConfirmDialog
            ref="dialog"
            title="Delete this unused record?"
            message="Only unused clients, draft quotations, and planned billings can be deleted. Financial history and receipts are retained."
            @confirm="destroy"
    /></FinanceShell>
</template>
