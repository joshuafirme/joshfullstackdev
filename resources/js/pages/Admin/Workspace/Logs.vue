<script setup>
import { reactive } from "vue";
import { router } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
import Pagination from "../../../components/Pagination.vue";
const props = defineProps({ runs: Object, filters: Object, devices: Array });
const filter = reactive({ status: "", device_id: "", ...props.filters });
</script>
<template>
    <WorkspaceShell
        title="Synchronization logs"
        description="Operational metadata only. Message content and credentials are never recorded here."
        ><form
            class="flex flex-wrap gap-3 mb-6"
            @submit.prevent="router.get('/admin/workspace/sync-logs', filter)"
        >
            <select
                v-model="filter.status"
                aria-label="Filter sync status"
                class="w-auto"
            >
                <option value="">All statuses</option>
                <option>completed</option>
                <option>failed</option></select
            ><select
                v-model="filter.device_id"
                aria-label="Filter device"
                class="w-auto"
            >
                <option value="">All devices</option>
                <option v-for="d in devices" :key="d.id" :value="d.id">
                    {{ d.name }}
                </option></select
            ><button class="button button-outline button-small">Filter</button>
        </form>
        <div class="panel workspace-table-wrap">
            <table class="workspace-table">
                <thead>
                    <tr>
                        <th>Run</th>
                        <th>Device</th>
                        <th>Status</th>
                        <th>Conversations / changed messages</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="run in runs.data" :key="run.id">
                        <td class="font-mono text-xs">#{{ run.id }}</td>
                        <td>{{ run.device?.name || "Removed device" }}</td>
                        <td
                            :class="
                                run.status === 'failed'
                                    ? 'text-red-300'
                                    : 'text-accent'
                            "
                        >
                            {{ run.status
                            }}<small
                                v-if="run.failure_code"
                                class="block text-xs text-muted"
                                >{{ run.failure_code }}</small
                            >
                        </td>
                        <td>
                            {{ run.conversation_count }} /
                            {{ run.message_count }}
                        </td>
                        <td class="text-xs text-muted">
                            {{ new Date(run.created_at).toLocaleString() }}
                        </td>
                    </tr>
                    <tr v-if="!runs.data.length">
                        <td colspan="5" class="workspace-empty">
                            No synchronization runs match.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="runs.links"
    /></WorkspaceShell>
</template>
