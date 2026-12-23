<script setup>
import { label } from "./format.mjs";
defineProps({ entries: Array });
</script>
<template>
    <section class="panel">
        <h2>Financial audit trail</h2>
        <p v-if="!entries?.length" class="text-sm text-muted">
            No changes recorded.
        </p>
        <details v-for="entry in entries" :key="entry.id" class="finance-audit">
            <summary>
                <strong>{{ label(entry.action) }}</strong><span
                    >{{ entry.user?.name || "Administrator" }} /
                    {{ new Date(entry.created_at).toLocaleString() }}</span
                >
            </summary>
            <p v-if="entry.details?.reason" class="mt-3 text-sm">
                {{ entry.details.reason }}
            </p>
            <details v-if="entry.details" class="mt-3">
                <summary>Before and after record</summary>
                <pre class="finance-audit-json">{{
                    JSON.stringify(entry.details, null, 2)
                }}</pre>
            </details>
        </details>
    </section>
</template>
