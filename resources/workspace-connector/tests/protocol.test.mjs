import test from "node:test";
import assert from "node:assert/strict";
import { resolve } from "node:path";
import {
    AppServer,
    RpcError,
    HistoryUnavailableError,
    readSelectedConversations,
    sanitizeRpcMessage,
} from "../protocol.mjs";
function mock(mode, options = {}) {
    const rpc = new AppServer({
        executable: process.execPath,
        args: [resolve("tests/fixtures/workspace-app-server.mjs"), mode],
        timeout: 3000,
        ...options,
    });
    const calls = [],
        call = rpc.call.bind(rpc);
    rpc.call = (method, params, stage) => {
        calls.push({ method, includeTurns: params?.includeTurns, stage });
        return call(method, params, stage);
    };
    return { rpc, calls };
}
test("experimental pagination avoids the reproduced legacy read failure", async () => {
    const { rpc, calls } = mock("gated");
    try {
        await rpc.initialize();
        const [thread] = await rpc.list();
        await assert.rejects(
            rpc.call(
                "thread/read",
                { threadId: thread.id, includeTurns: true },
                "legacy history fallback",
            ),
            (error) => {
                assert.ok(error instanceof RpcError);
                assert.equal(error.method, "thread/read");
                assert.equal(error.code, -32600);
                assert.equal(error.stage, "legacy history fallback");
                assert.match(
                    error.message,
                    /paginated threads do not support thread\/read\(includeTurns=true\)/,
                );
                return true;
            },
        );
        calls.length = 0;
        const conversation = await rpc.conversation(thread.id);
        assert.equal(conversation.messages.length, 2);
        assert.deepEqual(
            calls.map((call) => call.method),
            ["thread/turns/list"],
        );
    } finally {
        rpc.close();
    }
});
test("disabled experimental capability reports pagination and legacy fallback stages distinctly", async () => {
    const { rpc } = mock("gated", { experimentalApi: false });
    try {
        await rpc.initialize();
        const [thread] = await rpc.list();
        await assert.rejects(rpc.conversation(thread.id), (error) => {
            assert.ok(error instanceof HistoryUnavailableError);
            assert.match(
                error.message,
                /thread\/turns\/list \[paginated turns\].*requires experimentalApi/,
            );
            assert.match(
                error.message,
                /thread\/read \[legacy history fallback\].*includeTurns=true/,
            );
            return true;
        });
    } finally {
        rpc.close();
    }
});
for (const mode of ["read-failed-pagination", "read-failed-items"])
    test("listed metadata survives a failed read using " + mode, async () => {
        const { rpc, calls } = mock(mode);
        try {
            await rpc.initialize();
            const [thread] = await rpc.list();
            await assert.rejects(
                rpc.call(
                    "thread/read",
                    { threadId: thread.id, includeTurns: false },
                    "metadata",
                ),
                (error) => {
                    assert.ok(error instanceof RpcError);
                    assert.equal(error.stage, "metadata");
                    assert.match(error.message, /Cannot read thread/);
                    assert.doesNotMatch(
                        JSON.stringify(error),
                        /synthetic-secret|SYNTHETIC_CONVERSATION_CONTENT|SYNTHETIC_ERROR_DATA|PRIVATE SECOND LINE|private\.jsonl|thread-synthetic/,
                    );
                    return true;
                },
            );
            calls.length = 0;
            const conversation = await rpc.conversation(thread.id);
            assert.equal(conversation.title, thread.name);
            assert.equal(
                conversation.created_at,
                new Date(thread.createdAt * 1000).toISOString(),
            );
            assert.equal(conversation.messages.length, 2);
            assert.ok(!calls.some((call) => call.method === "thread/read"));
            assert.doesNotMatch(
                JSON.stringify(conversation),
                /RAW_TOOL_OUTPUT|never-import/,
            );
            if (mode === "read-failed-items")
                assert.equal(conversation.messages[0].turn_id, "turn-1");
        } finally {
            rpc.close();
        }
    });
test("a failed uncached metadata read does not block legacy history", async () => {
    const { rpc, calls } = mock("legacy-summary-fails");
    try {
        await rpc.initialize();
        const conversation = await rpc.conversation("thread-synthetic");
        assert.equal(conversation.messages.length, 2);
        assert.deepEqual(
            calls
                .filter((call) => call.method === "thread/read")
                .map((call) => call.stage),
            ["metadata", "legacy history fallback"],
        );
    } finally {
        rpc.close();
    }
});
test("one missing selection does not prevent another thread reaching a sanitized preview", async () => {
    const { rpc } = mock("mixed");
    try {
        await rpc.initialize();
        const selection = await rpc.list();
        const { conversations, failures } = await readSelectedConversations(
            rpc,
            selection,
            ["Synthetic engineering answer"],
        );
        assert.equal(conversations.length, 1);
        assert.equal(failures.length, 1);
        assert.equal(failures[0].threadId, "thread-missing");
        assert.match(
            failures[0].message,
            /thread\/turns\/list \[paginated turns\].*Thread not found/,
        );
        assert.equal(conversations[0].messages[1].content, "[REDACTED]");
    } finally {
        rpc.close();
    }
});
for (const mode of ["missing", "inaccessible", "ephemeral", "empty"])
    test(
        mode +
            " history is reported without returning a fabricated conversation",
        async () => {
            const { rpc, calls } = mock(mode);
            try {
                await rpc.initialize();
                const threads = await rpc.list();
                calls.length = 0;
                const result = await readSelectedConversations(rpc, threads);
                assert.equal(result.conversations.length, 0);
                assert.equal(result.failures.length, 1);
                assert.match(result.failures[0].message, /manual JSON import/);
                if (mode === "ephemeral") assert.equal(calls.length, 0);
                if (mode === "inaccessible")
                    assert.deepEqual(
                        calls.map((call) => call.method),
                        ["thread/turns/list"],
                    );
            } finally {
                rpc.close();
            }
        },
    );
test("diagnostic messages retain useful wording while removing secrets, paths, quoted payloads and terminal escapes", () => {
    const original =
        'History unavailable for 019b5c55-1234-7123-8123-012345678901 at /home/synthetic/private.jsonl "private message" https://user:password@example.invalid/?token=secret Bearer fixture-access-token \u001b[31m CustomerName\nRAW CONVERSATION CONTENT';
    const safe = sanitizeRpcMessage(original, ["CustomerName"]);
    assert.match(safe, /History unavailable/);
    assert.doesNotMatch(
        safe,
        /019b5c55|private message|\/home|example\.invalid|fixture-access-token|CustomerName|RAW CONVERSATION|\u001b/,
    );
    assert.ok(safe.length <= 320);
});
