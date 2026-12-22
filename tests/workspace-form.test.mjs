import test from "node:test";
import assert from "node:assert/strict";
import { useForm } from "@inertiajs/vue3";
import {
    initializeFormData,
    set,
} from "../resources/js/components/workspace/formData.mjs";
const definition = {
    fields: {
        name: ["Name", "text"],
        "details.description": ["Description", "textarea"],
        "details.storage_authorized": ["Authorized", "checkbox"],
        "details.tags": ["Tags", "lines"],
        status: ["Status", "select"],
        priority: ["Priority", "select"],
        sync_enabled: ["Sync", "checkbox"],
    },
};
test("empty PHP array prefills serialize edited values through the installed Inertia form", () => {
    const form = useForm(initializeFormData(null, [], definition, "projects"));
    set(form, "name", "Synthetic form project");
    set(form, "details.description", "Synthetic browser regression");
    assert.deepEqual(form.data(), {
        name: "Synthetic form project",
        details: {
            description: "Synthetic browser regression",
            storage_authorized: false,
            tags: [],
        },
        status: "active",
        priority: "normal",
        sync_enabled: false,
    });
});
test("empty nested PHP arrays become objects without losing array-valued fields or editing the source record", () => {
    const record = { name: "Existing synthetic record", details: [] };
    const form = useForm(
        initializeFormData(record, null, definition, "projects"),
    );
    set(form, "details.tags", ["Laravel", "queues"]);
    set(form, "details.storage_authorized", true);
    assert.equal(form.data().details.storage_authorized, true);
    assert.deepEqual(form.data().details.tags, ["Laravel", "queues"]);
    assert.deepEqual(record.details, []);
});
