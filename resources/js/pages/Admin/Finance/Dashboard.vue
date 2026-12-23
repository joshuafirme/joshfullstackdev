<script setup>
import { ref } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import FinanceShell from "../../../components/finance/FinanceShell.vue";
import Filters from "../../../components/finance/Filters.vue";
import Metrics from "../../../components/finance/Metrics.vue";
import Charts from "../../../components/finance/Charts.vue";
import { base, money, label } from "../../../components/finance/format.mjs";
const props = defineProps({
    summary: Object,
    filters: Object,
    options: Object,
    recent: Array,
    quotations: Array,
});
const days = ref(props.summary.reminder_days.join(", "));
const reminderForm = useForm({ reminder_days: [] });
function saveReminders() {
    reminderForm.reminder_days = days.value
        .split(",")
        .map((value) => Number(value.trim()));
    reminderForm.put(base + "/reminders", { preserveScroll: true });
}
</script>
<template>
    <FinanceShell
        title="Financial overview"
        description="A clear view of contracts, collections, and what comes next."
        ><template #actions
            ><Link
                :href="base + '/imports'"
                class="button button-outline button-small"
                >Import Excel</Link
            ><Link
                :href="base + '/reports'"
                class="button button-outline button-small"
                >Export report</Link
            ><Link
                :href="base + '/payments/create'"
                class="button button-primary button-small"
                >Record payment</Link
            ></template
        >
        <div class="finance-quick-links">
            <Link :href="base + '/contracts/create'">+ New contract</Link
            ><Link :href="base + '/billings/create'">+ Create billing</Link
            ><Link :href="base + '/clients/create'">+ New client</Link>
        </div>
        <Filters
            :url="base"
            :filters="filters"
            :options="options"
            :search="false"
        /><Metrics :totals="summary.totals" :period="summary.period" /><Charts
            :summary="summary"
        />
        <div class="finance-chart-layout">
            <section class="panel">
                <div class="finance-panel-heading">
                    <h2>Upcoming billing</h2>
                    <span class="text-xs text-muted"
                        >Next
                        {{ Math.max(...summary.reminder_days) }} days</span
                    >
                </div>
                <div
                    v-for="bill in summary.upcoming"
                    :key="bill.id"
                    class="finance-activity-row"
                >
                    <div>
                        <Link :href="base + '/billings/' + bill.id"
                            >{{ bill.reference }} / {{ bill.description }}</Link
                        ><small
                            >{{ bill.client }} / {{ bill.due_date }} / in
                            {{ bill.days_until_due }} days ({{
                                bill.reminder_window
                            }}-day window) / {{ label(bill.status)
                            }}{{
                                bill.type === "maintenance_fee"
                                    ? " / maintenance reminder"
                                    : ""
                            }}</small
                        >
                    </div>
                    <strong>{{ money(bill.balance) }}</strong>
                </div>
                <p v-if="!summary.upcoming.length" class="finance-empty">
                    No upcoming billing in this reminder window.
                </p>
                <form
                    class="finance-reminders finance-actions"
                    @submit.prevent="saveReminders"
                >
                    <label for="finance-reminder-days"
                        >Reminder lead times in days, separated by commas<input
                            id="finance-reminder-days"
                            v-model="days"
                            inputmode="numeric" /></label
                    ><button
                        class="button button-outline button-small"
                        :disabled="reminderForm.processing"
                    >
                        Save reminder periods
                    </button>
                    <p
                        v-for="(error, key) in reminderForm.errors"
                        :key="key"
                        class="field-error"
                        role="alert"
                    >
                        {{ error }}
                    </p>
                </form>
                <p class="text-xs text-muted mt-3">
                    In-app reminders only. Maintenance reminders use entered
                    billing dates.
                </p>
            </section>
            <section class="panel">
                <h2>Overdue billing</h2>
                <div
                    v-for="bill in summary.overdue.slice(0, 10)"
                    :key="bill.id"
                    class="finance-activity-row"
                >
                    <div>
                        <Link :href="base + '/billings/' + bill.id">{{
                            bill.reference
                        }}</Link><small
                            >{{ bill.client }} / Due {{ bill.due_date }}</small
                        >
                    </div>
                    <strong class="finance-red">{{
                        money(bill.balance)
                    }}</strong>
                </div>
                <p v-if="!summary.overdue.length" class="finance-empty">
                    No overdue issued billing in this view.
                </p>
                <Link
                    :href="base + '/reports?report=overdue_billings'"
                    class="text-xs text-accent"
                    >View overdue report</Link
                >
            </section>
        </div>
        <div class="finance-chart-layout">
            <section class="panel">
                <h2>Recent receipts and opening credits</h2>
                <div
                    v-for="payment in [...summary.payments]
                        .sort((a, b) => b.id - a.id)
                        .slice(0, 8)"
                    :key="payment.id"
                    class="finance-activity-row"
                >
                    <div>
                        <Link :href="base + '/payments/' + payment.id">{{
                            payment.reference
                        }}</Link><small
                            >{{ payment.client }} / {{ payment.date }} /
                            {{ label(payment.kind) }}</small
                        >
                    </div>
                    <strong
                        :class="{ 'finance-green': payment.kind === 'receipt' }"
                        >{{ money(payment.amount) }}</strong
                    >
                </div>
                <p v-if="!summary.payments.length" class="finance-empty">
                    No receipts in this period.
                </p>
            </section>
            <section class="panel">
                <h2>Latest quotations</h2>
                <div
                    v-for="contract in quotations"
                    :key="contract.id"
                    class="finance-activity-row"
                >
                    <div>
                        <Link :href="base + '/contracts/' + contract.id">{{
                            contract.title
                        }}</Link><small
                            >{{ contract.reference }} /
                            {{ label(contract.status) }}</small
                        >
                    </div>
                    <strong>{{ money(contract.amount) }}</strong>
                </div>
                <p v-if="!quotations.length" class="finance-empty">
                    No draft or proposed quotations.
                </p>
            </section>
        </div>
        <section class="panel">
            <h2>Recent financial changes</h2>
            <div
                v-for="entry in recent"
                :key="entry.id"
                class="finance-total-row"
            >
                <span>{{ label(entry.action) }} / #{{ entry.record_id }}</span
                ><small>{{
                    new Date(entry.created_at).toLocaleString()
                }}</small>
            </div>
            <p v-if="!recent.length" class="finance-empty">
                Changes appear here after you create financial records.
            </p>
        </section></FinanceShell
    >
</template>
