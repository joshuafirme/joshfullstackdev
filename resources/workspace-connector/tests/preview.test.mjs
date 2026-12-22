import test from "node:test";
import assert from "node:assert/strict";
import { spawn, spawnSync } from "node:child_process";
import { createServer } from "node:http";
import { resolve, join } from "node:path";
import { pathToFileURL } from "node:url";
import {
    mkdirSync,
    mkdtempSync,
    writeFileSync,
    readdirSync,
    unlinkSync,
    rmdirSync,
    existsSync,
} from "node:fs";

test(
    "preview reports a failed selection, previews the readable one and preserves the approval boundary",
    {
        skip: process.platform !== "win32",
        timeout: 20000,
    },
    async (t) => {
        mkdirSync("tmp", { recursive: true });
        const directory = mkdtempSync(resolve("tmp/workspace-preview-test-"));
        const vaultRoot = join(directory, "vault");
        mkdirSync(vaultRoot);
        const env = { ...process.env, WORKSPACE_CONNECTOR_HOME: vaultRoot };
        const requests = [];
        const server = createServer((request, response) => {
            requests.push({ method: request.method, url: request.url });
            response.writeHead(200, { "Content-Type": "application/json" });
            response.end(
                JSON.stringify({
                    data: [
                        {
                            id: 1,
                            name: "Synthetic project",
                            redaction_terms: ["Synthetic engineering answer"],
                        },
                    ],
                    meta: { last_page: 1 },
                }),
            );
        });
        await new Promise((done) => server.listen(0, "127.0.0.1", done));
        let child;
        t.after(async () => {
            if (child && child.exitCode === null) child.kill();
            await new Promise((done) => server.close(done));
            for (const file of readdirSync(vaultRoot))
                unlinkSync(join(vaultRoot, file));
            rmdirSync(vaultRoot);
            if (existsSync(join(directory, "app-server")))
                unlinkSync(join(directory, "app-server"));
            rmdirSync(directory);
        });
        const fixture = pathToFileURL(
            resolve("tests/fixtures/workspace-app-server.mjs"),
        ).href;
        writeFileSync(
            join(directory, "app-server"),
            "process.argv[2]='mixed';import(" + JSON.stringify(fixture) + ");",
        );
        const origin = "http://127.0.0.1:" + server.address().port;
        writeFileSync(
            join(vaultRoot, "config.json"),
            JSON.stringify({
                origin,
                codexPath: process.execPath,
                projects: {
                    1: {
                        localPath: "C:\\Synthetic",
                        allowGit: false,
                        automatic: false,
                    },
                },
                checkpoints: {},
            }),
        );
        const vaultModule = pathToFileURL(
            resolve("resources/workspace-connector/vault.mjs"),
        ).href;
        const sealed = spawnSync(
            process.execPath,
            [
                "--input-type=module",
                "-e",
                "const v=await import(" +
                    JSON.stringify(vaultModule) +
                    ");await v.seal('credential',{token:'synthetic-fixture-only-token'});",
            ],
            { env, windowsHide: true, encoding: "utf8" },
        );
        assert.equal(
            sealed.status,
            0,
            "The synthetic Windows credential fixture must be sealed.",
        );
        child = spawn(
            process.execPath,
            [resolve("resources/workspace-connector/cli.mjs"), "preview"],
            {
                cwd: directory,
                env,
                stdio: ["pipe", "pipe", "pipe"],
                windowsHide: true,
            },
        );
        let stdout = "",
            stderr = "",
            selected = false,
            cancelled = false;
        child.stdout.on("data", (chunk) => {
            stdout += chunk;
            if (
                !selected &&
                stdout.includes(
                    "Select exact thread IDs, separated by commas (no default selection):",
                )
            ) {
                selected = true;
                child.stdin.write("thread-missing,thread-synthetic\n");
            }
            if (!cancelled && stdout.includes("Type APPROVE:")) {
                cancelled = true;
                child.stdin.write("CANCEL\n");
            }
        });
        child.stderr.on("data", (chunk) => {
            stderr += chunk;
        });
        const status = await new Promise((done, reject) => {
            child.once("error", reject);
            child.once("close", done);
        });
        assert.equal(
            status,
            1,
            "Canceled approval should exit without saving or uploading.",
        );
        assert.ok(selected && cancelled);
        assert.match(
            stderr,
            /Skipped thread thread-missing:.*thread\/turns\/list \[paginated turns\]/,
        );
        assert.match(stdout, /1 selected conversation\(s\) ready.*1 skipped/);
        assert.match(stdout, /SANITIZED PREVIEW/);
        assert.match(stdout, /\[REDACTED\]/);
        assert.doesNotMatch(
            stdout,
            /Synthetic engineering answer|RAW_TOOL_OUTPUT/,
        );
        assert.match(stderr, /Preview was not approved; nothing uploaded/);
        assert.ok(
            !readdirSync(vaultRoot).some((file) =>
                file.startsWith("approved-"),
            ),
        );
        assert.deepEqual(requests, [
            { method: "GET", url: "/api/workspace/v1/projects?page=1" },
        ]);
    },
);
