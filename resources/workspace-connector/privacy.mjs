import { createHash } from "node:crypto";
export function redact(text, terms = []) {
    let value = String(text ?? "");
    const patterns = [
        /-----BEGIN [^-]*(?:PRIVATE KEY|CERTIFICATE)-----[\s\S]*?-----END [^-]+-----/gi,
        /\b(?:Bearer\s+[A-Za-z0-9._~+\/-]+=*|sk-[A-Za-z0-9_-]{12,}|gh[pousr]_[A-Za-z0-9_]{12,})\b/gi,
        /^\s*(?:export\s+)?[A-Z][A-Z0-9_]*(?:KEY|TOKEN|SECRET|PASSWORD|CREDENTIAL|DATABASE_URL)[A-Z0-9_]*\s*[=:].*$/gim,
        /\b(?:password|passwd|api[_-]?key|access[_-]?token|secret|authorization|cvv|cvc|card[_ -]?number)\b\s*[=:]\s*[^\r\n]+/gi,
        /\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/gi,
        /\b(?:\d[ -]?){13,19}\b/g,
        /\b(?:\d{1,3}\.){3}\d{1,3}\b/g,
        /https?:\/\/[^\s<>"\)]+/gi,
        /\beyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\b/g,
    ];
    patterns.push(
        /^\s*(?:export\s+)?[A-Z_][A-Z0-9_]*\s*=\s*[^\r\n]+$/gm,
        /[\x22\x27]?(?:password|passwd|api[_-]?key|access[_-]?token|secret|authorization|cvv|cvc|card[_ -]?number)[\x22\x27]?\s*[=:]\s*[^\r\n]+/gi,
        /\+\d[\d ()-]{7,}\d/g,
    );
    for (const pattern of patterns)
        value = value.replace(pattern, "[REDACTED]");
    for (const term of terms.filter((t) => typeof t === "string" && t.trim()))
        value = value.replace(
            new RegExp(term.replace(/[.*+?^\x24{}()|[\]\\]/g, "\\$&"), "gi"),
            "[REDACTED]",
        );
    return value;
}
export const digest = (value) =>
    createHash("sha256")
        .update(typeof value === "string" ? value : JSON.stringify(value))
        .digest("hex");
export function safeRepository(value) {
    if (!value) return null;
    if (/^git@[a-z0-9.-]+:[a-z0-9_./-]+$/i.test(value)) return value;
    try {
        const url = new URL(value);
        return url.protocol === "https:"
            ? "https://" + url.host + url.pathname
            : null;
    } catch {
        return null;
    }
}
export function endpoint(value) {
    const url = new URL(value);
    if (
        url.username ||
        url.password ||
        url.search ||
        url.hash ||
        !["/", ""].includes(url.pathname)
    )
        throw Error(
            "Use an origin URL without credentials, path, query, or fragment.",
        );
    if (
        url.protocol !== "https:" &&
        !(
            url.protocol === "http:" &&
            ["localhost", "127.0.0.1", "[::1]"].includes(url.hostname)
        )
    )
        throw Error("HTTPS is required except for loopback development.");
    return url.origin;
}
export function normalizeConversation(input, terms = []) {
    if (
        !input ||
        typeof input.thread_id !== "string" ||
        !input.thread_id ||
        input.thread_id.length > 190 ||
        typeof input.title !== "string" ||
        !Array.isArray(input.messages) ||
        !Number.isFinite(Date.parse(input.updated_at))
    )
        throw Error(
            "Import must contain thread_id, title, updated_at and a messages array.",
        );
    const messages = input.messages.map((message) => {
        if (
            !["user", "assistant"].includes(message.role) ||
            typeof message.content !== "string" ||
            !message.turn_id ||
            !message.item_id ||
            String(message.turn_id).length > 190 ||
            String(message.item_id).length > 190 ||
            !Number.isSafeInteger(message.position) ||
            message.position < 0 ||
            !Number.isFinite(Date.parse(message.updated_at))
        )
            throw Error(
                "Only explicitly identified user/assistant text messages can be imported.",
            );
        const content = redact(message.content, terms);
        if (content.length > 50000)
            throw Error(
                "A message exceeds 50,000 characters. Create a smaller reviewed manual import.",
            );
        return {
            turn_id: String(message.turn_id),
            item_id: String(message.item_id),
            role: message.role,
            content,
            position: message.position,
            updated_at: new Date(message.updated_at).toISOString(),
        };
    });
    return {
        thread_id: input.thread_id,
        title:
            redact(input.title, terms).slice(0, 255) || "Untitled conversation",
        created_at: Number.isFinite(Date.parse(input.created_at))
            ? new Date(input.created_at).toISOString()
            : null,
        updated_at: new Date(input.updated_at).toISOString(),
        messages,
    };
}
export function incremental(conversation, checkpoint = {}) {
    return {
        ...conversation,
        messages: conversation.messages.filter(
            (m) =>
                checkpoint[digest([m.turn_id, m.item_id, m.role])] !==
                digest(m.content),
        ),
    };
}
export function splitBatches(projectId, conversations, gitContext) {
    const out = [];
    for (const conversation of conversations) {
        let chunk = [];
        for (const message of conversation.messages) {
            const trial = { ...conversation, messages: [...chunk, message] };
            if (
                chunk.length >= 200 ||
                Buffer.byteLength(JSON.stringify(trial)) > 850000
            ) {
                if (!chunk.length) throw Error("Message is too large.");
                out.push({
                    project_id: projectId,
                    conversations: [{ ...conversation, messages: chunk }],
                    ...(gitContext ? { git_context: gitContext } : {}),
                });
                chunk = [];
            }
            chunk.push(message);
        }
        if (chunk.length || !conversation.messages.length)
            out.push({
                project_id: projectId,
                conversations: [{ ...conversation, messages: chunk }],
                ...(gitContext ? { git_context: gitContext } : {}),
            });
    }
    return out;
}
