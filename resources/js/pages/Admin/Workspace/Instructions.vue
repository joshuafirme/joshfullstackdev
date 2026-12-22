<script setup>
import { Link } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
</script>
<template>
    <WorkspaceShell
        title="Sync instructions"
        description="Approve conversations locally, archive them privately, and hand off reviewed context."
        ><div class="panel max-w-4xl workspace-guide">
            <h2>1. Prepare your private project</h2>
            <p>
                <Link
                    href="/admin/workspace/records/projects/create"
                    class="text-accent"
                    >Create a Dev Project</Link
                >, confirm that you may store its information, and enable
                synchronization. Add sensitive names or identifiers to its
                redaction terms.
            </p>
            <h2>2. Pair your Windows computer</h2>
            <p>
                Install Node.js 22 or newer and Codex CLI. From the repository,
                run:
            </p>
            <pre><code>node resources/workspace-connector/cli.mjs compatibility
node resources/workspace-connector/cli.mjs setup</code></pre>
            <p>
                Generate a five-minute code in
                <Link href="/admin/workspace/devices" class="text-accent"
                    >Connected Devices</Link
                >. Enter the server URL and code into setup's interactive
                prompts. Credentials are stored with Windows DPAPI for the
                current user, outside this repository.
            </p>
            <h2>3. Grant access and map a project</h2>
            <p>
                In Connected Devices, assign the project and enable its device
                grant. Configure the project ID and its local path:
            </p>
            <pre><code>node resources/workspace-connector/cli.mjs configure</code></pre>
            <h2>4. Discover and review</h2>
            <pre><code>node resources/workspace-connector/cli.mjs list
node resources/workspace-connector/cli.mjs preview
node resources/workspace-connector/cli.mjs sync</code></pre>
            <p>
                Discovery reads only supported App Server methods. Check whether
                known CLI and IDE chats are both visible. If not, use a reviewed
                manual JSON import; the connector never edits or reads
                undocumented Codex session files. Preview selects individual
                threads and approved message items. Tool output is excluded.
            </p>
            <h2>5. Continue on another device</h2>
            <p>
                Review the conversation, choose Create Handoff, enter verified
                notes, and copy the continuation prompt. On the other computer,
                pull authorized Git changes and paste the prompt into a new
                Codex session. This is a context handoff, not session
                restoration.
            </p>
            <h2>Optional automation</h2>
            <p>
                Automatic sync is disabled by default. Only explicitly approved
                thread IDs and previously approved message content are eligible.
                Changed or new content requires another interactive preview. The
                connector's schedule command prints a Windows Task Scheduler
                command; it does not install a task.
            </p>
            <pre><code>node resources/workspace-connector/cli.mjs schedule
node resources/workspace-connector/cli.mjs status
node resources/workspace-connector/cli.mjs disconnect</code></pre>
            <p class="workspace-notice">
                Secret filtering is heuristic. Review every preview for customer
                data and confidential client details. Full setup, manual import
                format, test commands, and limitations are documented in
                resources/workspace-connector/README.md.
            </p>
        </div></WorkspaceShell
    >
</template>
