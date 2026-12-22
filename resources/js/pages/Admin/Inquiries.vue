<script setup>
import { reactive } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AdminLayout from "../../layouts/AdminLayout.vue";
import Pagination from "../../components/Pagination.vue";
import Icon from "../../components/Icon.vue";
const props = defineProps({ inquiries: Object, filters: Object }),
    form = reactive({
        search: props.filters.search || "",
        status: props.filters.status || "",
    });
function filter() {
    router.get("/admin/inquiries", form, { preserveState: true });
}
</script>
<template>
    <AdminLayout title="Inquiries"
        ><div class="admin-page-heading">
            <div>
                <h1>Conversations start here.</h1>
                <p>
                    {{ inquiries.total }} inquiries. Read, organize, and reply
                    by email.
                </p>
            </div>
        </div>
        <form class="admin-toolbar" @submit.prevent="filter">
            <div class="admin-filter-form">
                <div class="search-field">
                    <Icon name="search" :size="17" /><input
                        v-model="form.search"
                        type="search"
                        aria-label="Search inquiries"
                        placeholder="Search name, email or subject…"
                    />
                </div>
                <select
                    v-model="form.status"
                    aria-label="Inquiry status"
                    @change="filter"
                >
                    <option value="">Active inquiries</option>
                    <option value="unread">Unread</option>
                    <option value="read">Read</option>
                    <option value="archived">Archived</option></select
                ><button class="button button-outline button-small">
                    Search
                </button>
            </div>
        </form>
        <div v-if="inquiries.data.length" class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>From</th>
                        <th>Subject</th>
                        <th>Received</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="inquiry in inquiries.data" :key="inquiry.id">
                        <td>
                            <Link
                                :href="'/admin/inquiries/' + inquiry.id"
                                class="table-primary"
                                >{{ inquiry.name }}</Link
                            ><span class="table-secondary">{{
                                inquiry.email
                            }}</span>
                        </td>
                        <td>
                            <Link :href="'/admin/inquiries/' + inquiry.id">{{
                                inquiry.subject
                            }}</Link>
                        </td>
                        <td>
                            {{
                                new Date(
                                    inquiry.created_at,
                                ).toLocaleDateString()
                            }}
                        </td>
                        <td>
                            <span
                                class="status-label"
                                :class="{
                                    'status-published': !inquiry.read_at,
                                }"
                                >{{
                                    inquiry.archived_at
                                        ? "Archived"
                                        : inquiry.read_at
                                          ? "Read"
                                          : "Unread"
                                }}</span
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else class="empty-state">
            <Icon name="mail" :size="32" />
            <p>No inquiries match this view.</p>
        </div>
        <Pagination :links="inquiries.links"
    /></AdminLayout>
</template>
