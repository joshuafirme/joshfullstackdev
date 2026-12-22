<script setup>
import { Link } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
import Icon from "../../../components/Icon.vue";
defineProps({
    counts: Object,
    lastSync: String,
    recentRuns: Array,
    recentHandoffs: Array,
    recentConversations: Array,
    projects: Array,
});
const date = (value) =>
    value ? new Date(value).toLocaleString() : "No sync yet";
</script>
<template>
    <WorkspaceShell
        title="Development, in context."
        description="A private archive for your engineering decisions, conversations, and next steps."
        ><template #actions
            ><Link
                href="/admin/workspace/records/projects/create"
                class="button button-primary button-small"
                ><Icon name="plus" :size="16" />Create Dev Project</Link
            ></template
        >
        <div class="workspace-metrics">
            <div
                v-for="(label, key) in {
                    active_projects: 'Active projects',
                    conversations: 'Archived conversations',
                    devices: 'Enabled devices',
                    pending_tasks: 'Pending tasks',
                }"
                :key="key"
            >
                <span class="text-muted text-xs">{{ label }}</span
                ><strong>{{ counts[key] }}</strong>
            </div>
        </div>
        <div class="flex flex-wrap gap-3 my-7">
            <Link
                href="/admin/workspace/conversations"
                class="button button-outline button-small"
                >Browse conversations</Link
            ><Link
                href="/admin/workspace/records/handoffs/create"
                class="button button-outline button-small"
                >Generate handoff</Link
            ><Link
                href="/admin/workspace/devices"
                class="button button-outline button-small"
                >Register device</Link
            >
        </div>
        <div class="workspace-columns">
            <section class="panel">
                <div class="panel-title">
                    <h2>Active development</h2>
                    <Link
                        href="/admin/workspace/records/projects"
                        class="text-accent text-xs"
                        >All projects</Link
                    >
                </div>
                <Link
                    v-for="project in projects"
                    :key="project.id"
                    :href="'/admin/workspace/records/projects/' + project.id"
                    class="workspace-row"
                    ><div>
                        <strong>{{ project.name }}</strong
                        ><small
                            >{{ project.conversations_count }} conversations /
                            {{ project.tasks_count }} tasks</small
                        >
                    </div>
                    <span class="workspace-status">{{
                        project.status
                    }}</span></Link
                >
                <p v-if="!projects.length" class="workspace-empty">
                    Create a development project, then explicitly enable sync
                    and assign a device.
                </p>
            </section>
            <section class="panel">
                <div class="panel-title">
                    <h2>Latest handoffs</h2>
                    <Icon name="workflow" :size="18" />
                </div>
                <Link
                    v-for="item in recentHandoffs"
                    :key="item.id"
                    :href="'/admin/workspace/records/handoffs/' + item.id"
                    class="workspace-row"
                    ><div>
                        <strong>{{ item.title }}</strong
                        ><small>{{ date(item.created_at) }}</small>
                    </div>
                    <Icon name="chevron-right" :size="16"
                /></Link>
                <p v-if="!recentHandoffs.length" class="workspace-empty">
                    No handoffs yet. Capture reviewed notes when you are ready
                    to switch devices.
                </p>
            </section>
        </div>
        <div class="workspace-columns mt-6">
            <section class="panel">
                <div class="panel-title"><h2>Recent conversations</h2></div>
                <Link
                    v-for="item in recentConversations"
                    :key="item.id"
                    :href="'/admin/workspace/conversations/' + item.id"
                    class="workspace-row"
                    ><div>
                        <strong>{{ item.title }}</strong
                        ><small>{{ date(item.synced_at) }}</small>
                    </div></Link
                >
                <p v-if="!recentConversations.length" class="workspace-empty">
                    Approved conversations appear here after your first sync.
                </p>
            </section>
            <section class="panel">
                <div class="panel-title">
                    <h2>Synchronization</h2>
                    <Icon name="server" :size="18" />
                </div>
                <p class="text-xs text-muted mb-4">
                    Last successful sync: {{ date(lastSync) }}
                </p>
                <div
                    v-for="run in recentRuns"
                    :key="run.id"
                    class="workspace-row"
                >
                    <div>
                        <strong>{{
                            run.device?.name || "Device removed"
                        }}</strong
                        ><small>{{ date(run.created_at) }}</small>
                    </div>
                    <span
                        :class="{
                            'text-red-300': run.status === 'failed',
                            'text-accent': run.status === 'completed',
                        }"
                        >{{ run.status }}</span
                    >
                </div>
                <p v-if="!recentRuns.length" class="workspace-empty">
                    No sync runs recorded. Automatic synchronization is off by
                    default.
                </p>
            </section>
        </div>
        <p class="workspace-notice mt-6">
            Conversation archiving and project handoff preserve context. Git
            synchronizes source code; native Codex session restoration is not
            performed.
        </p></WorkspaceShell
    >
</template>
