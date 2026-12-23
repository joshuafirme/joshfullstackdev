<script setup>
import { Link, useForm } from "@inertiajs/vue3";
import FinanceShell from "../../../components/finance/FinanceShell.vue";
import Pagination from "../../../components/Pagination.vue";
import { base, label } from "../../../components/finance/format.mjs";
defineProps({ imports: Object });
const form = useForm({ file: null });
function upload() {
    form.post(base + "/imports", { forceFormData: true });
}
</script>
<template>
    <FinanceShell
        title="Workbook imports"
        description="Stage, reconcile, and explicitly approve records before they enter the ledger."
        ><div class="workspace-notice mb-7">
            Workbook formulas and Dashboard totals are not financial sources of
            truth. Received totals and paid labels never create receipts. No
            rows are imported on upload.
        </div>
        <form class="panel finance-upload" @submit.prevent="upload">
            <h2>Upload payment tracker</h2>
            <label for="finance-workbook"
                >XLSX workbook / up to 8 MB<input
                    id="finance-workbook"
                    type="file"
                    accept=".xlsx"
                    required
                    @change="form.file = $event.target.files[0]"
            /></label>
            <p class="text-sm text-muted mt-3 mb-5">
                Projects, Billing, and Payments sheets are supported. Files stay
                private; the parsed review is encrypted. Formula-only rows are
                ignored.
            </p>
            <progress
                v-if="form.progress"
                :value="form.progress.percentage"
                max="100"
            />
            <p v-if="form.errors.file" class="field-error mb-4" role="alert">
                {{ form.errors.file }}
            </p>
            <button
                class="button button-primary button-small"
                :disabled="!form.file || form.processing"
            >
                {{
                    form.processing
                        ? "Staging workbook..."
                        : "Upload for review"
                }}
            </button>
        </form>
        <section class="panel">
            <h2>Import history</h2>
            <div
                v-for="item in imports.data"
                :key="item.id"
                class="finance-activity-row"
            >
                <div>
                    <Link :href="base + '/imports/' + item.id">{{
                        item.name
                    }}</Link><small>{{
                        new Date(item.created_at).toLocaleString()
                    }}</small>
                </div>
                <span class="finance-status">{{ label(item.status) }}</span>
            </div>
            <p v-if="!imports.data.length" class="finance-empty">
                No workbooks staged yet.
            </p>
            <Pagination :links="imports.links" /></section
    ></FinanceShell>
</template>
