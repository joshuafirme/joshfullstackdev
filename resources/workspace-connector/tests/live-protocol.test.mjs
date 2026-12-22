import test from "node:test";
import assert from "node:assert/strict";
import { resolve } from "node:path";
import { AppServer, readSelectedConversations } from "../protocol.mjs";
import { loadConfig } from "../vault.mjs";

test(
    "opt-in installed Codex retrieves configured project history without uploads or writes",
    {
        skip: process.env.WORKSPACE_CODEX_INTEGRATION !== "1",
        timeout: 60000,
    },
    async (t) => {
        const config = await loadConfig();
        const normalize = (path) =>
            resolve(path).replaceAll("\\", "/").toLowerCase();
        const paths = Object.values(config.projects || {}).map((project) =>
            normalize(project.localPath),
        );
        assert.ok(
            paths.length > 0,
            "Configure a project before opting into the live read-only test.",
        );
        const rpc = new AppServer({
            executable:
                config.codexPath ||
                (process.platform === "win32" ? "codex.exe" : "codex"),
        });
        const methods = [],
            call = rpc.call.bind(rpc);
        rpc.call = (method, params, stage) => {
            methods.push(method);
            return call(method, params, stage);
        };
        try {
            await rpc.initialize();
            const matching = (await rpc.list()).filter(
                (thread) =>
                    thread.cwd &&
                    paths.includes(normalize(thread.cwd)) &&
                    !thread.ephemeral,
            );
            assert.ok(
                matching.length > 0,
                "No persisted threads match the explicitly configured project paths.",
            );
            const selected = matching.slice(0, 3);
            const result = await readSelectedConversations(rpc, selected);
            assert.ok(
                result.conversations.length > 0,
                "The App Server could not expose any selected saved text; use manual import if needed.",
            );
            assert.ok(
                methods.includes("thread/turns/list"),
                "History must try documented pagination first.",
            );
            assert.ok(
                methods.every((method) =>
                    [
                        "initialize",
                        "thread/list",
                        "thread/read",
                        "thread/turns/list",
                        "thread/items/list",
                    ].includes(method),
                ),
                "The live integration may only issue read-only requests.",
            );
            const messages = result.conversations.reduce(
                (count, conversation) => count + conversation.messages.length,
                0,
            );
            t.diagnostic(
                "Read-only integration: " +
                    selected.length +
                    " sampled; " +
                    result.conversations.length +
                    " retrieved; " +
                    result.failures.length +
                    " skipped; " +
                    messages +
                    " user/assistant text items. No titles, IDs, message content, credentials, or uploads are logged.",
            );
        } finally {
            rpc.close();
        }
    },
);
