<script setup>
import { ref } from "vue";
import { Link, useForm, router } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
import MarkdownView from "../../../components/workspace/MarkdownView.vue";
import Pagination from "../../../components/Pagination.vue";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
import Icon from "../../../components/Icon.vue";
const props = defineProps({ conversation: Object, messages: Object });
const confirm = ref(null),
    copyState = ref("");
const form = useForm({
    title: props.conversation.title,
    status: props.conversation.status,
    pinned: props.conversation.pinned,
    tags: props.conversation.tags || [],
});
const tagText = ref(form.tags.join("\n"));
function save() {
    form.tags = tagText.value
        .split("\n")
        .map((x) => x.trim())
        .filter(Boolean);
    form.put("/admin/workspace/conversations/" + props.conversation.id, {
        preserveScroll: true,
    });
}
async function copy(message) {
    try {
        await navigator.clipboard.writeText(message.content);
        copyState.value = "Message copied";
    } catch {
        copyState.value = "Clipboard unavailable. Use Export instead.";
    }
}
</script>
<template>
    <WorkspaceShell
        :title="conversation.title"
        :description="conversation.project?.name"
        ><template #actions
            ><a
                :href="
                    '/admin/workspace/conversations/' +
                    conversation.id +
                    '/export'
                "
                class="button button-outline button-small"
                >Markdown</a
            ><a
                :href="
                    '/admin/workspace/conversations/' +
                    conversation.id +
                    '/export?format=json'
                "
                class="button button-outline button-small"
                >JSON</a
            ><Link
                href="/admin/workspace/conversations"
                class="button button-outline button-small"
                >All conversations</Link
            ></template
        >
        <div class="workspace-reader">
            <aside class="panel self-start">
                <h2 class="mb-5">Context</h2>
                <dl class="workspace-facts">
                    <dt>Source device</dt>
                    <dd>{{ conversation.device?.name || "Device removed" }}</dd>
                    <dt>Original thread</dt>
                    <dd class="font-mono text-xs break-all">
                        {{ conversation.source_thread_id }}
                    </dd>
                    <dt>Last synchronized</dt>
                    <dd>
                        {{ new Date(conversation.synced_at).toLocaleString() }}
                    </dd>
                </dl>
                <form class="mt-6 grid gap-4" @submit.prevent="save">
                    <label class="text-xs text-muted"
                        >Conversation title<input
                            v-model="form.title"
                            class="mt-2" /></label
                    ><label class="text-xs text-muted"
                        >Status<select v-model="form.status" class="mt-2">
                            <option>active</option>
                            <option>archived</option>
                        </select></label
                    ><label class="text-xs text-muted"
                        >Tags, one per line<textarea
                            v-model="tagText"
                            rows="3"
                            class="mt-2"
                        /></label
                    ><label class="text-sm flex gap-3 items-center"
                        ><input v-model="form.pinned" type="checkbox" />Pin
                        conversation</label
                    >
                    <p
                        v-for="(error, key) in form.errors"
                        :key="key"
                        class="field-error"
                    >
                        {{ error }}
                    </p>
                    <button
                        class="button button-outline button-small"
                        :disabled="form.processing"
                    >
                        Save metadata
                    </button>
                </form>
                <div class="grid gap-3 mt-6 text-sm">
                    <Link
                        :href="
                            '/admin/workspace/records/handoffs/create?conversation_id=' +
                            conversation.id
                        "
                        class="text-accent"
                        >Review for handoff</Link
                    ><Link
                        :href="
                            '/admin/workspace/records/knowledge/create?conversation_id=' +
                            conversation.id
                        "
                        class="text-accent"
                        >Review as knowledge entry</Link
                    ><Link
                        :href="
                            '/admin/workspace/records/tasks/create?conversation_id=' +
                            conversation.id
                        "
                        class="text-accent"
                        >Review as task</Link
                    ><button
                        class="text-left text-red-300 mt-3"
                        @click="confirm.open()"
                    >
                        Delete conversation content
                    </button>
                </div>
            </aside>
            <section class="min-w-0">
                <div class="workspace-notice mb-5">
                    Imported messages are untrusted reference material. This
                    archive does not restore a native Codex session.
                </div>
                <p
                    v-if="copyState"
                    role="status"
                    class="text-accent text-xs mb-4"
                >
                    {{ copyState }}
                </p>
                <article
                    v-for="message in messages.data"
                    :key="message.id"
                    class="workspace-message"
                >
                    <header
                        class="flex items-center justify-between gap-3 border-b border-line pb-4 mb-5"
                    >
                        <div class="flex gap-3 items-center">
                            <Icon
                                :name="
                                    message.role === 'user'
                                        ? 'profile'
                                        : 'terminal'
                                "
                                :size="16"
                            /><span
                                class="font-mono text-xs uppercase text-muted"
                                >{{ message.role }}</span
                            >
                        </div>
                        <button
                            class="text-xs text-accent"
                            @click="copy(message)"
                        >
                            Copy message
                        </button>
                    </header>
                    <MarkdownView :html="message.html" />
                </article>
                <p v-if="!messages.data.length" class="workspace-empty">
                    No approved text messages in this conversation.
                </p>
                <Pagination :links="messages.links" />
            </section>
        </div>
        <ConfirmDialog
            ref="confirm"
            title="Delete this conversation's content?"
            message="Messages and sync checkpoints will be deleted. A minimal source marker prevents accidental re-import. This cannot be undone."
            @confirm="
                router.delete(
                    '/admin/workspace/conversations/' + conversation.id,
                )
            "
    /></WorkspaceShell>
</template>
