<script setup>
import { money } from "./format.mjs";
defineProps({ totals: Object, period: Object });
const metrics = [
    ["approved", "Approved contract value", "Balance as of date"],
    ["collections", "Cash collections", "Received within period"],
    [
        "remaining",
        "Remaining contract balance",
        "After receipts and opening credits",
    ],
    ["proposed", "Proposed contract value", "Excluded from receivables"],
    ["outstanding", "Outstanding issued billing", "Planned billing excluded"],
    ["overdue", "Overdue issued billing", "Past due and still outstanding"],
];
</script>
<template>
    <div class="finance-period" v-if="period">
        Cash period {{ period.from }} to {{ period.to }}
        <span>Balances as of {{ period.as_of }}</span>
    </div>
    <div class="finance-metrics">
        <div
            v-for="[key, title, detail] in metrics"
            :key="key"
            :class="{
                'is-collected': key === 'collections',
                'is-overdue': key === 'overdue',
            }"
        >
            <span>{{ title }}</span><strong>{{ money(totals[key]) }}</strong
            ><small>{{ detail }}</small>
        </div>
    </div>
    <div class="finance-secondary">
        <span
            >Opening balances <b>{{ money(totals.opening) }}</b></span
        ><span
            >Unallocated credits <b>{{ money(totals.unallocated) }}</b></span
        ><span
            >Overpayments <b>{{ money(totals.overpayment) }}</b></span
        ><span
            >Planned billing <b>{{ money(totals.planned) }}</b></span
        ><span
            >Issued billing <b>{{ money(totals.issued) }}</b></span
        >
    </div>
</template>
