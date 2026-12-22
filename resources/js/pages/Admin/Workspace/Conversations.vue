<script setup>
import { reactive } from "vue";
import { Link, router } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
import Pagination from "../../../components/Pagination.vue";
import Icon from "../../../components/Icon.vue";
const props = defineProps({
    records: Object,
    filters: Object,
    projects: Array,
    devices: Array,
});
const filter = reactive({
    search: "",
    project_id: "",
    device_id: "",
    status: "",
    tag: "",
    from: "",
    to: "",
    ...props.filters,
});
function search() {
    router.get(
        "/admin/workspace/conversations",
        Object.fromEntries(Object.entries(filter).filter(([, v]) => v !== "")),
        { preserveState: true },
    );
}
</script>
<template>
    <WorkspaceShell
        title="Conversation archive"
        description="Approved development conversations, available wherever you work."
        ><form class="panel mb-6" @submit.prevent="search">
            <div class="flex flex-wrap gap-3">
                <input
                    v-model="filter.search"
                    type="search"
                    aria-label="Search conversation titles and approved messages"
                    placeholder="Search titles and approved message content..."
                    class="grow min-w-52"
                /><button class="button button-primary button-small">
                    <Icon name="search" :size="16" />Search
                </button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
                <select v-model="filter.project_id" aria-label="Project">
                    <option value="">All projects</option>
                    <option v-for="p in projects" :key="p.id" :value="p.id">
                        {{ p.name }}
                    </option></select
                ><select v-model="filter.device_id" aria-label="Source device">
                    <option value="">All devices</option>
                    <option v-for="d in devices" :key="d.id" :value="d.id">
                        {{ d.name }}
                    </option></select
                ><select
                    v-model="filter.status"
                    aria-label="Conversation status"
                >
                    <option value="">All statuses</option>
                    <option>active</option>
                    <option>archived</option>
                </select>
            </div>
            <details class="mt-4 text-sm text-muted">
                <summary class="cursor-pointer">Date and tag filters</summary>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-3">
                    <label
                        >From<input v-model="filter.from" type="date" /></label
                    ><label>To<input v-model="filter.to" type="date" /></label
                    ><label
                        >Tag<input v-model="filter.tag" type="text"
                    /></label>
                </div>
            </details>
        </form>
        <p class="text-xs text-muted mb-4">
            Search scans up to 500 matching conversations and 3,000 recent
            messages after metadata filters. Content remains encrypted in the
            database.
        </p>
        <div class="panel p-0">
            <Link
                v-for="conversation in records.data"
                :key="conversation.id"
                :href="'/admin/workspace/conversations/' + conversation.id"
                class="workspace-conversation-link"
                ><Icon name="terminal" :size="22" />
                <div class="min-w-0 grow">
                    <h2 class="text-base font-semibold break-words">
                        {{ conversation.pinned ? "Pinned / " : ""
                        }}{{ conversation.title }}
                    </h2>
                    <p class="text-xs text-muted mt-2">
                        {{ conversation.project?.name }} /
                        {{ conversation.device?.name || "Device removed" }} /
                        {{ conversation.messages_count }} messages
                    </p>
                    <p
                        v-if="conversation.tags?.length"
                        class="text-xs text-accent mt-2"
                    >
                        {{ conversation.tags.join(" / ") }}
                    </p>
                </div>
                <div class="text-xs text-muted text-right shrink-0">
                    <span>{{ conversation.status }}</span
                    ><small class="block mt-2">{{
                        new Date(
                            conversation.source_updated_at,
                        ).toLocaleDateString()
                    }}</small>
                </div></Link
            >
            <p v-if="!records.data.length" class="workspace-empty">
                No conversations match. Pair a device and preview a selected
                conversation before synchronizing.
            </p>
        </div>
        <Pagination :links="records.links"
    /></WorkspaceShell>
</template>
