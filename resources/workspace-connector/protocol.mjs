import { spawn } from "node:child_process";
import { createInterface } from "node:readline";
import { redact, normalizeConversation } from "./privacy.mjs";
export function sanitizeRpcMessage(message, sensitiveValues = []) {
    if (typeof message !== "string" || !message.trim())
        return "App Server did not provide an error description.";
    const firstLine = message
        .split(/[\r\n]/, 1)[0]
        .replace(
            /\b[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\b/gi,
            "[THREAD ID]",
        )
        .replace(/\x1b(?:\[[0-?]*[ -/]*[@-~]|\][^\x07]*(?:\x07|$))/g, "");
    return redact(firstLine, sensitiveValues)
        .replace(
            /\b[A-Z0-9_]*(?:KEY|TOKEN|SECRET|PASSWORD|CREDENTIAL)[A-Z0-9_]*\s*[=:]\s*[^\r\n]+/gi,
            "[REDACTED]",
        )
        .replace(
            /"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|\x60[^\x60]*\x60/g,
            "[REDACTED]",
        )
        .replace(/(^|[\s:(])(?:[A-Z]:[\\/]|~?\/)[^\s,;]*/gi, "$1[LOCAL PATH]")
        .replace(
            /\b[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\b/gi,
            "[THREAD ID]",
        )
        .replace(
            /\b(?:ws_[a-f0-9]{32,}|[A-Za-z0-9_+/-]{48,}={0,2})\b/gi,
            "[REDACTED]",
        )
        .replace(/[\x00-\x1f\x7f-\x9f\u202a-\u202e\u2066-\u2069]/g, " ")
        .slice(0, 320);
}
export class RpcError extends Error {
    constructor(method, code, message, stage = null, sensitiveValues = []) {
        const description = sanitizeRpcMessage(message, sensitiveValues);
        super(
            method +
                (stage ? " [" + stage + "]" : "") +
                " failed (" +
                code +
                "): " +
                description,
        );
        this.name = "RpcError";
        this.method = method;
        this.code = code;
        this.stage = stage;
        this.rpcMessage = description;
        this.unsupported =
            code === -32601 ||
            (code === -32600 &&
                /unknown (?:method|variant)|unsupported|not supported|does not support|requires experimentalApi|not implemented/i.test(
                    message || "",
                ));
    }
}
export class HistoryUnavailableError extends Error {
    constructor(reason, attempts = []) {
        const explanation = {
            ephemeral:
                "This conversation is ephemeral; no persisted history is available.",
            empty: "No persisted user or assistant text is available yet.",
            inaccessible:
                "Saved history is missing, inaccessible, or unsupported by this App Server.",
        }[reason];
        super(
            explanation +
                (attempts.length
                    ? " " + attempts.map((error) => error.message).join(" | ")
                    : "") +
                " Use a reviewed manual JSON import if needed. No history was modified.",
        );
        this.name = "HistoryUnavailableError";
        this.reason = reason;
        this.attempts = attempts;
    }
}
export async function readSelectedConversations(rpc, threads, terms = []) {
    const conversations = [],
        failures = [];
    for (const thread of threads) {
        try {
            conversations.push(
                normalizeConversation(
                    await rpc.conversation(thread.id, thread),
                    terms,
                ),
            );
        } catch (error) {
            failures.push({
                threadId: /^[a-z0-9_-]{1,190}$/i.test(thread.id)
                    ? thread.id
                    : "[invalid thread identifier]",
                message:
                    error instanceof HistoryUnavailableError ||
                    error instanceof RpcError
                        ? redact(error.message, terms)
                        : sanitizeRpcMessage(error.message, terms),
            });
        }
    }
    return { conversations, failures };
}
export class AppServer {
    constructor({
        executable = process.platform === "win32" ? "codex.exe" : "codex",
        args = ["app-server", "--listen", "stdio://"],
        timeout = 20000,
        experimentalApi = true,
        redactionTerms = [],
    } = {}) {
        this.child = spawn(executable, args, {
            stdio: ["pipe", "pipe", "ignore"],
            windowsHide: true,
            shell: false,
        });
        this.sequence = 0;
        this.experimentalApi = experimentalApi;
        this.redactionTerms = redactionTerms;
        this.threadMetadata = new Map();
        this.pending = new Map();
        this.timeout = timeout;
        this.reader = createInterface({ input: this.child.stdout });
        this.reader.on("line", (line) => {
            if (Buffer.byteLength(line) > 16 * 1024 * 1024) {
                this.close();
                return;
            }
            let message;
            try {
                message = JSON.parse(line);
            } catch {
                return;
            }
            if (message.method && message.id !== undefined) {
                this.child.stdin.write(
                    JSON.stringify({
                        id: message.id,
                        error: {
                            code: -32601,
                            message:
                                "Read-only archive connector does not execute tools.",
                        },
                    }) + "\n",
                );
                return;
            }
            const pending = this.pending.get(message.id);
            if (!pending) return;
            clearTimeout(pending.timer);
            this.pending.delete(message.id);
            message.error
                ? pending.reject(
                      new RpcError(
                          pending.method,
                          message.error.code,
                          message.error.message,
                          pending.stage,
                          pending.sensitiveValues,
                      ),
                  )
                : pending.resolve(message.result);
        });
        const fail = () => {
            for (const p of this.pending.values()) {
                clearTimeout(p.timer);
                p.reject(
                    Error(
                        p.method +
                            (p.stage ? " [" + p.stage + "]" : "") +
                            ": local App Server exited; check Codex installation. No data was uploaded.",
                    ),
                );
            }
            this.pending.clear();
        };
        this.child.on("error", fail);
        this.child.on("exit", fail);
        this.child.stdin.on("error", () => {});
    }
    call(method, params = {}, stage = null) {
        return new Promise((resolve, reject) => {
            const id = ++this.sequence;
            const timer = setTimeout(() => {
                this.pending.delete(id);
                reject(
                    Error(
                        method +
                            (stage ? " [" + stage + "]" : "") +
                            " timed out. No data was uploaded.",
                    ),
                );
            }, this.timeout);
            this.pending.set(id, {
                resolve,
                reject,
                timer,
                method,
                stage,
                sensitiveValues: [
                    ...this.redactionTerms,
                    params.threadId,
                    params.turnId,
                ].filter(Boolean),
            });
            this.child.stdin.write(
                JSON.stringify({ id, method, params }) + "\n",
            );
        });
    }
    async initialize() {
        const result = await this.call("initialize", {
            clientInfo: {
                name: "josh_private_workspace",
                title: "Private Workspace Connector",
                version: "1.0.0",
            },
            capabilities: { experimentalApi: this.experimentalApi },
        });
        this.child.stdin.write(
            JSON.stringify({ method: "initialized" }) + "\n",
        );
        return result;
    }
    async list({ archived = false } = {}) {
        let cursor;
        const rows = [];
        do {
            const result = await this.call("thread/list", {
                limit: 50,
                archived,
                ...(cursor ? { cursor } : {}),
            });
            rows.push(...result.data);
            for (const thread of result.data)
                this.threadMetadata.set(thread.id, thread);
            cursor = result.nextCursor;
            if (rows.length > 10000)
                throw Error(
                    "Too many threads; narrow the source before importing.",
                );
        } while (cursor);
        return rows;
    }
    async pages(method, params, stage) {
        let cursor;
        const rows = [],
            seen = new Set();
        do {
            const page = await this.call(
                method,
                { ...params, ...(cursor ? { cursor } : {}) },
                stage,
            );
            if (!Array.isArray(page?.data))
                throw Error(
                    method +
                        " [" +
                        stage +
                        "] returned an invalid history page.",
                );
            rows.push(...page.data);
            cursor = page.nextCursor;
            if (cursor && (typeof cursor !== "string" || seen.has(cursor)))
                throw Error(
                    method +
                        " [" +
                        stage +
                        "] returned an invalid or repeated cursor.",
                );
            if (rows.length > 100000 || seen.size >= 1000)
                throw Error(
                    method +
                        " [" +
                        stage +
                        "] history exceeds the bounded local preview limit.",
                );
            seen.add(cursor);
        } while (cursor);
        return rows;
    }
    async itemTurns(id, turnId) {
        const rows = await this.pages(
            "thread/items/list",
            {
                threadId: id,
                ...(turnId ? { turnId } : {}),
                limit: 100,
                sortDirection: "asc",
            },
            "paginated items",
        );
        const turns = new Map();
        for (const row of rows) {
            const item = row.item ?? row;
            if (!["userMessage", "agentMessage"].includes(item?.type)) continue;
            const sourceTurnId = row.turnId ?? turnId;
            if (!sourceTurnId)
                throw Error(
                    "thread/items/list [paginated items] omitted a stable turn identifier. Use manual import.",
                );
            if (!turns.has(sourceTurnId))
                turns.set(sourceTurnId, { id: sourceTurnId, items: [] });
            turns.get(sourceTurnId).items.push({
                ...item,
                completedAt: row.completedAt ?? item.completedAt,
            });
        }
        return [...turns.values()];
    }
    async conversation(id, metadata = this.threadMetadata.get(id)) {
        const attempts = [];
        let thread = metadata?.id === id ? metadata : null;
        if (thread?.ephemeral) throw new HistoryUnavailableError("ephemeral");
        if (!thread) {
            try {
                thread = (
                    await this.call(
                        "thread/read",
                        { threadId: id, includeTurns: false },
                        "metadata",
                    )
                ).thread;
            } catch (error) {
                if (!(error instanceof RpcError)) throw error;
                attempts.push(error);
            }
        }
        thread = { id, ...thread };
        if (thread.ephemeral)
            throw new HistoryUnavailableError("ephemeral", attempts);
        let turns;
        try {
            turns = await this.pages(
                "thread/turns/list",
                {
                    threadId: id,
                    limit: 50,
                    itemsView: "full",
                    sortDirection: "asc",
                },
                "paginated turns",
            );
            for (const turn of turns) {
                if (
                    !Array.isArray(turn.items) ||
                    (turn.itemsView && turn.itemsView !== "full")
                )
                    turn.items = (await this.itemTurns(id, turn.id)).flatMap(
                        (entry) => entry.items,
                    );
            }
        } catch (error) {
            if (!(error instanceof RpcError)) throw error;
            attempts.push(error);
            if (!error.unsupported)
                throw new HistoryUnavailableError("inaccessible", attempts);
            try {
                turns = await this.itemTurns(id);
            } catch (itemError) {
                if (!(itemError instanceof RpcError)) throw itemError;
                attempts.push(itemError);
                if (!itemError.unsupported)
                    throw new HistoryUnavailableError("inaccessible", attempts);
                try {
                    const result = await this.call(
                        "thread/read",
                        { threadId: id, includeTurns: true },
                        "legacy history fallback",
                    );
                    if (!Array.isArray(result.thread?.turns))
                        throw Error(
                            "thread/read [legacy history fallback] did not return saved turns. Use manual import.",
                        );
                    thread = { ...thread, ...result.thread };
                    turns = result.thread.turns;
                } catch (legacyError) {
                    if (!(legacyError instanceof RpcError)) throw legacyError;
                    attempts.push(legacyError);
                    throw new HistoryUnavailableError("inaccessible", attempts);
                }
            }
        }
        if (thread.ephemeral)
            throw new HistoryUnavailableError("ephemeral", attempts);
        let position = 0;
        const messages = [];
        const stamp = (value) =>
            typeof value === "number"
                ? new Date(value * 1000).toISOString()
                : Number.isFinite(Date.parse(value))
                  ? new Date(value).toISOString()
                  : new Date().toISOString();
        for (const turn of turns) {
            for (const item of turn.items || []) {
                let role, content;
                if (item.type === "userMessage") {
                    role = "user";
                    content = (item.content || [])
                        .filter((x) => x.type === "text")
                        .map((x) => x.text)
                        .join("\n");
                } else if (item.type === "agentMessage") {
                    role = "assistant";
                    content = item.text;
                } else continue;
                if (!content) continue;
                if (!item.id || !turn.id)
                    throw Error(
                        "Stable turn/item IDs are unavailable. Use manual import.",
                    );
                messages.push({
                    turn_id: turn.id,
                    item_id: item.id,
                    role,
                    content,
                    position: position++,
                    updated_at: stamp(
                        item.completedAt ??
                            turn.completedAt ??
                            thread.updatedAt,
                    ),
                });
            }
        }
        if (!messages.length)
            throw new HistoryUnavailableError("empty", attempts);
        return {
            thread_id: thread.id,
            title:
                thread.name ||
                thread.preview?.slice(0, 255) ||
                "Untitled conversation",
            created_at: stamp(thread.createdAt),
            updated_at: stamp(thread.updatedAt),
            messages,
        };
    }
    close() {
        for (const p of this.pending.values()) {
            clearTimeout(p.timer);
            p.reject(
                Error(
                    p.method +
                        (p.stage ? " [" + p.stage + "]" : "") +
                        ": App Server closed.",
                ),
            );
        }
        this.pending.clear();
        this.reader.close();
        this.child.kill();
    }
}
