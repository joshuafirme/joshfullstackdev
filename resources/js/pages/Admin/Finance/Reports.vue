<script setup>
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import FinanceShell from "../../../components/finance/FinanceShell.vue";
import Filters from "../../../components/finance/Filters.vue";
import Pagination from "../../../components/Pagination.vue";
import { base, money, label } from "../../../components/finance/format.mjs";
const props = defineProps({
    report: String,
    reports: Array,
    records: Object,
    columns: Array,
    filters: Object,
    options: Object,
    period: Object,
    totals: Object,
});
const selected = ref(props.report);
const currency = [
    "amount",
    "balance",
    "received",
    "cash_received",
    "opening",
    "scheduled",
    "unallocated",
];
const csv = computed(
    () =>
        base +
        "/reports?" +
        new URLSearchParams({
            ...props.filters,
            report: props.report,
            format: "csv",
        }),
);
function change() {
    router.get(base + "/reports", { ...props.filters, report: selected.value });
}
function print() {
    window.print();
}
</script>
<template>
    <FinanceShell
        title="Financial reports"
        description="Cash receipts, schedules, and contract receivables with explicit reporting periods. All amounts are in Philippine pesos."
        ><template #actions
            ><a :href="csv" class="button button-primary button-small"
                >Export filtered CSV</a
            ><button class="button button-outline button-small" @click="print">
                Print this page
            </button></template
        ><label
            class="finance-report-picker finance-actions"
            for="finance-report"
            >Report<select
                id="finance-report"
                v-model="selected"
                @change="change"
            >
                <option v-for="item in reports" :key="item" :value="item">
                    {{ label(item) }}
                </option>
            </select></label
        ><Filters
            :key="report"
            :url="base + '/reports'"
            :filters="filters"
            :options="options"
            :extra="{ report }"
        />
        <div class="finance-period">
            {{ label(report) }} / {{ period.from }} to {{ period.to
            }}<span>Balances as of {{ period.as_of }}</span>
        </div>
        <p class="text-sm text-muted mb-5">
            Cash collection reports exclude opening balances and voided
            receipts. Scheduled amounts include planned and issued billing.
            Payment history explicitly labels every entry.
        </p>
        <div class="panel finance-table-panel">
            <div class="table-wrap">
                <table class="workspace-table finance-table">
                    <thead>
                        <tr>
                            <th
                                v-for="column in columns"
                                :key="column"
                                :class="{ numeric: currency.includes(column) }"
                            >
                                {{ label(column) }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, index) in records.data" :key="index">
                            <td
                                v-for="column in columns"
                                :key="column"
                                :class="{ numeric: currency.includes(column) }"
                            >
                                {{
                                    currency.includes(column)
                                        ? money(row[column])
                                        : label(row[column]) || "\u2014"
                                }}
                            </td>
                        </tr>
                        <tr v-if="!records.data.length">
                            <td :colspan="columns.length" class="finance-empty">
                                No records match these filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="finance-list-footer finance-actions">
            <span
                >{{ records.total }} records / page
                {{ records.current_page }} of {{ records.last_page }}</span
            ><Pagination :links="records.links" />
        </div>
        <p class="text-xs text-muted mt-4">
            Print uses the visible page. Export CSV includes every matching
            record across all pages.
        </p></FinanceShell
    >
</template>
