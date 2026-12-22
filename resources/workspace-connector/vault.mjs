import { spawnSync } from "node:child_process";
import { mkdir, readFile, writeFile, rename, unlink } from "node:fs/promises";
import { join } from "node:path";
import { homedir } from "node:os";
export const root =
    process.env.WORKSPACE_CONNECTOR_HOME ||
    join(
        process.env.LOCALAPPDATA || join(homedir(), "AppData", "Local"),
        "JoshWorkspaceConnector",
    );
async function atomic(name, value) {
    await mkdir(root, { recursive: true, mode: 0o700 });
    const target = join(root, name);
    await writeFile(target + ".tmp", value, { mode: 0o600 });
    await rename(target + ".tmp", target);
}
export async function loadConfig() {
    try {
        return JSON.parse(await readFile(join(root, "config.json"), "utf8"));
    } catch (error) {
        if (error.code === "ENOENT") return { projects: {}, checkpoints: {} };
        throw Error("Connector configuration could not be read.");
    }
}
export const saveConfig = (config) =>
    atomic("config.json", JSON.stringify(config, null, 2));
function dpapi(value, decrypt = false) {
    if (process.platform !== "win32")
        throw Error(
            "Persistent credentials require Windows DPAPI. This connector targets Windows.",
        );
    const script =
        "[Console]::InputEncoding=[Text.UTF8Encoding]::new($false); [Console]::OutputEncoding=[Text.UTF8Encoding]::new($false); Add-Type -AssemblyName System.Security; $v=[Console]::In.ReadToEnd(); " +
        (decrypt
            ? "$b=[Convert]::FromBase64String($v); [Text.Encoding]::UTF8.GetString([Security.Cryptography.ProtectedData]::Unprotect($b,$null,[Security.Cryptography.DataProtectionScope]::CurrentUser))"
            : "$b=[Text.Encoding]::UTF8.GetBytes($v); [Convert]::ToBase64String([Security.Cryptography.ProtectedData]::Protect($b,$null,[Security.Cryptography.DataProtectionScope]::CurrentUser))");
    const result = spawnSync(
        "powershell.exe",
        ["-NoProfile", "-NonInteractive", "-Command", script],
        {
            input: value,
            encoding: "utf8",
            windowsHide: true,
            maxBuffer: 32 * 1024 * 1024,
        },
    );
    if (result.status !== 0)
        throw Error(
            "Windows secret storage failed. No plaintext credentials were saved.",
        );
    return result.stdout.trim();
}
export async function seal(name, value) {
    await atomic(name + ".dpapi", dpapi(JSON.stringify(value)));
}
export async function unseal(name) {
    try {
        return JSON.parse(
            dpapi(await readFile(join(root, name + ".dpapi"), "utf8"), true),
        );
    } catch (error) {
        if (error.code === "ENOENT") return null;
        throw Error(
            "Unable to unlock local secret storage for this Windows user.",
        );
    }
}
export async function forget(name) {
    try {
        await unlink(join(root, name + ".dpapi"));
    } catch (error) {
        if (error.code !== "ENOENT") throw error;
    }
}
