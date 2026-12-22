import test from "node:test";
import assert from "node:assert/strict";
import { resolve, join } from "node:path";
import { spawnSync } from "node:child_process";
import {
    mkdirSync,
    mkdtempSync,
    readFileSync,
    unlinkSync,
    rmdirSync,
    readdirSync,
} from "node:fs";
import { AppServer } from "../protocol.mjs";
import {
    redact,
    safeRepository,
    endpoint,
    normalizeConversation,
    incremental,
    digest,
    splitBatches,
} from "../privacy.mjs";
import { request } from "../transport.mjs";
const message = {
    turn_id: "turn-1",
    item_id: "item-1",
    role: "assistant",
    content: "Synthetic decision",
    position: 0,
    updated_at: "2026-12-01T00:00:00Z",
};
const sample = {
    thread_id: "thread-1",
    title: "Synthetic conversation",
    updated_at: "2026-12-01T00:00:00Z",
    messages: [message],
};
for (const mode of ["legacy", "modern", "items"])
    test(
        "read-only " +
            mode +
            " protocol imports only identified user/assistant text",
        async () => {
            const rpc = new AppServer({
                executable: process.execPath,
                args: [
                    resolve("tests/fixtures/workspace-app-server.mjs"),
                    mode,
                ],
                timeout: 3000,
            });
            try {
                await rpc.initialize();
                const threads = await rpc.list();
                assert.equal(threads.length, 1);
                const conversation = await rpc.conversation(threads[0].id);
                assert.equal(conversation.messages.length, 2);
                assert.deepEqual(
                    conversation.messages.map((m) => m.role),
                    ["user", "assistant"],
                );
                assert.equal(conversation.messages[0].turn_id, "turn-1");
                assert.doesNotMatch(
                    JSON.stringify(conversation),
                    /RAW_TOOL_OUTPUT|file:\/\//,
                );
            } finally {
                rpc.close();
            }
        },
    );
test("local filtering removes secrets and custom client names before approval", () => {
    const text = redact(
        "Synthetic Customer\nAPI_TOKEN=fixture-only-secret\nuser@example.invalid\n4111 1111 1111 1111\nhttps://private.example.invalid/api\nBearer fixture-token-value\nSafe note",
        ["Synthetic Customer"],
    );
    for (const term of [
        "Synthetic Customer",
        "fixture-only-secret",
        "user@example.invalid",
        "4111",
        "private.example.invalid",
        "fixture-token-value",
    ])
        assert.ok(!text.includes(term));
    assert.match(text, /Safe note/);
});
test("custom terms are literal and cannot inject regular expressions", () => {
    assert.equal(
        redact("Client [A]. keep", ["Client [A]."]),
        "[REDACTED] keep",
    );
});
test("repository credentials, queries and fragments never survive metadata collection", () => {
    assert.equal(
        safeRepository(
            "https://user:synthetic-password@example.invalid/team/repo.git?token=synthetic#secret",
        ),
        "https://example.invalid/team/repo.git",
    );
    assert.equal(
        safeRepository("git@example.invalid:team/repo.git"),
        "git@example.invalid:team/repo.git",
    );
    assert.equal(safeRepository("file:///private/repository"), null);
});
test("transport refuses remote HTTP, credentialed origins, and arbitrary paths", async () => {
    assert.throws(() => endpoint("http://remote.example.invalid"));
    assert.throws(() => endpoint("https://user:password@example.invalid"));
    assert.throws(() => endpoint("https://example.invalid/path"));
    assert.equal(endpoint("http://localhost:8000"), "http://localhost:8000");
    await assert.rejects(
        request("https://example.invalid", "/admin", {
            fetcher: () => {
                throw Error("must not fetch");
            },
        }),
    );
});
test("manual import excludes unknown fields and forbids tool roles", () => {
    const clean = normalizeConversation({
        ...sample,
        environment: "never-upload",
        messages: [{ ...message, tool_output: "never-upload" }],
    });
    assert.doesNotMatch(JSON.stringify(clean), /never-upload/);
    assert.throws(() =>
        normalizeConversation({
            ...sample,
            messages: [{ ...message, role: "tool" }],
        }),
    );
    assert.throws(() => normalizeConversation({ messages: [] }));
});
test("incremental snapshots omit unchanged items and preserve stable IDs on updates", () => {
    const checkpoint = {
        [digest([message.turn_id, message.item_id, message.role])]: digest(
            message.content,
        ),
    };
    assert.equal(incremental(sample, checkpoint).messages.length, 0);
    const update = incremental(
        {
            ...sample,
            messages: [{ ...message, content: "Reviewed updated decision" }],
        },
        checkpoint,
    );
    assert.equal(update.messages.length, 1);
    assert.equal(update.messages[0].item_id, "item-1");
});
test("batches preserve every message and respect count and byte limits", () => {
    const big = {
        ...sample,
        messages: Array.from({ length: 405 }, (_, i) => ({
            ...message,
            item_id: "item-" + i,
            position: i,
            content: "x".repeat(10000),
        })),
    };
    const batches = splitBatches(7, [big]);
    assert.equal(
        batches.flatMap((b) => b.conversations[0].messages).length,
        405,
    );
    for (const batch of batches) {
        assert.ok(Buffer.byteLength(JSON.stringify(batch)) < 1048576);
        assert.ok(batch.conversations[0].messages.length <= 200);
        assert.equal(batch.project_id, 7);
    }
});
test("interrupted HTTP uploads retry the same idempotency payload without credentials in errors", async () => {
    let count = 0;
    const bodies = [];
    const result = await request(
        "https://example.invalid",
        "/api/workspace/v1/conversations/batch",
        {
            token: "synthetic-device-token",
            body: { request_id: "synthetic-id", conversations: [sample] },
            sleep: async () => {},
            fetcher: async (url, options) => {
                bodies.push(options.body);
                assert.equal(options.redirect, "error");
                assert.equal(
                    options.headers.Authorization,
                    "Bearer synthetic-device-token",
                );
                if (++count === 1) throw Error("network interrupted");
                return new Response(
                    JSON.stringify({ data: { replayed: true } }),
                    {
                        status: 200,
                        headers: { "Content-Type": "application/json" },
                    },
                );
            },
        },
    );
    assert.equal(count, 2);
    assert.equal(bodies[0], bodies[1]);
    assert.equal(result.data.replayed, true);
});
test("rate-limit retries respect Retry-After and reject invalid credentials without echoing body", async () => {
    let count = 0;
    const waits = [];
    await request(
        "https://example.invalid",
        "/api/workspace/v1/devices/status",
        {
            sleep: async (ms) => waits.push(ms),
            fetcher: async () =>
                ++count === 1
                    ? new Response("", {
                          status: 429,
                          headers: { "Retry-After": "2" },
                      })
                    : new Response("{}", { status: 200 }),
        },
    );
    assert.deepEqual(waits, [2000]);
    await assert.rejects(
        request("https://example.invalid", "/api/workspace/v1/devices/status", {
            attempts: 1,
            fetcher: async () =>
                new Response("sensitive-server-content", { status: 401 }),
        }),
        (error) =>
            !error.message.includes("sensitive-server-content") &&
            error.message.includes("401"),
    );
});
test(
    "Windows DPAPI round-trips only connector-owned secrets without plaintext persistence",
    { skip: process.platform !== "win32" },
    () => {
        mkdirSync("tmp", { recursive: true });
        const directory = mkdtempSync(resolve("tmp/workspace-vault-test-"));
        const module = new URL("../vault.mjs", import.meta.url).href;
        const code =
            "const v=await import(" +
            JSON.stringify(module) +
            '); await v.seal("synthetic",{token:"fixture-only-token",note:"Unicode \u2603 \u65e5\u672c\u8a9e"}); const x=await v.unseal("synthetic"); if(x.token!=="fixture-only-token"||x.note!=="Unicode \u2603 \u65e5\u672c\u8a9e")process.exit(1);';
        const result = spawnSync(
            process.execPath,
            ["--input-type=module", "-e", code],
            {
                env: { ...process.env, WORKSPACE_CONNECTOR_HOME: directory },
                encoding: "utf8",
                windowsHide: true,
            },
        );
        assert.equal(result.status, 0, result.stderr);
        assert.ok(
            !readFileSync(join(directory, "synthetic.dpapi"), "utf8").includes(
                "fixture-only-token",
            ),
        );
        for (const file of readdirSync(directory))
            unlinkSync(join(directory, file));
        rmdirSync(directory);
    },
);
