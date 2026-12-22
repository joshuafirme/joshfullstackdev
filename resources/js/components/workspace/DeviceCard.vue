<script setup>
import { ref } from "vue";
import { useForm, router } from "@inertiajs/vue3";
import ConfirmDialog from "../ConfirmDialog.vue";
const props = defineProps({ device: Object, projects: Array });
const dialog = ref(null),
    action = ref("");
const form = useForm({
    name: props.device.name,
    sync_enabled: props.device.sync_enabled,
    projects: props.projects.map((p) => ({
        project_id: p.id,
        selected: props.device.projects.some((l) => l.project_id === p.id),
        sync_enabled:
            props.device.projects.find((l) => l.project_id === p.id)
                ?.sync_enabled || false,
        local_path:
            props.device.projects.find((l) => l.project_id === p.id)
                ?.local_path || "",
    })),
});
function save() {
    form.transform((data) => ({
        ...data,
        projects: data.projects
            .filter((p) => p.selected)
            .map(({ selected, ...p }) => p),
    })).put("/admin/workspace/devices/" + props.device.id, {
        preserveScroll: true,
    });
}
function ask(value) {
    action.value = value;
    dialog.value.open();
}
</script>
<template>
    <section class="panel">
        <div class="panel-title">
            <div>
                <h2>{{ device.name }}</h2>
                <p class="text-xs text-muted mt-1">
                    {{ device.os }} / Connector {{ device.connector_version }} /
                    Codex {{ device.codex_version }}
                </p>
            </div>
            <span class="workspace-status">{{
                device.sync_enabled ? "Enabled" : "Disabled"
            }}</span>
        </div>
        <dl class="workspace-facts">
            <dt>Registered</dt>
            <dd>{{ new Date(device.created_at).toLocaleString() }}</dd>
            <dt>Last heartbeat</dt>
            <dd>
                {{
                    device.last_seen_at
                        ? new Date(device.last_seen_at).toLocaleString()
                        : "Never"
                }}
            </dd>
            <dt>Last sync</dt>
            <dd>
                {{
                    device.last_synced_at
                        ? new Date(device.last_synced_at).toLocaleString()
                        : "Never"
                }}
            </dd>
            <dt>Active tokens</dt>
            <dd>{{ device.active_tokens }}</dd>
        </dl>
        <details class="mt-5">
            <summary class="text-accent cursor-pointer text-sm">
                Permissions and local project paths
            </summary>
            <form class="grid gap-5 mt-5" @submit.prevent="save">
                <label class="text-sm"
                    >Device name<input
                        v-model="form.name"
                        class="mt-2" /></label
                ><label class="flex items-center gap-3 text-sm"
                    ><input v-model="form.sync_enabled" type="checkbox" />Allow
                    this device to synchronize</label
                >
                <fieldset class="border border-line p-4">
                    <legend class="px-2 text-sm text-muted">
                        Assigned projects
                    </legend>
                    <div
                        v-for="(mapping, index) in form.projects"
                        :key="mapping.project_id"
                        class="border-b border-line py-4 last:border-0"
                    >
                        <label class="flex gap-3 items-center"
                            ><input
                                v-model="mapping.selected"
                                type="checkbox"
                            />{{ projects[index].name }}</label
                        ><template v-if="mapping.selected"
                            ><label
                                class="flex gap-3 items-center text-xs text-muted mt-3"
                                ><input
                                    v-model="mapping.sync_enabled"
                                    type="checkbox"
                                />Enable this project's device grant</label
                            ><label class="block text-xs text-muted mt-3"
                                >Local path on this device<input
                                    v-model="mapping.local_path"
                                    class="mt-2 font-mono text-xs"
                                    placeholder="C:\Projects\your-project" /></label
                        ></template>
                    </div>
                    <p v-if="!projects.length" class="text-sm text-muted">
                        Create a development project first.
                    </p>
                </fieldset>
                <p
                    v-for="(error, key) in form.errors"
                    :key="key"
                    class="field-error"
                >
                    {{ error }}
                </p>
                <button
                    class="button button-primary button-small justify-self-start"
                    :disabled="form.processing"
                >
                    Save device permissions
                </button>
            </form>
        </details>
        <div class="flex flex-wrap gap-5 mt-6 text-xs">
            <button class="text-accent" @click="ask('rotate')">
                Rotate credentials</button
            ><button class="text-red-300" @click="ask('revoke')">
                Revoke device</button
            ><a
                :href="'/admin/workspace/sync-logs?device_id=' + device.id"
                class="text-muted"
                >Sync history</a
            >
        </div>
        <ConfirmDialog
            ref="dialog"
            :title="
                action === 'rotate'
                    ? 'Rotate device credentials?'
                    : 'Revoke this device?'
            "
            message="Existing tokens stop working immediately. Rotation requires pairing this device again."
            :label="action === 'rotate' ? 'Rotate' : 'Revoke'"
            @confirm="
                router.post(
                    '/admin/workspace/devices/' + device.id + '/' + action,
                    {},
                    { preserveScroll: true },
                )
            "
        />
    </section>
</template>
