<script setup>
import { useForm } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
const props = defineProps({ settings: Object });
const form = useForm(props.settings);
</script>
<template>
    <WorkspaceShell
        title="Workspace settings"
        description="Keep archiving explicit and recovery predictable."
        ><form
            class="panel max-w-3xl"
            @submit.prevent="form.put('/admin/workspace/settings')"
        >
            <h2 class="mb-5">Inactive conversation archiving</h2>
            <label class="flex gap-3 items-center text-sm"
                ><input
                    v-model="form.retention_enabled"
                    type="checkbox"
                />Enable reversible automatic archiving</label
            ><label class="block mt-5 text-sm"
                >Days since last synchronization<input
                    v-model.number="form.retention_days"
                    type="number"
                    min="7"
                    max="3650"
                    class="mt-2"
            /></label>
            <p class="text-xs text-muted mt-4">
                Archiving changes the conversation status; it does not delete
                messages. Use an explicit conversation or project deletion
                action to remove content. The scheduler must run on the host for
                automatic archiving.
            </p>
            <p
                v-for="(error, key) in form.errors"
                :key="key"
                class="field-error"
            >
                {{ error }}
            </p>
            <button
                class="button button-primary button-small mt-6"
                :disabled="form.processing"
            >
                Save settings
            </button>
        </form>
        <section class="panel max-w-3xl mt-6">
            <h2>Privacy defaults</h2>
            <ul class="list-disc pl-5 text-muted text-sm mt-4 space-y-2">
                <li>
                    Project synchronization starts disabled and requires an
                    authorization acknowledgement.
                </li>
                <li>
                    Device grants and endpoint permissions are independent of
                    browser administrator access.
                </li>
                <li>
                    Conversation bodies and private notes are encrypted using
                    Laravel's application key.
                </li>
                <li>
                    Back up the database and application key separately. Losing
                    the key makes encrypted records unreadable.
                </li>
                <li>
                    No external AI summarization, remote command execution, or
                    native session restoration is enabled.
                </li>
            </ul>
        </section></WorkspaceShell
    >
</template>
