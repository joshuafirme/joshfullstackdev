<script setup>
import { Link } from "@inertiajs/vue3";
import AdminLayout from "../../layouts/AdminLayout.vue";
import Icon from "../../components/Icon.vue";
defineProps({
    stats: Object,
    recentProjects: Array,
    activities: Array,
    analyticsConfigured: Boolean,
});
const date = (value) =>
    new Date(value).toLocaleDateString("en", {
        month: "short",
        day: "numeric",
        year: "numeric",
    });
</script>
<template>
    <AdminLayout title="Dashboard"
        ><div class="admin-page-heading">
            <div>
                <p class="admin-section-label">Your portfolio, at a glance</p>
                <h1>Content overview.</h1>
                <p>Keep your work current. Make every detail count.</p>
            </div>
            <Link
                href="/admin/projects/create"
                class="button button-primary button-small"
                ><Icon name="plus" :size="17" />New project</Link
            >
        </div>
        <div class="stats-grid">
            <div v-for="(value, label) in stats" :key="label" class="stat-cell">
                <p>{{ label }}</p>
                <strong>{{ value }}</strong>
            </div>
        </div>
        <div class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Recently updated projects</h2>
                    <Link href="/admin/projects">Manage projects</Link>
                </div>
                <Link
                    v-for="project in recentProjects"
                    :key="project.id"
                    :href="'/admin/projects/' + project.id + '/edit'"
                    class="recent-project"
                    ><div>
                        {{ project.title
                        }}<time class="block">{{
                            date(project.updated_at)
                        }}</time>
                    </div>
                    <span
                        class="status-label"
                        :class="'status-' + project.publication_status"
                        >{{ project.publication_status }}</span
                    ></Link
                >
                <p v-if="!recentProjects.length" class="admin-note">
                    No projects yet. Create your first project.
                </p>
            </div>
            <div class="panel">
                <div class="panel-title">
                    <h2>Activity log</h2>
                    <Icon name="shield" :size="18" class="text-muted" />
                </div>
                <div
                    v-for="activity in activities"
                    :key="activity.id"
                    class="activity-entry"
                >
                    {{ activity.action
                    }}<span
                        >{{ activity.subject_type }} #{{
                            activity.subject_id
                        }}
                        · {{ date(activity.created_at) }}</span
                    >
                </div>
                <p v-if="!activities.length" class="admin-note">
                    Content changes and sign-ins will be recorded here.
                </p>
            </div>
        </div>
        <p class="admin-note">
            {{
                analyticsConfigured
                    ? "Plausible tracking is configured. View visitor reports in your Plausible dashboard."
                    : "Visitor analytics are not configured. Add Plausible settings when you’re ready."
            }}
        </p></AdminLayout
    >
</template>
