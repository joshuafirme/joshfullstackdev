export const base = "/admin/workspace/finance";
export const label = (value) => String(value ?? "").replaceAll("_", " ");
export const get = (object, path) =>
    path.split(".").reduce((value, key) => value?.[key], object);
export function set(object, path, value) {
    const parts = path.split(".");
    const last = parts.pop();
    let target = object;
    for (const part of parts) {
        if (!target[part] || Array.isArray(target[part])) target[part] = {};
        target = target[part];
    }
    target[last] = value;
}
export function money(value = "0.00") {
    const [whole, fraction = ""] = String(value ?? "0").split(".");
    try {
        return (
            "\u20B1" +
            BigInt(whole).toLocaleString("en-PH") +
            "." +
            fraction.padEnd(2, "0").slice(0, 2)
        );
    } catch {
        return "\u2014";
    }
}
export function minorMoney(value = 0) {
    const amount = BigInt(value);
    return money(
        (amount / 100n).toString() +
            "." +
            (amount % 100n).toString().padStart(2, "0"),
    );
}
export function initialize(definition, record = {}, prefill = {}) {
    const data = { details: {} };
    for (const [name, field] of Object.entries(definition.fields)) {
        const fallback =
            field[1] === "checkbox"
                ? false
                : field[1] === "select"
                  ? field[2][0]
                  : field[1] === "money"
                    ? "0.00"
                    : "";
        set(data, name, get(record, name) ?? get(prefill, name) ?? fallback);
    }
    if (prefill.idempotency_key) data.idempotency_key = prefill.idempotency_key;
    return data;
}
export const edits = (rows) =>
    rows.map((row) =>
        Object.fromEntries(
            [
                "id",
                "data",
                "client_name",
                "project_name",
                "create_client",
                "create_project",
                "contract_reference",
                "billing_reference",
                "selected",
            ].map((key) => [key, row[key]]),
        ),
    );
