import { spawn } from "node:child_process";
import { createInterface } from "node:readline";
export class RpcError extends Error {
    constructor(method, code) {
        super(method + " is unavailable or failed (" + code + ").");
        this.code = code;
    }
}
export class AppServer {
    constructor({
        executable = process.platform === "win32" ? "codex.exe" : "codex",
        args = ["app-server", "--listen", "stdio://"],
        timeout = 20000,
    } = {}) {
        this.child = spawn(executable, args, {
            stdio: ["pipe", "pipe", "ignore"],
            windowsHide: true,
            shell: false,
        });
        this.sequence = 0;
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
                      new RpcError(pending.method, message.error.code),
                  )
                : pending.resolve(message.result);
        });
        const fail = () => {
            for (const p of this.pending.values()) {
                clearTimeout(p.timer);
                p.reject(
                    Error(
                        "Local App Server exited; check Codex installation. No data was uploaded.",
                    ),
                );
            }
            this.pending.clear();
        };
        this.child.on("error", fail);
        this.child.on("exit", fail);
        this.child.stdin.on("error", () => {});
    }
    call(method, params = {}) {
        return new Promise((resolve, reject) => {
            const id = ++this.sequence;
            const timer = setTimeout(() => {
                this.pending.delete(id);
                reject(
                    Error(
                        "App Server request timed out. No data was uploaded.",
                    ),
                );
            }, this.timeout);
            this.pending.set(id, { resolve, reject, timer, method });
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
            capabilities: { experimentalApi: false },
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
            cursor = result.nextCursor;
            if (rows.length > 10000)
                throw Error(
                    "Too many threads; narrow the source before importing.",
                );
        } while (cursor);
        return rows;
    }
    async conversation(id) {
        let result = await this.call("thread/read", {
            threadId: id,
            includeTurns: false,
        });
        let thread = result.thread,
            turns = [];
        try {
            let cursor;
            do {
                const page = await this.call("thread/turns/list", {
                    threadId: id,
                    limit: 50,
                    itemsView: "full",
                    sortDirection: "asc",
                    ...(cursor ? { cursor } : {}),
                });
                turns.push(...page.data);
                cursor = page.nextCursor;
            } while (cursor);
        } catch (error) {
            if (
                !(error instanceof RpcError) ||
                ![-32601, -32600].includes(error.code)
            )
                throw error;
            result = await this.call("thread/read", {
                threadId: id,
                includeTurns: true,
            });
            thread = result.thread;
            turns = thread.turns;
            if (!Array.isArray(turns))
                throw Error(
                    "This Codex version cannot expose saved turns. Use explicit manual JSON import.",
                );
        }
        let position = 0;
        const messages = [];
        const stamp = (value) =>
            typeof value === "number"
                ? new Date(value * 1000).toISOString()
                : Number.isFinite(Date.parse(value))
                  ? new Date(value).toISOString()
                  : new Date().toISOString();
        for (const turn of turns) {
            let items = turn.items;
            if (!Array.isArray(items)) {
                items = [];
                let cursor;
                do {
                    const page = await this.call("thread/items/list", {
                        threadId: id,
                        turnId: turn.id,
                        limit: 100,
                        ...(cursor ? { cursor } : {}),
                    });
                    items.push(...page.data.map((row) => row.item ?? row));
                    cursor = page.nextCursor;
                } while (cursor);
            }
            for (const item of items) {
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
            p.reject(Error("App Server closed."));
        }
        this.pending.clear();
        this.reader.close();
        this.child.kill();
    }
}
