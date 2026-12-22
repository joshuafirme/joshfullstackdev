<script setup>
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AdminLayout from "../../layouts/AdminLayout.vue";
import ConfirmDialog from "../../components/ConfirmDialog.vue";
import Icon from "../../components/Icon.vue";
const props = defineProps({ inquiry: Object }),
    confirm = ref(null);
const reply = computed(
    () =>
        "mailto:" +
        props.inquiry.email +
        "?subject=" +
        encodeURIComponent("Re: " + props.inquiry.subject),
);
function update(action) {
    router.patch(
        "/admin/inquiries/" + props.inquiry.id,
        { action },
        { preserveScroll: true },
    );
}
</script>
<template>
    <AdminLayout title="Inquiry"
        ><div class="admin-page-heading">
            <div>
                <h1>Contact inquiry</h1>
                <p>
                    Received {{ new Date(inquiry.created_at).toLocaleString() }}
                </p>
            </div>
            <Link
                href="/admin/inquiries"
                class="button button-outline button-small"
                >Back to inquiries</Link
            >
        </div>
        <article class="panel">
            <div class="inquiry-heading">
                <div>
                    <h2>{{ inquiry.subject }}</h2>
                    <p class="inquiry-meta">
                        {{ inquiry.name }} &lt;{{ inquiry.email }}&gt;
                    </p>
                </div>
                <span class="status-label">{{
                    inquiry.archived_at
                        ? "Archived"
                        : inquiry.read_at
                          ? "Read"
                          : "Unread"
                }}</span>
            </div>
            <div class="inquiry-message">{{ inquiry.message }}</div>
            <div class="form-actions flex-wrap">
                <button
                    class="button button-outline button-small"
                    @click="update(inquiry.read_at ? 'unread' : 'read')"
                >
                    {{ inquiry.read_at ? "Mark unread" : "Mark read" }}</button
                ><button
                    class="button button-outline button-small"
                    @click="
                        update(inquiry.archived_at ? 'unarchive' : 'archive')
                    "
                >
                    <Icon name="archive" :size="16" />{{
                        inquiry.archived_at ? "Unarchive" : "Archive"
                    }}</button
                ><button
                    class="button button-outline button-small"
                    @click="confirm.open()"
                >
                    <Icon name="trash" :size="16" />Delete</button
                ><a :href="reply" class="button button-primary button-small"
                    ><Icon name="mail" :size="16" />Reply by email</a
                >
            </div>
            <p class="admin-note">
                Reply opens your configured email application. No email is sent
                automatically.
            </p>
        </article>
        <ConfirmDialog
            ref="confirm"
            @confirm="router.delete('/admin/inquiries/' + inquiry.id)"
    /></AdminLayout>
</template>
