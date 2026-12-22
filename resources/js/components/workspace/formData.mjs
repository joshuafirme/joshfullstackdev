export function get(obj, key) {
    return key.split(".").reduce((value, k) => value?.[k], obj);
}
export function set(obj, key, value) {
    const keys = key.split(".");
    let cursor = obj;
    keys.slice(0, -1).forEach((k) => {
        if (!cursor[k] || Array.isArray(cursor[k])) cursor[k] = {};
        cursor = cursor[k];
    });
    cursor[keys.at(-1)] = value;
}

export function initializeFormData(record, prefill, definition, resource) {
    const data = { ...JSON.parse(JSON.stringify(record || prefill || {})) };
    Object.entries(definition.fields).forEach(([key, field]) => {
        if (get(data, key) === undefined || get(data, key) === null) {
            set(
                data,
                key,
                ["lines", "conversations"].includes(field[1])
                    ? []
                    : field[1] === "checkbox"
                      ? false
                      : key === "status"
                        ? resource === "tasks"
                            ? "backlog"
                            : "active"
                        : key === "priority"
                          ? "normal"
                          : key === "category"
                            ? "Architecture"
                            : key === "position"
                              ? 0
                              : "",
            );
        }
    });
    if (data.due_at) data.due_at = data.due_at.slice(0, 10);
    return data;
}
