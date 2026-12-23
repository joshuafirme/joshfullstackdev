<script setup>
import { Link } from "@inertiajs/vue3";
import FinanceShell from "../../../components/finance/FinanceShell.vue";
import Filters from "../../../components/finance/Filters.vue";
import Metrics from "../../../components/finance/Metrics.vue";
import Charts from "../../../components/finance/Charts.vue";
import { base, money, label } from "../../../components/finance/format.mjs";
defineProps({
    project: Object,
    summary: Object,
    filters: Object,
    options: Object,
});
</script>
<template>
    <FinanceShell
        :title="project.name"
        :description="'Project financial history / ' + label(project.status)"
        ><template #actions
            ><Link
                :href="base + '/contracts/create?project_id=' + project.id"
                class="button button-primary button-small"
                >Add contract</Link
            ><Link
                :href="'/admin/workspace/records/projects/' + project.id"
                class="button button-outline button-small"
                >Workspace project</Link
            ></template
        ><Filters
            :url="base + '/projects/' + project.id"
            :filters="filters"
            :options="options"
            :search="false" /><Metrics
            :totals="summary.totals"
            :period="summary.period" />
        <section class="panel">
            <h2>Contracts and quotations</h2>
            <div
                v-for="contract in summary.contracts"
                :key="contract.id"
                class="finance-activity-row"
            >
                <div>
                    <Link :href="base + '/contracts/' + contract.id"
                        >{{ contract.reference }} / {{ contract.title }}</Link
                    ><small
                        >{{ contract.client }} /
                        {{ label(contract.status) }}</small
                    >
                </div>
                <strong>{{ money(contract.amount) }}</strong>
            </div>
            <p v-if="!summary.contracts.length" class="finance-empty">
                No contracts linked to this project.
            </p>
        </section>
        <Charts :summary="summary"
    /></FinanceShell>
</template>
