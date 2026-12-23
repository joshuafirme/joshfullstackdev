<script setup>
import { Link } from "@inertiajs/vue3";
import { base, money, label } from "./format.mjs";
defineProps({ rows: Array, resource: String, compact: Boolean });
</script>
<template>
    <div class="table-wrap">
        <table class="workspace-table finance-table">
            <thead>
                <tr>
                    <th>
                        {{
                            resource === "clients"
                                ? "Client"
                                : "Reference / description"
                        }}
                    </th>
                    <th v-if="resource !== 'clients'">Client / project</th>
                    <th>Status</th>
                    <th v-if="resource !== 'clients'" class="numeric">
                        Amount
                    </th>
                    <th v-if="resource !== 'clients'" class="numeric">
                        {{
                            resource === "payments" ? "Unallocated" : "Balance"
                        }}
                    </th>
                    <th>{{ resource === "billings" ? "Due date" : "Date" }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.id">
                    <td>
                        <Link
                            :href="base + '/' + resource + '/' + row.id"
                            class="finance-record-link"
                            >{{
                                resource === "clients"
                                    ? row.name
                                    : row.reference
                            }}</Link><small
                            v-if="
                                resource !== 'clients' &&
                                row.title !== row.reference
                            "
                            >{{ row.title }}</small
                        ><small v-if="row.kind === 'opening_balance'"
                            >Opening credit, excluded from cash</small
                        >
                    </td>
                    <td v-if="resource !== 'clients'">
                        {{ row.client?.name || row.contract?.client?.name
                        }}<small>{{
                            row.project?.name || row.contract?.project?.name
                        }}</small>
                    </td>
                    <td>
                        <span
                            class="finance-status"
                            :data-state="
                                row.metrics?.overdue
                                    ? 'overdue'
                                    : row.metrics?.settlement || row.status
                            "
                            >{{ label(row.status) }}</span><small
                            v-if="row.metrics?.settlement"
                            >{{ label(row.metrics.settlement)
                            }}{{
                                row.metrics.overdue ? " / overdue" : ""
                            }}</small
                        >
                    </td>
                    <td v-if="resource !== 'clients'" class="numeric">
                        {{ money(row.amount) }}
                    </td>
                    <td v-if="resource !== 'clients'" class="numeric">
                        {{ money(row.balance) }}
                    </td>
                    <td>
                        {{ row.date || "\u2014"
                        }}<small v-if="resource === 'clients'"
                            >{{ row.contracts_count || 0 }} contracts</small
                        >
                    </td>
                </tr>
                <tr v-if="!rows?.length">
                    <td colspan="6" class="finance-empty">
                        No records match this view.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
