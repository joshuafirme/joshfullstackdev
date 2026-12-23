<script setup>
import { computed, ref, watch } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import FinanceShell from "../../../components/finance/FinanceShell.vue";
import Field from "../../../components/finance/Field.vue";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
import {
    base,
    label,
    get,
    set,
    edits,
} from "../../../components/finance/format.mjs";
const props = defineProps({
    import: Object,
    mapping_fields: Object,
    definitions: Object,
    options: Object,
    headers: Object,
});
const review = computed(() => props.import);
const dialog = ref(null);
const search = ref("");
const pageNumber = ref(1);
const kind = ref("all");
const rows = ref(JSON.parse(JSON.stringify(props.import.details.rows)));
const mapping = useForm({
    mapping: JSON.parse(JSON.stringify(props.import.details.mapping)),
});
const form = useForm({
    rows: [],
    acknowledge: false,
    reason: "",
    review_only: false,
});
const importedCount = computed(
    () => rows.value.filter((row) => row.imported_id).length,
);
const selectedCount = computed(
    () => rows.value.filter((row) => row.selected && !row.imported_id).length,
);
const visible = computed(() =>
    rows.value.filter(
        (row) =>
            (kind.value === "all" || row.kind === kind.value) &&
            (!search.value ||
                JSON.stringify(row.data)
                    .toLowerCase()
                    .includes(search.value.toLowerCase())),
    ),
);
watch([search, kind], () => {
    pageNumber.value = 1;
});
const pageRows = computed(() =>
    visible.value.slice((pageNumber.value - 1) * 25, pageNumber.value * 25),
);
function columns(sheet) {
    const row = props.headers[sheet]?.find(
        (row) => row.number === Number(mapping.mapping[sheet].header_row),
    );
    return row?.cells || {};
}
function mapColumns() {
    mapping.post(base + "/imports/" + review.value.id + "/map", {
        onSuccess: () => {
            rows.value = JSON.parse(JSON.stringify(props.import.details.rows));
        },
    });
}
function submit(reviewOnly = false) {
    form.rows = edits(rows.value);
    form.review_only = reviewOnly;
    form.post(base + "/imports/" + review.value.id + "/confirm", {
        preserveScroll: true,
        onSuccess: () => {
            rows.value = JSON.parse(JSON.stringify(props.import.details.rows));
            form.acknowledge = false;
        },
    });
}
</script>
<template>
    <FinanceShell
        title="Reconcile workbook"
        :description="review.details.name + ' / ' + label(review.status)"
        ><template #actions
            ><Link
                :href="base + '/imports'"
                class="button button-outline button-small"
                >Import history</Link
            ><button
                class="button button-outline button-small"
                :disabled="form.processing"
                @click="submit(true)"
            >
                {{
                    form.processing
                        ? "Saving review..."
                        : "Save review and revalidate"
                }}
            </button></template
        >
        <div class="workspace-notice mb-6">
            {{ importedCount }} records imported / {{ rows.length }} staged
            rows. Uploading and saving a review do not change financial records.
            Unselected rows stay in review. Resolve missing data from verified
            documents; no dates, approvals, receipts, or balancing payments are
            invented.
        </div>
        <details class="panel">
            <summary class="finance-section-summary">
                1. Column mapping{{
                    importedCount ? " (locked after import)" : ""
                }}
            </summary>
            <p class="text-sm text-muted my-5">
                Choose the header row and map each source column. Applying
                mapping replaces the current unimported review edits. Dashboard
                and formula-only rows are excluded.
            </p>
            <form @submit.prevent="mapColumns">
                <fieldset :disabled="!!importedCount || mapping.processing">
                    <section
                        v-for="(fields, sheet) in mapping_fields"
                        :key="sheet"
                        v-show="mapping.mapping[sheet]"
                        class="finance-mapping-sheet"
                    >
                        <template v-if="mapping.mapping[sheet]"
                            ><h3>{{ sheet }}</h3>
                            <label
                                >Header row<input
                                    v-model="mapping.mapping[sheet].header_row"
                                    type="number"
                                    min="1"
                                    max="30"
                            /></label>
                            <div
                                class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4"
                            >
                                <label v-for="field in fields" :key="field"
                                    >{{ label(field)
                                    }}<select
                                        v-model="
                                            mapping.mapping[sheet].columns[
                                                field
                                            ]
                                        "
                                    >
                                        <option value="">
                                            Unmapped / leave empty
                                        </option>
                                        <option
                                            v-for="(cell, column) in columns(
                                                sheet,
                                            )"
                                            :key="column"
                                            :value="column"
                                        >
                                            {{ column }} / {{ cell.value }}
                                        </option>
                                    </select></label
                                >
                            </div></template
                        >
                    </section>
                    <button class="button button-outline button-small mt-5">
                        {{
                            mapping.processing
                                ? "Applying..."
                                : "Apply column mapping"
                        }}
                    </button>
                </fieldset>
                <div
                    v-if="Object.keys(mapping.errors).length"
                    class="finance-error"
                    role="alert"
                >
                    <p v-for="(error, key) in mapping.errors" :key="key">
                        {{ error }}
                    </p>
                </div>
            </form>
        </details>
        <div class="finance-review-heading">
            <div>
                <span class="finance-eyebrow">2. Review and reconcile</span>
                <h2>Staged records</h2>
            </div>
            <div class="flex flex-wrap gap-3">
                <label
                    >Find row<input
                        v-model="search"
                        type="search"
                        placeholder="Reference or title" /></label
                ><label
                    >Record type<select v-model="kind">
                        <option value="all">All rows</option>
                        <option
                            v-for="item in [
                                'contracts',
                                'billings',
                                'payments',
                            ]"
                            :key="item"
                            :value="item"
                        >
                            {{ label(item) }}
                        </option>
                    </select></label
                >
            </div>
        </div>
        <details
            v-for="row in pageRows"
            :key="row.id"
            class="panel finance-review-row"
        >
            <summary>
                <span
                    ><input
                        v-model="row.selected"
                        type="checkbox"
                        :disabled="!!row.imported_id"
                        :aria-label="'Select ' + row.id + ' for import'"
                        @click.stop
                    />{{ row.data.reference || "Missing reference" }} /
                    {{ row.sheet }} row {{ row.number }}</span
                ><span
                    :class="
                        row.imported_id
                            ? 'finance-green'
                            : row.errors.length
                              ? 'finance-red'
                              : 'text-muted'
                    "
                    >{{
                        row.imported_id
                            ? "Imported #" + row.imported_id
                            : row.errors.length
                              ? row.errors.length + " validation issues"
                              : "Review required"
                    }}</span
                >
            </summary>
            <div class="mt-6">
                <ul v-if="row.warnings.length" class="finance-warning">
                    <li v-for="(warning, index) in row.warnings" :key="index">
                        {{ warning }}
                    </li>
                </ul>
                <ul
                    v-if="row.errors.length"
                    class="finance-error"
                    role="status"
                >
                    <li v-for="(error, index) in row.errors" :key="index">
                        {{ error }}
                    </li>
                </ul>
                <fieldset :disabled="!!row.imported_id || form.processing">
                    <template v-if="row.kind === 'contracts'"
                        ><div
                            class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6"
                        >
                            <label
                                >Source client name<input
                                    v-model="row.client_name"
                                    maxlength="255" /></label
                            ><label
                                >Source project name<input
                                    v-model="row.project_name"
                                    maxlength="255" /></label
                            ><label class="finance-checkbox"
                                ><input
                                    v-model="row.create_client"
                                    type="checkbox"
                                />Create this client if unmatched</label
                            ><label class="finance-checkbox"
                                ><input
                                    v-model="row.create_project"
                                    type="checkbox"
                                />Create this private workspace project if
                                unmatched (sync disabled)</label
                            >
                        </div></template
                    >
                    <div
                        v-else
                        class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6"
                    >
                        <label
                            >Link contract reference from workbook or existing
                            contract<input
                                v-model="row.contract_reference"
                                maxlength="100" /></label
                        ><label v-if="row.kind === 'payments'"
                            >Allocate to billing reference (blank keeps payment
                            unallocated)<input
                                v-model="row.billing_reference"
                                maxlength="100"
                        /></label>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <Field
                            v-for="(field, name) in definitions[row.kind]
                                .fields"
                            :key="name"
                            :prefix="row.id"
                            :name="name"
                            :field="field"
                            :options="options"
                            :contract-id="row.data.contract_id"
                            :model-value="get(row.data, name)"
                            @update:model-value="set(row.data, name, $event)"
                        />
                    </div>
                </fieldset>
                <p class="text-xs text-muted mt-5">
                    Source status: {{ row.source_status || "Not supplied"
                    }}<template v-if="row.manual_received">
                        / Manual received total:
                        {{ row.manual_received }} (reference only)</template
                    >
                </p>
            </div>
        </details>
        <p v-if="!visible.length" class="panel finance-empty">
            No staged rows match this view.
        </p>
        <div class="finance-list-footer mb-6">
            <span>{{ visible.length }} matching rows</span>
            <div class="flex gap-3">
                <button
                    class="button button-outline button-small"
                    :disabled="pageNumber <= 1"
                    @click="pageNumber--"
                >
                    Previous rows</button
                ><span
                    >Page {{ pageNumber }} /
                    {{ Math.max(1, Math.ceil(visible.length / 25)) }}</span
                ><button
                    class="button button-outline button-small"
                    :disabled="pageNumber * 25 >= visible.length"
                    @click="pageNumber++"
                >
                    Next rows
                </button>
            </div>
        </div>
        <section class="panel finance-actions">
            <span class="finance-eyebrow"
                >3. Explicit administrator confirmation</span
            >
            <h2>{{ selectedCount }} selected records</h2>
            <p class="text-sm text-muted mb-5">
                Save and revalidate your review before confirming. Selected rows
                are imported in one transaction; validation failure rolls back
                the entire selection. Already imported rows are never recreated.
                Approved contracts and issued billing must be included or
                already exist before recording allocated receipts.
            </p>
            <label for="finance-import-reason"
                >Verification / reconciliation note<textarea
                    id="finance-import-reason"
                    v-model="form.reason"
                    rows="3"
                    minlength="10"
                    maxlength="2000"
                    placeholder="Describe the source documents and discrepancies you verified."
                /></label
            ><label class="finance-checkbox my-5"
                ><input v-model="form.acknowledge" type="checkbox" />I verified
                all selected records and acknowledge the reconciliation
                warnings. These receipts represent actual payments; I authorize
                creating only the selected records.</label
            >
            <div
                v-if="Object.keys(form.errors).length"
                class="finance-error"
                role="alert"
            >
                <p v-for="(error, key) in form.errors" :key="key">
                    {{ error }}
                </p>
            </div>
            <button
                class="button button-primary"
                :disabled="
                    !selectedCount ||
                    !form.acknowledge ||
                    form.reason.trim().length < 10 ||
                    form.processing
                "
                @click="dialog.open()"
            >
                {{
                    form.processing
                        ? "Importing..."
                        : "Confirm selected records"
                }}
            </button>
        </section>
        <ConfirmDialog
            ref="dialog"
            title="Import the selected financial records?"
            message="Only explicitly selected, validated rows will be created. Receipts will affect the private ledger immediately. Missing history is not inferred."
            label="Import verified selection"
            @confirm="submit(false)"
    /></FinanceShell>
</template>
