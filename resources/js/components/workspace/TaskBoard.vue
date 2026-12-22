<script setup>
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
const props = defineProps({ tasks: Array });
const busy = ref(false),
    dragged = ref(null),
    error = ref("");
const statuses = {
    backlog: "Backlog",
    in_progress: "In Progress",
    blocked: "Blocked",
    completed: "Completed",
};
const sorted = computed(() =>
    [...(props.tasks || [])].sort(
        (a, b) => a.position - b.position || a.id - b.id,
    ),
);
function update(task, status, position = task.position) {
    busy.value = true;
    error.value = "";
    router.put(
        "/admin/workspace/records/tasks/" + task.id,
        {
            title: task.title,
            project_id: task.project_id,
            details: task.details,
            status,
            priority: task.priority,
            position: Math.max(0, position),
            conversation_id: task.conversation_id,
            handoff_id: task.handoff_id,
            due_at: task.due_at?.slice(0, 10) || null,
        },
        {
            preserveScroll: true,
            onError: () =>
                (error.value =
                    "Task could not be updated. Open it to review validation."),
            onFinish: () => (busy.value = false),
        },
    );
}
function drop(status) {
    const task = props.tasks.find((t) => t.id === dragged.value);
    if (task) update(task, status);
    dragged.value = null;
}
</script>
<template>
    <p v-if="error" role="alert" class="field-error">{{ error }}</p>
    <div class="workspace-board" :aria-busy="busy">
        <section
            v-for="(label, status) in statuses"
            :key="status"
            class="workspace-lane"
            @dragover.prevent
            @drop.prevent="drop(status)"
        >
            <h3>
                {{ label }}
                <span>{{
                    tasks.filter((t) => t.status === status).length
                }}</span>
            </h3>
            <article
                v-for="task in sorted.filter((t) => t.status === status)"
                :key="task.id"
                class="workspace-task"
                draggable="true"
                @dragstart="dragged = task.id"
                @dragend="dragged = null"
            >
                <Link :href="'/admin/workspace/records/tasks/' + task.id"
                    ><strong>{{ task.title }}</strong></Link
                >
                <p class="text-xs text-muted mt-2">
                    {{ task.priority }} priority<span v-if="task.due_at">
                        / {{ task.due_at.slice(0, 10) }}</span
                    >
                </p>
                <label :for="'task-status-' + task.id" class="sr-only"
                    >Status for {{ task.title }}</label
                ><select
                    :id="'task-status-' + task.id"
                    :value="task.status"
                    class="mt-3 text-xs"
                    :disabled="busy"
                    @change="update(task, $event.target.value)"
                >
                    <option
                        v-for="(value, key) in statuses"
                        :key="key"
                        :value="key"
                    >
                        {{ value }}
                    </option>
                </select>
                <div class="flex gap-3 mt-2 text-xs">
                    <button
                        :disabled="busy || task.position === 0"
                        @click="update(task, task.status, task.position - 1)"
                    >
                        Move up</button
                    ><button
                        :disabled="busy"
                        @click="update(task, task.status, task.position + 1)"
                    >
                        Move down
                    </button>
                </div>
            </article>
            <p
                v-if="!tasks.some((t) => t.status === status)"
                class="workspace-empty text-xs"
            >
                No tasks
            </p>
        </section>
    </div>
    <p class="text-xs text-muted mt-3">
        Drag cards between statuses or use their keyboard-accessible controls.
        Status changes are explicit administrator decisions.
    </p>
</template>
