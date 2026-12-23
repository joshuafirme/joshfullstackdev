<script setup>
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import { base, money, label } from "./format.mjs";
const props = defineProps({ summary: Object });
const chart = ref("comparison");
const maximum = computed(() =>
    Math.max(
        1,
        ...props.summary.monthly.flatMap((row) =>
            chart.value === "comparison"
                ? [row.actual_minor, row.scheduled_minor]
                : [row.actual_minor],
        ),
    ),
);
const trendPoints = computed(() =>
    props.summary.monthly.map((row, index) => ({
        ...row,
        x: 16 + (index * 568) / Math.max(1, props.summary.monthly.length - 1),
        y: 180 - (row.actual_minor / maximum.value) * 158,
    })),
);
const trendPath = computed(() =>
    trendPoints.value.map((row) => row.x + "," + row.y).join(" "),
);
const clientMaximum = computed(() =>
    Math.max(1, ...props.summary.clients.map((row) => row.actual_minor)),
);
</script>
<template>
    <div class="finance-chart-layout">
        <section class="panel finance-monthly">
            <div class="finance-panel-heading">
                <div>
                    <span class="finance-eyebrow">Cash flow</span>
                    <h2>Collections through the year</h2>
                </div>
                <label class="sr-only" for="finance-chart-view"
                    >Chart view</label
                ><select
                    id="finance-chart-view"
                    v-model="chart"
                    class="finance-chart-select"
                >
                    <option value="comparison">Actual vs scheduled</option>
                    <option value="actual">Monthly collections</option>
                    <option value="trend">Monthly trend</option>
                </select>
            </div>
            <div class="finance-chart-legend">
                <span><i class="actual" />Cash received</span
                ><span v-if="chart === 'comparison'"
                    ><i class="scheduled" />Scheduled, planned + issued</span
                >
            </div>
            <svg
                v-if="chart === 'trend'"
                class="finance-line-chart"
                viewBox="0 0 600 220"
                role="img"
                aria-label="Monthly actual cash collections trend; exact values are available below"
            >
                <line x1="16" y1="180" x2="584" y2="180" stroke="var(--line)" />
                <polyline
                    :points="trendPath"
                    fill="none"
                    stroke="var(--accent)"
                    stroke-width="2"
                />
                <g v-for="(row, index) in trendPoints" :key="row.period">
                    <circle :cx="row.x" :cy="row.y" r="3" fill="var(--accent)">
                        <title>
                            {{ row.period }} / {{ money(row.actual) }}
                        </title>
                    </circle>
                    <text
                        v-if="
                            index %
                                Math.max(
                                    1,
                                    Math.ceil(trendPoints.length / 12),
                                ) ===
                            0
                        "
                        :x="row.x"
                        y="208"
                        text-anchor="middle"
                        fill="var(--muted)"
                        font-size="10"
                    >
                        {{ row.period.slice(5) }}
                    </text>
                </g>
            </svg>
            <div
                v-else
                class="finance-bar-chart"
                role="img"
                aria-label="Monthly cash receipts and scheduled billings; exact values are available below"
            >
                <div
                    v-for="row in summary.monthly"
                    :key="row.period"
                    class="finance-chart-column"
                    :title="
                        row.period +
                        ': cash ' +
                        money(row.actual) +
                        ', scheduled ' +
                        money(row.scheduled)
                    "
                >
                    <div class="finance-chart-bars">
                        <div
                            class="actual"
                            :style="{
                                height:
                                    (row.actual_minor / maximum) * 100 + '%',
                            }"
                        />
                        <div
                            v-if="chart === 'comparison'"
                            class="scheduled"
                            :style="{
                                height:
                                    (row.scheduled_minor / maximum) * 100 + '%',
                            }"
                        />
                    </div>
                    <span>{{ row.period.slice(5) }}</span>
                </div>
            </div>
            <details class="finance-chart-data">
                <summary>View exact monthly figures</summary>
                <div class="table-wrap">
                    <table class="workspace-table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Actual cash</th>
                                <th>Scheduled</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in summary.monthly"
                                :key="row.period"
                            >
                                <td>{{ row.period }}</td>
                                <td>{{ money(row.actual) }}</td>
                                <td>{{ money(row.scheduled) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </details>
        </section>
        <section class="panel">
            <span class="finance-eyebrow">Verified receipts</span>
            <h2>Collections by client</h2>
            <div
                v-for="client in summary.clients"
                :key="client.id"
                class="finance-client-bar"
            >
                <div>
                    <Link :href="base + '/clients/' + client.id">{{
                        client.name
                    }}</Link><strong>{{ money(client.amount) }}</strong>
                </div>
                <div class="finance-track">
                    <span
                        :style="{
                            width:
                                (client.actual_minor / clientMaximum) * 100 +
                                '%',
                        }"
                    />
                </div>
            </div>
            <p v-if="!summary.clients.length" class="finance-empty">
                No client receipts for this period.
            </p>
            <h3 class="mt-8 mb-4">Billing status</h3>
            <dl class="finance-status-list">
                <template
                    v-for="(count, status) in summary.billing_statuses"
                    :key="status"
                    ><dt>{{ label(status) }}</dt>
                    <dd>{{ count }}</dd></template
                >
            </dl>
        </section>
    </div>
    <section class="panel">
        <div class="finance-panel-heading">
            <div>
                <span class="finance-eyebrow"
                    >Contract value and collection progress</span
                >
                <h2>Project receivables</h2>
            </div>
            <span class="text-xs text-muted"
                >Includes verified opening credits</span
            >
        </div>
        <div class="table-wrap">
            <table class="workspace-table finance-table">
                <thead>
                    <tr>
                        <th>Project</th>
                        <th class="numeric">Approved value</th>
                        <th class="numeric">Received + opening</th>
                        <th class="numeric">Remaining</th>
                        <th>Collected</th>
                        <th>Lifecycle</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="project in summary.projects" :key="project.id">
                        <td>
                            <Link
                                class="finance-record-link"
                                :href="base + '/projects/' + project.id"
                                >{{ project.name }}</Link
                            >
                        </td>
                        <td class="numeric">{{ money(project.amount) }}</td>
                        <td class="numeric finance-green">
                            {{ money(project.received) }}
                        </td>
                        <td class="numeric">{{ money(project.balance) }}</td>
                        <td>
                            <span class="finance-progress-label"
                                >{{ project.percentage }}%</span
                            >
                            <div
                                class="finance-track"
                                role="progressbar"
                                :aria-label="
                                    project.name + ' collection progress'
                                "
                                :aria-valuenow="
                                    Math.min(100, Number(project.percentage))
                                "
                                aria-valuemin="0"
                                aria-valuemax="100"
                            >
                                <span
                                    :style="{
                                        width:
                                            Math.min(
                                                100,
                                                Number(project.percentage),
                                            ) + '%',
                                    }"
                                />
                            </div>
                        </td>
                        <td>{{ label(project.status) }}</td>
                    </tr>
                    <tr v-if="!summary.projects.length">
                        <td colspan="6" class="finance-empty">
                            Create a contract to start tracking a project's
                            collections.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
    <div class="finance-chart-layout">
        <section class="panel">
            <h2>Contract value vs received credits</h2>
            <div
                v-for="contract in summary.contracts.filter(
                    (row) => row.approved,
                )"
                :key="contract.id"
                class="finance-client-bar"
            >
                <div>
                    <Link :href="base + '/contracts/' + contract.id">{{
                        contract.reference
                    }}</Link><strong
                        >{{ money(contract.received) }} /
                        {{ money(contract.amount) }}</strong
                    >
                </div>
                <div class="finance-track">
                    <span
                        :style="{
                            width:
                                Math.min(100, Number(contract.percentage)) +
                                '%',
                        }"
                    />
                </div>
            </div>
            <p
                v-if="!summary.contracts.some((row) => row.approved)"
                class="finance-empty"
            >
                No approved contracts in this view.
            </p>
        </section>
        <section class="panel">
            <h2>Annual cash trend</h2>
            <div
                v-for="year in summary.annual"
                :key="year.period"
                class="finance-total-row"
            >
                <span>{{ year.period }}</span><strong class="finance-green">{{
                    money(year.amount)
                }}</strong>
            </div>
            <p v-if="!summary.annual.length" class="finance-empty">
                No cash receipts in the selected date range.
            </p>
            <p class="text-xs text-muted mt-4">
                Extend the date range to compare multiple years. Opening
                balances are excluded.
            </p>
        </section>
    </div>
</template>
