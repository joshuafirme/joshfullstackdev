<script setup>
import { Link } from "@inertiajs/vue3";
import FinanceShell from "../../../components/finance/FinanceShell.vue";
import Filters from "../../../components/finance/Filters.vue";
import LedgerTable from "../../../components/finance/LedgerTable.vue";
import Pagination from "../../../components/Pagination.vue";
import { base } from "../../../components/finance/format.mjs";
const props = defineProps({
    resource: String,
    definition: Object,
    records: Object,
    filters: Object,
    options: Object,
});
const statuses = {
    clients: ["active", "inactive"],
    contracts: [
        "draft",
        "proposed",
        "approved",
        "in_progress",
        "completed",
        "rejected",
        "cancelled",
    ],
    billings: ["planned", "issued", "cancelled"],
    payments: ["confirmed", "void"],
};
</script>
<template>
    <FinanceShell
        :title="definition.label"
        :description="
            resource === 'payments'
                ? 'Verified receipts and explicitly authorized opening credits. Confirmed records use audited void and correction workflows.'
                : 'Private financial records, connected to your existing development projects.'
        "
        ><template #actions
            ><Link
                :href="base + '/' + resource + '/create'"
                class="button button-primary button-small"
                >{{
                    resource === "payments"
                        ? "Record payment"
                        : "New " +
                          {
                              clients: "client",
                              contracts: "contract",
                              billings: "billing",
                          }[resource]
                }}</Link
            ></template
        ><Filters
            :url="base + '/' + resource"
            :filters="filters"
            :options="options"
            :statuses="statuses[resource]"
            :period="resource !== 'clients'" />
        <div class="panel finance-table-panel">
            <LedgerTable :resource="resource" :rows="records.data" />
        </div>
        <div class="finance-list-footer">
            <span>{{ records.total }} records</span
            ><Pagination :links="records.links" /></div
    ></FinanceShell>
</template>
