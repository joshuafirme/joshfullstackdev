<script setup>
import { ref } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import FinanceShell from "../../../components/finance/FinanceShell.vue";
import Allocations from "../../../components/finance/Allocations.vue";
import Documents from "../../../components/finance/Documents.vue";
import Audit from "../../../components/finance/Audit.vue";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
import { base, money, label } from "../../../components/finance/format.mjs";
const props = defineProps({ payment: Object, options: Object, audit: Array });
const dialog = ref(null);
const allocation = useForm({
    allocations: props.payment.allocations.map((row) => ({
        billing_id: row.billing_id,
        amount: row.amount,
    })),
    reason: "",
});
const voidForm = useForm({ reason: "" });
function reconcile() {
    allocation.put(base + "/payments/" + props.payment.id + "/allocations", {
        preserveScroll: true,
    });
}
function voidPayment() {
    voidForm.post(base + "/payments/" + props.payment.id + "/void", {
        preserveScroll: true,
    });
}
</script>
<template>
    <FinanceShell
        :title="payment.reference"
        :description="label(payment.kind) + ' / ' + label(payment.status)"
        ><template #actions
            ><Link
                :href="base + '/contracts/' + payment.contract_id"
                class="button button-outline button-small"
                >View contract</Link
            ><Link
                v-if="payment.status === 'void'"
                :href="
                    base +
                    '/payments/create?contract_id=' +
                    payment.contract_id +
                    '&corrects_payment_id=' +
                    payment.id
                "
                class="button button-primary button-small"
                >Record corrected payment</Link
            ></template
        >
        <div class="finance-receipt">
            <span class="finance-eyebrow">{{
                payment.kind === "receipt"
                    ? payment.status === "void"
                        ? "Voided cash receipt"
                        : "Confirmed cash receipt"
                    : "Verified opening credit, excluded from cash"
            }}</span><strong
                :class="
                    payment.status === 'void' ? 'finance-red' : 'finance-green'
                "
                >{{ money(payment.amount) }}</strong
            >
            <p>
                {{ payment.contract.client.name }} /
                {{ payment.contract.project.name }}
            </p>
            <span
                >{{ payment.received_date }} / {{ label(payment.method) }} /
                {{ label(payment.status) }}</span
            >
        </div>
        <section class="panel">
            <h2>Receipt record</h2>
            <dl class="finance-detail-grid">
                <dt>Contract</dt>
                <dd>{{ payment.contract.reference }}</dd>
                <dt>Received date</dt>
                <dd>{{ payment.received_date }}</dd>
                <dt>Recorded by</dt>
                <dd>{{ payment.recorder?.name || "\u2014" }}</dd>
                <dt>Bank / transaction reference</dt>
                <dd>
                    {{ payment.details?.transaction_reference || "\u2014" }}
                </dd>
                <dt>Official receipt reference</dt>
                <dd>{{ payment.details?.receipt_reference || "\u2014" }}</dd>
                <dt>Notes / verification</dt>
                <dd>{{ payment.details?.notes || "\u2014" }}</dd>
                <dt>Duplicate authorization</dt>
                <dd>{{ payment.details?.duplicate_reason || "\u2014" }}</dd>
                <dt>Correction of payment</dt>
                <dd>
                    <Link
                        v-if="payment.corrects_payment_id"
                        :href="
                            base + '/payments/' + payment.corrects_payment_id
                        "
                        >#{{ payment.corrects_payment_id }}</Link
                    ><span v-else>Not a correction</span>
                </dd>
                <dt>Allocated credits</dt>
                <dd>{{ money(payment.allocated) }}</dd>
                <dt>Unallocated credits</dt>
                <dd>{{ money(payment.balance) }}</dd>
            </dl>
        </section>
        <section class="panel">
            <h2>
                {{
                    payment.status === "confirmed"
                        ? "Reconcile allocations"
                        : "Original allocations, retained for audit"
                }}
            </h2>
            <form
                v-if="payment.status === 'confirmed'"
                @submit.prevent="reconcile"
            >
                <Allocations
                    v-model="allocation.allocations"
                    :options="options"
                    :contract-id="payment.contract_id"
                /><label class="block text-sm text-muted mt-6"
                    >Reason for reconciliation<textarea
                        v-model="allocation.reason"
                        required
                        minlength="5"
                        maxlength="2000"
                        rows="3"
                    />
                </label>
                <div
                    v-if="Object.keys(allocation.errors).length"
                    class="finance-error"
                    role="alert"
                >
                    <p v-for="(error, key) in allocation.errors" :key="key">
                        {{ error }}
                    </p>
                </div>
                <button
                    class="button button-primary button-small mt-5"
                    :disabled="allocation.processing"
                >
                    {{
                        allocation.processing
                            ? "Saving..."
                            : "Save reviewed allocations"
                    }}
                </button>
            </form>
            <div
                v-else
                v-for="row in payment.allocations"
                :key="row.id"
                class="finance-total-row"
            >
                <Link :href="base + '/billings/' + row.billing_id">{{
                    row.billing?.reference
                }}</Link><span>{{ money(row.amount) }}</span>
            </div>
        </section>
        <Documents
            resource="payments"
            :id="payment.id"
            :documents="payment.documents" />
        <section
            v-if="payment.status === 'confirmed'"
            class="panel finance-actions"
        >
            <h2>Void or correct this receipt</h2>
            <p class="text-sm text-muted mb-5">
                Voiding removes this entry's financial effect. The original
                details and allocations remain. Record a linked replacement
                afterward if a correction is required.
            </p>
            <label class="block text-sm text-muted" for="finance-void-reason"
                >Reason for voiding<textarea
                    id="finance-void-reason"
                    v-model="voidForm.reason"
                    rows="3"
                    minlength="10"
                    maxlength="2000"
                />
            </label>
            <p v-if="voidForm.errors.reason" class="field-error" role="alert">
                {{ voidForm.errors.reason }}
            </p>
            <button
                class="button button-danger button-small mt-5"
                :disabled="
                    voidForm.processing || voidForm.reason.trim().length < 10
                "
                @click="dialog.open()"
            >
                Void receipt
            </button>
        </section>
        <Audit :entries="audit" /><ConfirmDialog
            ref="dialog"
            title="Void this confirmed receipt?"
            message="The financial effect will be reversed while retaining the original receipt and audit history."
            label="Confirm void"
            @confirm="voidPayment"
    /></FinanceShell>
</template>
