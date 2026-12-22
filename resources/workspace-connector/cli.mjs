#!/usr/bin/env node
import { spawnSync } from "node:child_process";
import { createInterface as questions } from "node:readline/promises";
import { emitKeypressEvents } from "node:readline";
import { readFile, mkdir, stat } from "node:fs/promises";
import { resolve, basename, join } from "node:path";
import { platform, release, hostname } from "node:os";
import { fileURLToPath } from "node:url";
import { randomUUID } from "node:crypto";
import { AppServer, readSelectedConversations } from "./protocol.mjs";
import {
    redact,
    digest,
    safeRepository,
    endpoint,
    normalizeConversation,
    incremental,
    splitBatches,
} from "./privacy.mjs";
import { request } from "./transport.mjs";
import {
    loadConfig,
    saveConfig,
    seal,
    unseal,
    forget,
    root,
} from "./vault.mjs";
const VERSION = "1.0.0";
async function ask(label) {
    const rl = questions({ input: process.stdin, output: process.stdout });
    try {
        return (await rl.question(label)).trim();
    } finally {
        rl.close();
    }
}
async function secret(label) {
    if (!process.stdin.isTTY)
        throw Error(
            "Pairing requires an interactive terminal; never pass codes on the command line.",
        );
    process.stdout.write(label);
    emitKeypressEvents(process.stdin);
    process.stdin.setRawMode(true);
    process.stdin.resume();
    return new Promise((resolveSecret, reject) => {
        let value = "";
        const done = () => {
            process.stdin.removeListener("keypress", key);
            process.stdin.setRawMode(false);
            process.stdin.pause();
            process.stdout.write("\n");
        };
        const key = (character, event = {}) => {
            if (event.ctrl && event.name === "c") {
                done();
                reject(Error("Cancelled."));
            } else if (event.name === "return") {
                done();
                resolveSecret(value.trim());
            } else if (event.name === "backspace") {
                value = value.slice(0, -1);
            } else if (character && !event.ctrl && !event.meta) {
                value += character;
            }
        };
        process.stdin.on("keypress", key);
    });
}
const config = await loadConfig();
config.projects ??= {};
config.checkpoints ??= {};
const executable = () =>
    config.codexPath || (process.platform === "win32" ? "codex.exe" : "codex");
function version() {
    const r = spawnSync(executable(), ["--version"], {
        encoding: "utf8",
        windowsHide: true,
        timeout: 10000,
    });
    if (r.status !== 0)
        throw Error(
            "Codex executable is unavailable. Install Codex CLI or set its executable path using configure-binary.",
        );
    return r.stdout.trim().slice(0, 100);
}
async function auth() {
    const value = await unseal("credential");
    if (!config.origin || !value?.token)
        throw Error("Run setup to pair this Windows user first.");
    return value.token;
}
async function api(path, body, method) {
    return request(config.origin, "/api/workspace/v1/" + path, {
        token: await auth(),
        body,
        method,
    });
}
async function projectList() {
    const values = [];
    let page = 1;
    while (true) {
        const data = await api("projects?page=" + page);
        values.push(...data.data);
        if (!data.meta || page >= data.meta.last_page) break;
        page++;
    }
    return values;
}
async function pickProject() {
    const projects = Object.entries(config.projects);
    if (!projects.length)
        throw Error("Run configure to map an explicitly enabled project.");
    for (const [id, p] of projects) console.log(id + " / " + p.localPath);
    const id =
        projects.length === 1 ? projects[0][0] : await ask("Project ID: ");
    if (!config.projects[id]) throw Error("Unknown mapped project.");
    const remote = (await projectList()).find((p) => p.id === Number(id));
    if (!remote)
        throw Error("This project/device grant is disabled on the server.");
    return { id: Number(id), mapping: config.projects[id], remote };
}
async function server(fn, redactionTerms = []) {
    const rpc = new AppServer({ executable: executable(), redactionTerms });
    try {
        await rpc.initialize();
        return await fn(rpc);
    } finally {
        rpc.close();
    }
}
const samePath = (a, b) =>
    resolve(a).replaceAll("\\", "/").toLowerCase() ===
    resolve(b).replaceAll("\\", "/").toLowerCase();
function gitContext(path, terms) {
    const git = (args) => {
        const r = spawnSync("git", args, {
            cwd: path,
            encoding: "utf8",
            windowsHide: true,
            maxBuffer: 1024 * 1024,
        });
        if (r.status !== 0)
            throw Error(
                "Git metadata is unavailable for the selected project path.",
            );
        return r.stdout.trim();
    };
    const repository = safeRepository(git(["remote", "get-url", "origin"]));
    const branch = redact(git(["branch", "--show-current"]), terms);
    const [commit, commit_message] = git([
        "log",
        "-1",
        "--format=%H%n%s",
    ]).split("\n");
    return {
        repository,
        branch,
        commit,
        commit_message: redact(commit_message, terms),
        working_tree: git(["status", "--porcelain"]) ? "modified" : "clean",
    };
}
async function approvePreview(manual = false) {
    const { id, mapping, remote } = await pickProject();
    let conversations = [];
    if (manual) {
        const path = resolve(
            await ask("Path to reviewed conversation JSON export: "),
        );
        if (
            !path.toLowerCase().endsWith(".json") ||
            basename(path).toLowerCase() === "auth.json" ||
            path.replaceAll("\\", "/").split("/").includes(".codex")
        )
            throw Error(
                "Use an explicit JSON export outside Codex internal storage; auth files are forbidden.",
            );
        if ((await stat(path)).size > 16 * 1024 * 1024)
            throw Error(
                "Manual import exceeds 16 MiB. Split it into smaller reviewed exports.",
            );
        let input;
        try {
            input = JSON.parse(await readFile(path, "utf8"));
        } catch {
            throw Error("The reviewed JSON export could not be read.");
        }
        conversations = [normalizeConversation(input, remote.redaction_terms)];
    } else {
        conversations = await server(async (rpc) => {
            const all = (await rpc.list()).filter(
                (t) => t.cwd && samePath(t.cwd, mapping.localPath),
            );
            if (!all.length)
                throw Error(
                    "No threads are visible for this project through the supported App Server. CLI and IDE stores can differ. Use explicit manual JSON import.",
                );
            for (const t of all)
                console.log(
                    t.id +
                        " / " +
                        String(t.name || t.preview || "Untitled").slice(0, 120),
                );
            const ids = (
                await ask(
                    "Select exact thread IDs, separated by commas (no default selection): ",
                )
            )
                .split(",")
                .map((x) => x.trim())
                .filter(Boolean);
            if (!ids.length || ids.some((id) => !all.some((t) => t.id === id)))
                throw Error("Choose only listed thread IDs.");
            const selected = [...new Set(ids)].map((threadId) =>
                all.find((thread) => thread.id === threadId),
            );
            const { conversations: readable, failures } =
                await readSelectedConversations(
                    rpc,
                    selected,
                    remote.redaction_terms,
                );
            for (const failure of failures)
                console.warn(
                    "Skipped thread " +
                        failure.threadId +
                        ": " +
                        failure.message,
                );
            if (!readable.length)
                throw Error(
                    "None of the selected conversations have accessible saved text. Use a reviewed manual JSON import if needed. Nothing was approved or uploaded.",
                );
            console.log(
                readable.length +
                    " selected conversation(s) ready for sanitized preview; " +
                    failures.length +
                    " skipped. Skipped conversations are excluded from approval.",
            );
            return readable;
        }, remote.redaction_terms);
    }
    const checkpoint = config.checkpoints[id] || {};
    const changed = conversations
        .map((c) => incremental(c, checkpoint[c.thread_id] || {}))
        .filter((c) => c.messages.length);
    if (!changed.length) {
        console.log("No new or changed approved messages.");
        return;
    }
    let git;
    if (
        mapping.allowGit &&
        (await ask(
            "Include safe Git metadata for this preview? Type YES: ",
        )) === "YES"
    )
        git = gitContext(mapping.localPath, remote.redaction_terms);
    const batches = splitBatches(id, changed, git).map((p) => ({
        request_id: randomUUID(),
        ...p,
    }));
    if (Buffer.byteLength(JSON.stringify(batches)) > 8 * 1024 * 1024)
        throw Error(
            "Preview exceeds 8 MiB. Select fewer threads or use a smaller manual export.",
        );
    console.log(
        "\nSANITIZED PREVIEW / only these user and assistant messages will be uploaded:\n" +
            JSON.stringify(batches, null, 2),
    );
    console.log(
        "\nCheck for customer data, confidential terms, and credentials that heuristic filtering cannot recognize.",
    );
    if (
        (await ask(
            "I reviewed the exact content and am authorized to store it. Type APPROVE: ",
        )) !== "APPROVE"
    )
        throw Error("Preview was not approved; nothing uploaded.");
    await seal("approved-" + id, {
        projectId: id,
        batches,
        index: 0,
        approvedAt: new Date().toISOString(),
        digest: digest(batches),
    });
    console.log(
        "Approved snapshot saved in Windows DPAPI storage. Run sync to upload.",
    );
}
async function upload(id, automatic = false) {
    const snapshot = await unseal("approved-" + id);
    if (!snapshot) {
        if (!automatic)
            throw Error("Run preview or import and approve the content first.");
        return;
    }
    if (snapshot.digest !== digest(snapshot.batches))
        throw Error("Approved snapshot integrity check failed. Preview again.");
    if (snapshot.index >= snapshot.batches.length) {
        console.log(
            "Project " +
                id +
                ": no approved uploads pending. New content requires preview.",
        );
        return;
    }
    if (
        !automatic &&
        (await ask("Upload the previously approved snapshot? Type SYNC: ")) !==
            "SYNC"
    )
        throw Error("Upload cancelled.");
    for (let i = snapshot.index; i < snapshot.batches.length; i++) {
        const batch = snapshot.batches[i];
        await api("conversations/batch", batch);
        config.checkpoints[id] ??= {};
        for (const c of batch.conversations) {
            config.checkpoints[id][c.thread_id] ??= {};
            for (const m of c.messages)
                config.checkpoints[id][c.thread_id][
                    digest([m.turn_id, m.item_id, m.role])
                ] = digest(m.content);
        }
        config.lastSuccessfulSync = new Date().toISOString();
        await saveConfig(config);
        snapshot.index = i + 1;
        await seal("approved-" + id, snapshot);
    }
    console.log("Project " + id + ": approved synchronization completed.");
}
async function main() {
    const command = process.argv[2] || "help";
    if (command === "help") {
        console.log(
            "Private Workspace Connector 1.0\nCommands: compatibility, setup, register, configure-binary, configure, config, status, heartbeat, list, preview, import, sync, disconnect, schedule\nUse preview before sync. No authentication files or undocumented session stores are read.",
        );
        return;
    }
    if (command === "configure-binary") {
        config.codexPath = await ask(
            "Absolute path to your trusted codex.exe executable: ",
        );
        if (
            !config.codexPath.toLowerCase().endsWith(".exe") ||
            !/^([a-z]:[\\/]|\/)/i.test(config.codexPath)
        )
            throw Error("Use an absolute Codex executable path.");
        console.log(version());
        await saveConfig(config);
        return;
    }
    if (command === "compatibility") {
        console.log(version());
        const output = join(root, "protocol-schema");
        await mkdir(output, { recursive: true });
        let r = spawnSync(
            executable(),
            [
                "app-server",
                "generate-json-schema",
                "--experimental",
                "--out",
                output,
            ],
            {
                encoding: "utf8",
                windowsHide: true,
                timeout: 30000,
                maxBuffer: 1024 * 1024,
            },
        );
        if (r.status !== 0) {
            r = spawnSync(
                executable(),
                ["app-server", "generate-json-schema", "--out", output],
                {
                    encoding: "utf8",
                    windowsHide: true,
                    timeout: 30000,
                    maxBuffer: 1024 * 1024,
                },
            );
        }
        if (r.status !== 0)
            throw Error(
                "Protocol schema generation is not supported. Use explicit manual JSON import.",
            );
        let schema;
        try {
            schema = JSON.parse(
                await readFile(join(output, "ClientRequest.json"), "utf8"),
            );
        } catch {
            throw Error(
                "Cannot inspect the installed protocol schema. Use manual import.",
            );
        }
        const methods = (schema.oneOf || []).flatMap(
            (x) => x.properties?.method?.enum || [],
        );
        const supported = [
            "thread/list",
            "thread/read",
            "thread/turns/list",
            "thread/items/list",
        ].filter((x) => methods.includes(x));
        console.log(
            "Schema read methods (including experimental when available): " +
                supported.join(", "),
        );
        console.log(
            "The read-only connector opts into experimentalApi for paginated history, with legacy fallback for older servers.",
        );
        console.log(
            "Visibility is not inferred from storage paths. Run list and compare known CLI and IDE threads locally.",
        );
        if (process.argv.includes("--integration")) {
            if (
                (await ask(
                    "Opt in to read local thread titles from the actual App Server? Type READ LOCAL THREAD TITLES: ",
                )) !== "READ LOCAL THREAD TITLES"
            )
                throw Error("Integration check cancelled.");
            await server(async (rpc) => {
                const threads = await rpc.list();
                console.log("Visible threads: " + threads.length);
                console.log(
                    "Observed sources: " +
                        [
                            ...new Set(
                                threads.map((t) =>
                                    typeof t.source === "string"
                                        ? t.source
                                        : JSON.stringify(t.source),
                                ),
                            ),
                        ].join(", "),
                );
            });
        }
        return;
    }
    if (command === "setup" || command === "register") {
        const origin = endpoint(
            await ask(
                "Workspace server origin (https://your-domain.example): ",
            ),
        );
        const name = (await ask("Device name: ")) || hostname();
        const pairing_code = await secret("Single-use pairing code (hidden): ");
        const codexVersion = version();
        const result = await request(
            origin,
            "/api/workspace/v1/devices/register",
            {
                body: {
                    pairing_code,
                    name,
                    os: platform() + " " + release(),
                    connector_version: VERSION,
                    codex_version: codexVersion,
                },
                attempts: 1,
            },
        );
        await seal("credential", { token: result.data.token });
        config.origin = origin;
        config.deviceId = result.data.device.id;
        config.lastSuccessfulSync = null;
        await saveConfig(config);
        console.log(
            "Paired. Assign this device to projects in the admin workspace, then run configure.",
        );
        return;
    }
    if (command === "config") {
        console.log(
            JSON.stringify(
                {
                    origin: config.origin,
                    deviceId: config.deviceId,
                    codexPath: config.codexPath,
                    projects: config.projects,
                    lastSuccessfulSync: config.lastSuccessfulSync,
                },
                null,
                2,
            ),
        );
        return;
    }
    if (command === "configure") {
        const projects = await projectList();
        for (const p of projects) console.log(p.id + " / " + p.name);
        const id = await ask("Project ID: ");
        if (!projects.some((p) => p.id === Number(id)))
            throw Error(
                "Select an enabled server project assigned to this device.",
            );
        const localPath = resolve(await ask("Absolute local project folder: "));
        const allowGit =
            (await ask(
                "Allow collecting safe Git metadata after per-preview approval? Type YES: ",
            )) === "YES";
        const automatic =
            (await ask(
                "Allow scheduled retry of already reviewed uploads for this project? Default OFF. Type YES to enable: ",
            )) === "YES";
        config.projects[id] = { localPath, allowGit, automatic };
        await saveConfig(config);
        await api("devices/heartbeat", {
            connector_version: VERSION,
            codex_version: version(),
            project_paths: [{ project_id: Number(id), local_path: localPath }],
        });
        console.log(
            "Project mapped. New or changed content still requires explicit preview approval.",
        );
        return;
    }
    if (command === "status") {
        const response = await api("devices/status");
        console.log(
            JSON.stringify(
                {
                    device: response.data,
                    lastSuccessfulSync: config.lastSuccessfulSync,
                    mappedProjects: Object.keys(config.projects),
                },
                null,
                2,
            ),
        );
        return;
    }
    if (command === "heartbeat") {
        await api("devices/heartbeat", {
            connector_version: VERSION,
            codex_version: version(),
        });
        console.log("Heartbeat sent.");
        return;
    }
    if (command === "list") {
        await server(async (rpc) => {
            const rows = await rpc.list();
            for (const t of rows)
                console.log(
                    t.id +
                        " / " +
                        String(t.name || t.preview || "Untitled").slice(
                            0,
                            160,
                        ) +
                        " / " +
                        (t.cwd || "path unavailable"),
                );
            console.log(
                rows.length +
                    " threads visible. Missing IDE/CLI conversations must use explicit manual import.",
            );
        });
        return;
    }
    if (command === "preview" || command === "import") {
        await approvePreview(command === "import");
        return;
    }
    if (command === "sync") {
        if (process.argv.includes("--automatic")) {
            for (const [id, p] of Object.entries(config.projects)) {
                if (p.automatic) await upload(id, true);
            }
            return;
        }
        const { id } = await pickProject();
        await upload(id);
        return;
    }
    if (command === "schedule") {
        const cli = fileURLToPath(import.meta.url);
        const quote = (value) => "'" + value.replaceAll("'", "''") + "'";
        console.log(
            "Automatic sync is OFF unless enabled per project. The following PowerShell configuration is printed only; it is not executed. Run as the same Windows user who paired the connector.",
        );
        console.log(
            "$action = New-ScheduledTaskAction -Execute " +
                quote(process.execPath) +
                " -Argument " +
                quote('"' + cli + '" sync --automatic'),
        );
        console.log(
            "$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 15)",
        );
        console.log(
            "Register-ScheduledTask -TaskName " +
                quote("JoshWorkspaceApprovedSync") +
                " -Action $action -Trigger $trigger -Description " +
                quote("Retry only previously approved workspace uploads."),
        );
        return;
    }
    if (command === "disconnect") {
        await api("devices/disconnect", {});
        await forget("credential");
        for (const id of Object.keys(config.projects))
            await forget("approved-" + id);
        config.projects = {};
        config.checkpoints = {};
        config.deviceId = null;
        await saveConfig(config);
        console.log(
            "Current device token revoked and local approved snapshots removed.",
        );
        return;
    }
    throw Error("Unknown connector command. Run help.");
}
main().catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
});
