<script setup>
import { ref } from "vue";
import { Link } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
import MarkdownView from "../../../components/workspace/MarkdownView.vue";
import TaskBoard from "../../../components/workspace/TaskBoard.vue";
const props = defineProps({
    resource: String,
    definition: Object,
    record: Object,
    context: Object,
    bodyHtml: String,
});
const copied = ref("");
async function copy() {
    try {
        await navigator.clipboard.writeText(props.record.body);
        copied.value = "Prompt copied";
    } catch {
        copied.value = "Clipboard unavailable; use the Markdown export.";
    }
}
</script>
<template>
    <WorkspaceShell
        :title="record[definition.title]"
        :description="
            resource === 'projects'
                ? 'Your private project control room.'
                : definition.label
        "
        ><template #actions
            ><Link
                :href="
                    '/admin/workspace/records/' +
                    resource +
                    '/' +
                    record.id +
                    '/edit'
                "
                class="button button-outline button-small"
                >Edit</Link
            ><template v-if="resource === 'handoffs'"
                ><button
                    class="button button-primary button-small"
                    @click="copy"
                >
                    Copy continuation prompt</button
                ><a
                    :href="
                        '/admin/workspace/records/handoffs/' +
                        record.id +
                        '/export'
                    "
                    class="button button-outline button-small"
                    >Export Markdown</a
                ></template
            ></template
        >
        <p v-if="copied" role="status" class="text-accent mb-4">{{ copied }}</p>
        <template v-if="resource === 'projects'"
            ><div class="flex flex-wrap gap-3 mb-6">
                <span class="workspace-status">{{ record.status }}</span
                ><span class="workspace-status"
                    >{{ record.priority }} priority</span
                ><span class="workspace-status"
                    >Sync
                    {{ record.sync_enabled ? "enabled" : "disabled" }}</span
                >
            </div>
            <div class="workspace-columns">
                <section class="panel">
                    <h2 class="mb-4">Project context</h2>
                    <p class="text-muted">
                        {{
                            record.details.description || "No description yet."
                        }}
                    </p>
                    <dl class="workspace-facts">
                        <dt>Repository</dt>
                        <dd class="font-mono break-all">
                            {{
                                record.details.repository_url || "Not provided"
                            }}
                        </dd>
                        <dt>Default branch</dt>
                        <dd>
                            {{
                                record.details.default_branch || "Not provided"
                            }}
                        </dd>
                        <dt>Technology stack</dt>
                        <dd>
                            {{
                                record.details.stack?.join(", ") ||
                                "Not provided"
                            }}
                        </dd>
                        <dt>Approved Git snapshot</dt>
                        <dd class="font-mono text-xs break-all">
                            {{
                                record.details.git_context?.branch ||
                                "Not collected"
                            }}<br />{{ record.details.git_context?.commit || ""
                            }}<br />{{
                                record.details.git_context?.working_tree || ""
                            }}
                        </dd>
                        <dt>Current objective</dt>
                        <dd>
                            {{ record.details.objective || "Not provided" }}
                        </dd>
                    </dl>
                    <h3 class="mt-6">Associated devices</h3>
                    <p class="text-sm text-muted">
                        {{
                            context.devices?.map((d) => d?.name).join(", ") ||
                            "No devices assigned"
                        }}
                    </p>
                </section>
                <section class="panel">
                    <h2 class="mb-4">Decisions and known issues</h2>
                    <h3 class="text-xs text-accent">Technical decisions</h3>
                    <ul class="list-disc pl-5 text-sm text-muted my-3">
                        <li
                            v-for="(item, i) in record.details.decisions"
                            :key="i"
                        >
                            {{ item }}
                        </li>
                    </ul>
                    <h3 class="text-xs text-accent mt-4">Known issues</h3>
                    <ul class="list-disc pl-5 text-sm text-muted my-3">
                        <li v-for="(item, i) in record.details.issues" :key="i">
                            {{ item }}
                        </li>
                    </ul>
                    <p
                        v-if="
                            !record.details.decisions?.length &&
                            !record.details.issues?.length
                        "
                        class="workspace-empty"
                    >
                        Capture reviewed decisions and issues through Edit.
                    </p>
                </section>
            </div>
            <section class="panel mt-6">
                <div class="panel-title">
                    <h2>Development tasks</h2>
                    <Link
                        :href="
                            '/admin/workspace/records/tasks/create?project_id=' +
                            record.id
                        "
                        class="text-accent text-sm"
                        >Add task</Link
                    >
                </div>
                <TaskBoard :tasks="context.tasks || []" />
            </section>
            <div class="workspace-columns mt-6">
                <section class="panel">
                    <div class="panel-title">
                        <h2>Conversations</h2>
                        <Link
                            :href="
                                '/admin/workspace/conversations?project_id=' +
                                record.id
                            "
                            class="text-accent text-xs"
                            >Browse all</Link
                        >
                    </div>
                    <Link
                        v-for="c in context.conversations"
                        :key="c.id"
                        :href="'/admin/workspace/conversations/' + c.id"
                        class="workspace-row"
                        ><strong>{{ c.title }}</strong
                        ><span class="text-muted text-xs"
                            >{{ c.messages_count }} messages</span
                        ></Link
                    >
                    <p
                        v-if="!context.conversations?.length"
                        class="workspace-empty"
                    >
                        No approved conversations synchronized.
                    </p>
                </section>
                <section class="panel">
                    <div class="panel-title">
                        <h2>Recent handoffs</h2>
                        <Link
                            :href="
                                '/admin/workspace/records/handoffs/create?project_id=' +
                                record.id
                            "
                            class="text-accent text-xs"
                            >Generate handoff</Link
                        >
                    </div>
                    <Link
                        v-for="h in context.handoffs"
                        :key="h.id"
                        :href="'/admin/workspace/records/handoffs/' + h.id"
                        class="workspace-row"
                        >{{ h.title }}</Link
                    >
                    <p v-if="!context.handoffs?.length" class="workspace-empty">
                        No project handoffs yet.
                    </p>
                </section>
            </div></template
        >
        <section v-if="bodyHtml" class="panel mt-6">
            <MarkdownView :html="bodyHtml" />
        </section>
        <p v-else-if="resource !== 'projects'" class="workspace-empty">
            No written notes. Edit this record to add context.
        </p>
        <p v-if="resource === 'tasks'" class="workspace-notice mt-6">
            Status: {{ record.status }} / Priority: {{ record.priority }} / Due:
            {{ record.due_at?.slice(0, 10) || "No due date"
            }}<span v-if="record.completed_at">
                / Marked completed
                {{ new Date(record.completed_at).toLocaleString() }}</span
            >
        </p></WorkspaceShell
    >
</template>
