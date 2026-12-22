<script setup>
import { ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
import TaskBoard from "../../../components/workspace/TaskBoard.vue";
import Pagination from "../../../components/Pagination.vue";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
import Icon from "../../../components/Icon.vue";
const props = defineProps({
    resource: String,
    definition: Object,
    records: Object,
    filters: Object,
    options: Object,
    searchLimit: Number,
});
const search = ref(props.filters.search || ""),
    project = ref(props.filters.project_id || ""),
    status = ref(props.filters.status || ""),
    category = ref(props.filters.category || ""),
    bookmarked = ref(Boolean(Number(props.filters.pinned || 0))),
    board = ref(false),
    confirm = ref(null),
    selected = ref(null);
function filter() {
    router.get(
        "/admin/workspace/records/" + props.resource,
        {
            search: search.value,
            project_id: project.value || undefined,
            status: status.value || undefined,
            category: category.value || undefined,
            pinned: bookmarked.value ? 1 : undefined,
        },
        { preserveState: true },
    );
}
function remove(row) {
    selected.value = row;
    confirm.value.open();
}
</script>
<template>
    <WorkspaceShell
        :title="definition.label"
        description="Private engineering context, organized for your next session."
        ><template #actions
            ><Link
                :href="'/admin/workspace/records/' + resource + '/create'"
                class="button button-primary button-small"
                ><Icon name="plus" :size="16" />Create</Link
            ></template
        >
        <form
            class="flex flex-wrap items-end gap-3 mb-6"
            @submit.prevent="filter"
        >
            <div class="grow min-w-48">
                <label for="ws-search" class="sr-only"
                    >Search private records</label
                ><input
                    id="ws-search"
                    v-model="search"
                    type="search"
                    placeholder="Search names, notes, tags..."
                />
            </div>
            <select
                v-if="resource !== 'projects'"
                v-model="project"
                aria-label="Filter by development project"
                class="w-auto min-w-44"
            >
                <option value="">All projects</option>
                <option v-for="p in options.projects" :key="p.id" :value="p.id">
                    {{ p.name }}
                </option></select
            ><select
                v-if="['tasks', 'projects'].includes(resource)"
                v-model="status"
                aria-label="Filter by status"
                class="w-auto"
            >
                <option value="">All statuses</option>
                <option
                    v-for="s in resource === 'tasks'
                        ? ['backlog', 'in_progress', 'blocked', 'completed']
                        : ['active', 'paused', 'completed', 'archived']"
                    :key="s"
                >
                    {{ s }}
                </option></select
            ><template v-if="resource === 'knowledge'">
                <select
                    v-model="category"
                    aria-label="Filter knowledge category"
                    class="w-auto"
                >
                    <option value="">All categories</option>
                    <option
                        v-for="item in definition.fields.category[2]"
                        :key="item"
                        :value="item"
                    >
                        {{ item }}
                    </option>
                </select>
                <label class="flex items-center gap-2 text-sm text-muted"
                    ><input v-model="bookmarked" type="checkbox" />Bookmarked
                    only</label
                > </template
            ><button class="button button-outline button-small">Search</button
            ><button
                v-if="resource === 'tasks'"
                type="button"
                class="button button-outline button-small"
                @click="board = !board"
            >
                {{ board ? "List view" : "Kanban view" }}
            </button>
        </form>
        <p class="text-xs text-muted mb-4">
            Encrypted-content search scans up to {{ searchLimit }} recent
            matching records. Narrow by project for older content.
        </p>
        <TaskBoard v-if="resource === 'tasks' && board" :tasks="records.data" />
        <div v-else class="panel workspace-table-wrap">
            <table class="workspace-table">
                <thead>
                    <tr>
                        <th>
                            {{ resource === "projects" ? "Project" : "Title" }}
                        </th>
                        <th>Context</th>
                        <th>Updated</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in records.data" :key="row.id">
                        <td>
                            <Link
                                :href="
                                    '/admin/workspace/records/' +
                                    resource +
                                    '/' +
                                    row.id
                                "
                                class="font-semibold hover:text-accent"
                                >{{ row[definition.title] }}</Link
                            >
                            <p v-if="row.pinned" class="text-xs text-accent">
                                Bookmarked
                            </p>
                        </td>
                        <td>
                            <span class="workspace-status">{{
                                row.status || row.category || "Private handoff"
                            }}</span>
                            <p
                                v-if="row.sync_enabled !== undefined"
                                class="text-xs text-muted mt-2"
                            >
                                Sync
                                {{ row.sync_enabled ? "enabled" : "disabled" }}
                            </p>
                        </td>
                        <td class="text-xs text-muted">
                            {{ new Date(row.updated_at).toLocaleDateString() }}
                        </td>
                        <td>
                            <div class="flex gap-2 justify-end">
                                <Link
                                    :href="
                                        '/admin/workspace/records/' +
                                        resource +
                                        '/' +
                                        row.id +
                                        '/edit'
                                    "
                                    class="icon-button"
                                    :aria-label="
                                        'Edit ' + row[definition.title]
                                    "
                                    ><Icon name="pencil" :size="16" /></Link
                                ><button
                                    class="icon-button"
                                    :aria-label="
                                        'Delete ' + row[definition.title]
                                    "
                                    @click="remove(row)"
                                >
                                    <Icon name="trash" :size="16" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!records.data.length">
                        <td colspan="4" class="workspace-empty">
                            No matching records. Create your first private
                            {{ definition.label.toLowerCase() }} record.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="records.links" /><ConfirmDialog
            ref="confirm"
            title="Delete this private record?"
            message="Deleting a development project also deletes its conversations, tasks, knowledge entries, and handoffs. This action cannot be undone."
            @confirm="
                router.delete(
                    '/admin/workspace/records/' + resource + '/' + selected.id,
                )
            "
    /></WorkspaceShell>
</template>
