<script setup>
import { ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AdminLayout from "../../../layouts/AdminLayout.vue";
import Pagination from "../../../components/Pagination.vue";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
import Icon from "../../../components/Icon.vue";
const props = defineProps({
        resource: String,
        definition: Object,
        records: Object,
        search: String,
    }),
    searchValue = ref(props.search),
    selected = ref(null),
    confirm = ref(null);
function remove() {
    router.delete("/admin/content/" + props.resource + "/" + selected.value.id);
}
</script>
<template>
    <AdminLayout :title="definition.label"
        ><div class="admin-page-heading">
            <div>
                <h1>{{ definition.label }}</h1>
                <p>Manage the content shown on your portfolio.</p>
            </div>
            <Link
                :href="'/admin/content/' + resource + '/create'"
                class="button button-primary button-small"
                ><Icon name="plus" :size="17" />Add record</Link
            >
        </div>
        <form
            class="admin-toolbar"
            @submit.prevent="
                router.get(
                    '/admin/content/' + resource,
                    { search: searchValue },
                    { preserveState: true },
                )
            "
        >
            <div class="admin-filter-form">
                <div class="search-field">
                    <Icon name="search" :size="17" /><input
                        v-model="searchValue"
                        type="search"
                        :aria-label="'Search ' + definition.label"
                        placeholder="Search records…"
                    />
                </div>
                <button class="button button-outline button-small">
                    Search
                </button>
            </div>
        </form>
        <div v-if="records.data.length" class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Record</th>
                        <th>Order</th>
                        <th>Updated</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="record in records.data" :key="record.id">
                        <td>
                            <Link
                                :href="
                                    '/admin/content/' +
                                    resource +
                                    '/' +
                                    record.id +
                                    '/edit'
                                "
                                class="table-primary"
                                >{{ record[definition.title] }}</Link
                            ><span class="table-secondary">{{
                                record.company ||
                                record.issuer ||
                                record.degree ||
                                record.description
                            }}</span>
                        </td>
                        <td>{{ record.display_order }}</td>
                        <td>
                            {{
                                new Date(record.updated_at).toLocaleDateString()
                            }}
                        </td>
                        <td>
                            <div class="table-actions">
                                <Link
                                    :href="
                                        '/admin/content/' +
                                        resource +
                                        '/' +
                                        record.id +
                                        '/edit'
                                    "
                                    class="icon-button"
                                    aria-label="Edit record"
                                    ><Icon name="pencil" :size="16" /></Link
                                ><button
                                    class="icon-button"
                                    aria-label="Delete record"
                                    @click="
                                        selected = record;
                                        confirm.open();
                                    "
                                >
                                    <Icon name="trash" :size="16" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else class="empty-state">
            <Icon name="file" :size="30" />
            <p>No records found.</p>
            <Link
                :href="'/admin/content/' + resource + '/create'"
                class="text-link"
                >Add the first record</Link
            >
        </div>
        <Pagination :links="records.links" /><ConfirmDialog
            ref="confirm"
            @confirm="remove"
    /></AdminLayout>
</template>
