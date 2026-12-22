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
createInterface({ input: process.stdin }).on("line", (line) => {
    const m = JSON.parse(line);
    if (m.id === undefined) return;
    let result, error;
    if (m.method === "initialize")
        result = { userAgent: "synthetic-app-server" };
    else if (m.method === "thread/list")
        result = { data: m.params.cursor ? [] : [thread], nextCursor: null };
    else if (m.method === "thread/read")
        result = {
            thread: {
                ...thread,
                turns: m.params.includeTurns
                    ? [{ id: "turn-1", items: [user, tool, answer] }]
                    : [],
            },
        };
    else if (m.method === "thread/turns/list" && mode === "modern")
        result = {
            data: m.params.cursor
                ? [{ id: "turn-2", items: [answer] }]
                : [{ id: "turn-1", items: [user, tool] }],
            nextCursor: m.params.cursor ? null : "next",
        };
    else if (m.method === "thread/turns/list" && mode === "items")
        result = { data: [{ id: "turn-1" }], nextCursor: null };
    else if (m.method === "thread/items/list" && mode === "items")
        result = {
            data: m.params.cursor
                ? [{ item: answer }]
                : [{ item: user }, { item: tool }],
            nextCursor: m.params.cursor ? null : "items-next",
        };
    else error = { code: -32601, message: "Unsupported synthetic method" };
    process.stdout.write(
        JSON.stringify({ id: m.id, ...(error ? { error } : { result }) }) +
            "\n",
    );
});
