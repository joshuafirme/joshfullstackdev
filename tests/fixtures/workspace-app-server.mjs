import { createInterface } from "node:readline";
const mode = process.argv[2] || "legacy";
const user = {
    type: "userMessage",
    id: "user-1",
    content: [
        { type: "text", text: "Synthetic engineering question" },
        { type: "image", url: "file://never-import" },
    ],
};
const tool = {
    type: "commandExecution",
    id: "tool-1",
    aggregatedOutput: "SYNTHETIC_RAW_TOOL_OUTPUT_DO_NOT_SYNC",
};
const answer = {
    type: "agentMessage",
    id: "assistant-1",
    text: "Synthetic engineering answer",
};
const thread = {
    id: "thread-synthetic",
    name: "Synthetic protocol test",
    cwd: "C:\\Synthetic",
    createdAt: 1796119200,
    updatedAt: 1796205600,
};
let experimentalApi = false;
const turns = [
    { id: "turn-1", itemsView: "full", items: [user, tool, answer] },
];
createInterface({ input: process.stdin }).on("line", (line) => {
    const m = JSON.parse(line);
    if (m.id === undefined) return;
    let result, error;
    const failing = mode === "mixed" && m.params?.threadId === "thread-missing";
    if (m.method === "initialize") {
        experimentalApi = m.params.capabilities?.experimentalApi === true;
        result = { userAgent: "synthetic-app-server" };
    } else if (m.method === "thread/list") {
        const listed = {
            ...thread,
            ...(mode === "ephemeral" ? { ephemeral: true } : {}),
            ...(mode === "gated" ? { historyMode: "paginated" } : {}),
        };
        result = {
            data:
                mode === "mixed"
                    ? [{ ...thread, id: "thread-missing" }, listed]
                    : [listed],
            nextCursor: null,
        };
    } else if (failing || mode === "missing" || mode === "inaccessible") {
        error = {
            code: mode === "inaccessible" ? -32000 : -32600,
            message:
                mode === "inaccessible"
                    ? "Permission denied for saved history"
                    : "Thread not found: no persisted history for " +
                      m.params.threadId,
        };
    } else if (m.method === "thread/read") {
        if (
            ["read-failed-pagination", "read-failed-items"].includes(mode) ||
            (mode === "legacy-summary-fails" && !m.params.includeTurns)
        )
            error = {
                code: -32600,
                message:
                    "Cannot read thread " +
                    m.params.threadId +
                    ' at "C:\\Synthetic\\private.jsonl": "SYNTHETIC_CONVERSATION_CONTENT" API_TOKEN=synthetic-secret\nPRIVATE SECOND LINE',
                data: { content: "SYNTHETIC_ERROR_DATA" },
            };
        else if (mode === "gated" && m.params.includeTurns)
            error = {
                code: -32600,
                message:
                    "paginated threads do not support thread/read(includeTurns=true)",
            };
        else
            result = {
                thread: {
                    ...thread,
                    turns: m.params.includeTurns ? turns : [],
                },
            };
    } else if (
        m.method === "thread/turns/list" &&
        mode === "gated" &&
        !experimentalApi
    )
        error = {
            code: -32600,
            message: "thread/turns/list requires experimentalApi capability",
        };
    else if (
        m.method === "thread/turns/list" &&
        ["gated", "read-failed-pagination", "mixed"].includes(mode)
    )
        result = { data: turns, nextCursor: null };
    else if (m.method === "thread/turns/list" && mode === "empty")
        result = { data: [], nextCursor: null };
    else if (m.method === "thread/turns/list" && mode === "modern")
        result = {
            data: m.params.cursor
                ? [{ id: "turn-2", items: [answer] }]
                : [{ id: "turn-1", items: [user, tool] }],
            nextCursor: m.params.cursor ? null : "next",
        };
    else if (m.method === "thread/turns/list" && mode === "items")
        result = {
            data: [{ id: "turn-1", items: [], itemsView: "notLoaded" }],
            nextCursor: null,
        };
    else if (
        m.method === "thread/items/list" &&
        ["items", "read-failed-items"].includes(mode)
    )
        result = {
            data: (m.params.cursor ? [answer] : [user, tool]).map((item) => ({
                turnId: "turn-1",
                item,
                completedAt: 1796205600,
            })),
            nextCursor: m.params.cursor ? null : "items-next",
        };
    else error = { code: -32601, message: "Unsupported synthetic method" };
    process.stdout.write(
        JSON.stringify({ id: m.id, ...(error ? { error } : { result }) }) +
            "\n",
    );
});
