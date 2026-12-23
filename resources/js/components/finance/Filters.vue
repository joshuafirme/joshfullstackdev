<script setup>
import { useForm } from "@inertiajs/vue3";
const props = defineProps({
    filters: Object,
    options: Object,
    url: String,
    extra: Object,
    search: { type: Boolean, default: true },
    period: { type: Boolean, default: true },
    statuses: Array,
});
const form = useForm({
    search: props.filters?.search || "",
    year: props.filters?.year || "",
    from: props.filters?.from || "",
    to: props.filters?.to || "",
    client_id: props.filters?.client_id || "",
    project_id: props.filters?.project_id || "",
    contract_id: props.filters?.contract_id || "",
    status: props.filters?.status || "",
    sort: props.filters?.sort || "",
    direction: props.filters?.direction || "desc",
    ...props.extra,
});
function apply() {
    form.transform((data) =>
        Object.fromEntries(
            Object.entries(data).filter(([, v]) => v !== "" && v !== null),
        ),
    ).get(props.url, { preserveScroll: true });
}
</script>
<template>
    <form class="finance-filters finance-actions" @submit.prevent="apply">
        <label v-if="search"
            >Search<input
                v-model="form.search"
                type="search"
                placeholder="Reference, client, or project" /></label
        ><label v-if="period"
            >Year<input
                v-model="form.year"
                type="number"
                min="2000"
                max="2100"
                placeholder="Current year" /></label
        ><label
            v-for="key in ['client_id', 'project_id', 'contract_id']"
            :key="key"
            >{{ key.replace("_id", "")
            }}<select v-model="form[key]">
                <option value="">All</option>
                <option
                    v-for="item in options?.[
                        {
                            client_id: 'clients',
                            project_id: 'projects',
                            contract_id: 'contracts',
                        }[key]
                    ]"
                    :key="item.id"
                    :value="item.id"
                >
                    {{ item.name }}
                </option>
            </select></label
        ><template v-if="period"
            ><label>From<input v-model="form.from" type="date" /></label
            ><label>To<input v-model="form.to" type="date" /></label></template
        ><label v-if="statuses?.length"
            >Status<select v-model="form.status">
                <option value="">All statuses</option>
                <option
                    v-for="status in statuses"
                    :key="status"
                    :value="status"
                >
                    {{ status.replaceAll("_", " ") }}
                </option>
            </select></label
        ><label v-if="search"
            >Sort<select v-model="form.sort">
                <option value="">Default</option>
                <option
                    v-for="key in [
                        'reference',
                        'title',
                        'date',
                        'amount',
                        'balance',
                        'status',
                    ]"
                    :key="key"
                    :value="key"
                >
                    {{ key }}
                </option>
            </select></label
        ><label v-if="search"
            >Order<select v-model="form.direction">
                <option value="desc">Descending</option>
                <option value="asc">Ascending</option>
            </select></label
        ><button
            class="button button-outline button-small"
            :disabled="form.processing"
        >
            {{ form.processing ? "Applying..." : "Apply filters" }}
        </button>
        <div
            v-if="Object.keys(form.errors).length"
            class="field-error col-span-full"
            role="alert"
        >
            <p v-for="(error, key) in form.errors" :key="key">{{ error }}</p>
        </div>
    </form>
</template>
