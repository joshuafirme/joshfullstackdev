import { setTimeout as delay } from "node:timers/promises";
import { endpoint } from "./privacy.mjs";
export async function request(
    origin,
    path,
    {
        token,
        body,
        method = body ? "POST" : "GET",
        attempts = 3,
        fetcher = fetch,
        sleep = delay,
    } = {},
) {
    const base = endpoint(origin);
    if (!path.startsWith("/api/workspace/v1/"))
        throw Error("Connector is restricted to the workspace API.");
    const encoded = body === undefined ? undefined : JSON.stringify(body);
    if (encoded && Buffer.byteLength(encoded) > 1048576)
        throw Error(
            "Approved payload exceeds the API limit. Preview smaller batches.",
        );
    for (let attempt = 0; attempt < attempts; attempt++) {
        let response;
        try {
            response = await fetcher(base + path, {
                method,
                body: encoded,
                redirect: "error",
                signal: AbortSignal.timeout(30000),
                headers: {
                    Accept: "application/json",
                    ...(encoded ? { "Content-Type": "application/json" } : {}),
                    ...(token ? { Authorization: "Bearer " + token } : {}),
                },
            });
        } catch {
            if (attempt + 1 < attempts) {
                await sleep(1000 * 2 ** attempt);
                continue;
            }
            throw Error(
                "Workspace connection failed. Approved upload state is retained for retry.",
            );
        }
        if (
            (response.status >= 500 || response.status === 429) &&
            attempt + 1 < attempts
        ) {
            const retry = Math.min(
                60,
                Number(response.headers.get("Retry-After")) || 2 ** attempt,
            );
            await sleep(retry * 1000);
            continue;
        }
        if (!response.ok)
            throw Error(
                "Workspace API rejected the request (HTTP " +
                    response.status +
                    "). Check pairing, project grants, payload validation, and sync logs.",
            );
        try {
            return await response.json();
        } catch {
            throw Error("Workspace API returned an invalid response.");
        }
    }
}
