<script setup>
import { computed, ref, watch } from "vue";
import { Link, useForm, usePage } from "@inertiajs/vue3";
import AdminLayout from "../../../layouts/AdminLayout.vue";
import RichTextEditor from "../../../components/RichTextEditor.vue";
import MediaPicker from "../../../components/MediaPicker.vue";
import Icon from "../../../components/Icon.vue";
const props = defineProps({ project: Object, options: Object }),
    page = usePage();
const form = useForm({
    title: props.project?.title || "",
    slug: props.project?.slug || "",
    client: props.project?.client || "",
    short_description: props.project?.short_description || "",
    ...Object.fromEntries(
        [
            "overview",
            "business_problem",
            "solution",
            "role",
            "architecture",
            "challenges",
            "results",
            "seo_title",
            "seo_description",
            "external_url",
        ].map((key) => [key, props.project?.[key] || ""]),
    ),
    features: props.project?.features || [],
    hidden_sections: props.project?.hidden_sections || [],
    project_category_id: props.project?.project_category_id || null,
    featured_image_id: props.project?.featured_image_id || null,
    gallery_ids: props.project?.gallery?.map((i) => i.id) || [],
    skill_ids: props.project?.skills?.map((s) => s.id) || [],
    status: props.project?.status || "Ongoing",
    publication_status: props.project?.publication_status || "draft",
    illustration: props.project?.illustration || "network",
    is_featured: props.project?.is_featured || false,
    display_order: props.project?.display_order || 0,
    start_date: props.project?.start_date || "",
    end_date: props.project?.end_date || "",
});
const features = computed({
    get: () => form.features.join("\n"),
    set: (value) => (form.features = value.split("\n")),
});
const galleryPick = ref(null),
    galleryDrag = ref(null);
watch(galleryPick, (value) => {
    if (value && !form.gallery_ids.includes(value)) {
        form.gallery_ids.push(value);
    }
    galleryPick.value = null;
});
const media = (id) => page.props.admin?.media.find((m) => m.id === id);
function save() {
    form.transform((data) => ({
        ...data,
        features: data.features.map((s) => s.trim()).filter(Boolean),
    }));
    props.project
        ? form.put("/admin/projects/" + props.project.id, {
              preserveScroll: true,
          })
        : form.post("/admin/projects");
}
function slug() {
    if (!props.project && !form.slug) {
        form.slug = form.title
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, "-")
            .replace(/^-|-$/g, "");
    }
}
function reorder(index, direction) {
    const target = index + direction;
    if (target < 0 || target >= form.gallery_ids.length) return;
    [form.gallery_ids[index], form.gallery_ids[target]] = [
        form.gallery_ids[target],
        form.gallery_ids[index],
    ];
}
function drop(index) {
    if (galleryDrag.value === null) return;
    const [id] = form.gallery_ids.splice(galleryDrag.value, 1);
    form.gallery_ids.splice(index, 0, id);
    galleryDrag.value = null;
}
const sections = [
    ["overview", "Project overview"],
    ["business_problem", "Business problem"],
    ["solution", "Proposed solution"],
    ["role", "My role & responsibilities"],
    ["architecture", "Technical architecture"],
    ["challenges", "Development challenges"],
    ["results", "Verified results"],
];
</script>
<template>
    <AdminLayout :title="project ? 'Edit project' : 'New project'"
        ><div class="admin-page-heading">
            <div>
                <h1>{{ project ? project.title : "A new piece of work." }}</h1>
                <p>
                    Document the problem, your contribution, and the engineering
                    behind it.
                </p>
            </div>
            <div class="admin-heading-actions">
                <Link
                    href="/admin/projects"
                    class="button button-outline button-small"
                    >Back to projects</Link
                ><a
                    v-if="project"
                    :href="'/admin/projects/' + project.id + '/preview'"
                    target="_blank"
                    rel="noopener"
                    class="button button-outline button-small"
                    ><Icon name="eye" :size="16" />Preview saved version</a
                >
            </div>
        </div>
        <form @submit.prevent="save">
            <div class="admin-form">
                <div>
                    <section class="panel">
                        <h2>Project essentials</h2>
                        <div class="field-grid">
                            <div class="field wide">
                                <label for="project-title">Project title</label
                                ><input
                                    id="project-title"
                                    v-model="form.title"
                                    required
                                    maxlength="255"
                                    @blur="slug"
                                />
                                <p class="field-error">
                                    {{ form.errors.title }}
                                </p>
                            </div>
                            <div class="field">
                                <label for="project-slug">URL slug</label
                                ><input
                                    id="project-slug"
                                    v-model="form.slug"
                                    required
                                    pattern="[a-z0-9]+(-[a-z0-9]+)*"
                                />
                                <p class="field-help">
                                    /projects/{{ form.slug }}
                                </p>
                                <p class="field-error">
                                    {{ form.errors.slug }}
                                </p>
                            </div>
                            <div class="field">
                                <label for="project-client"
                                    >Client or organization</label
                                ><input
                                    id="project-client"
                                    v-model="form.client"
                                />
                                <p class="field-error">
                                    {{ form.errors.client }}
                                </p>
                            </div>
                            <div class="field wide">
                                <label for="project-description"
                                    >Short description</label
                                ><textarea
                                    id="project-description"
                                    v-model="form.short_description"
                                    rows="3"
                                    required
                                    maxlength="1500"
                                />
                                <p class="field-error">
                                    {{ form.errors.short_description }}
                                </p>
                            </div>
                        </div>
                    </section>
                    <section class="panel">
                        <h2>The case study</h2>
                        <p class="field-help mb-6">
                            Use verified, public information. Leave unknown
                            sections empty. Do not include customer data,
                            credentials, private endpoints, or proprietary
                            details.
                        </p>
                        <div
                            v-for="[key, label] in sections"
                            :key="key"
                            class="field"
                        >
                            <label :for="'project-' + key">{{ label }}</label
                            ><RichTextEditor
                                :id="'project-' + key"
                                v-model="form[key]"
                            />
                            <p class="field-error">{{ form.errors[key] }}</p>
                        </div>
                        <div class="field">
                            <label for="project-features"
                                >Key features (one per line)</label
                            ><textarea
                                id="project-features"
                                v-model="features"
                                rows="7"
                            />
                            <p class="field-error">
                                {{ form.errors.features }}
                            </p>
                        </div>
                        <fieldset class="field">
                            <legend class="text-sm mb-3">
                                Technology stack
                            </legend>
                            <div class="checkbox-options">
                                <label
                                    v-for="skill in options.skills"
                                    :key="skill.id"
                                    ><input
                                        v-model="form.skill_ids"
                                        type="checkbox"
                                        :value="skill.id"
                                    />{{ skill.name }}</label
                                >
                            </div>
                        </fieldset>
                    </section>
                    <section class="panel">
                        <h2>Search & sharing</h2>
                        <div class="field">
                            <label for="seo-title">SEO title</label
                            ><input
                                id="seo-title"
                                v-model="form.seo_title"
                                maxlength="255"
                                :placeholder="
                                    form.title +
                                    ' — ' +
                                    page.props.settings?.site_name
                                "
                            />
                        </div>
                        <div class="field">
                            <label for="seo-description">SEO description</label
                            ><textarea
                                id="seo-description"
                                v-model="form.seo_description"
                                rows="3"
                                maxlength="500"
                                placeholder="Defaults to the short project description."
                            />
                        </div>
                        <div class="field">
                            <label for="project-url">External project URL</label
                            ><input
                                id="project-url"
                                v-model="form.external_url"
                                type="url"
                            />
                            <p class="field-error">
                                {{ form.errors.external_url }}
                            </p>
                        </div>
                    </section>
                </div>
                <aside class="admin-form-aside">
                    <section class="panel">
                        <h2>Publication</h2>
                        <div class="field">
                            <label for="publication-status">Visibility</label
                            ><select
                                id="publication-status"
                                v-model="form.publication_status"
                            >
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="project-status">Project status</label
                            ><select id="project-status" v-model="form.status">
                                <option>Ongoing</option>
                                <option>Completed</option>
                                <option>Maintained</option>
                                <option>Not specified</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="project-category">Category</label
                            ><select
                                id="project-category"
                                v-model="form.project_category_id"
                            >
                                <option :value="null">Uncategorized</option>
                                <option
                                    v-for="category in options.projectCategories"
                                    :key="category.id"
                                    :value="category.id"
                                >
                                    {{ category.name }}
                                </option>
                            </select>
                        </div>
                        <div class="field">
                            <label class="checkbox-field"
                                ><input
                                    v-model="form.is_featured"
                                    type="checkbox"
                                />Featured on homepage</label
                            >
                        </div>
                        <div class="field">
                            <label for="project-order">Display order</label
                            ><input
                                id="project-order"
                                v-model.number="form.display_order"
                                type="number"
                                min="0"
                                max="100000"
                            />
                        </div>
                        <div class="field">
                            <label for="project-start">Start date</label
                            ><input
                                id="project-start"
                                v-model="form.start_date"
                                type="date"
                            />
                        </div>
                        <div class="field">
                            <label for="project-end">End date</label
                            ><input
                                id="project-end"
                                v-model="form.end_date"
                                type="date"
                            />
                            <p class="field-help">
                                Leave blank for an ongoing project.
                            </p>
                        </div>
                        <button
                            class="button button-primary w-full"
                            :disabled="form.processing"
                        >
                            <Icon
                                v-if="form.processing"
                                name="loader"
                                class="spin"
                                :size="16"
                            />{{
                                form.processing
                                    ? "Saving…"
                                    : project
                                      ? "Save project"
                                      : "Create project"
                            }}
                        </button>
                    </section>
                    <section class="panel">
                        <h2>Featured image</h2>
                        <MediaPicker
                            v-model="form.featured_image_id"
                            label="Choose project image"
                        />
                        <p class="field-help mt-3">
                            Upload an actual asset, or use the original
                            illustration below.
                        </p>
                        <div class="field mt-5">
                            <label for="illustration"
                                >Fallback illustration</label
                            ><select
                                id="illustration"
                                v-model="form.illustration"
                            >
                                <option
                                    v-for="type in [
                                        'network',
                                        'transit',
                                        'billing',
                                        'middleware',
                                        'map',
                                        'services',
                                        'maintenance',
                                    ]"
                                    :key="type"
                                    :value="type"
                                >
                                    {{ type }}
                                </option>
                            </select>
                        </div>
                    </section>
                    <section class="panel">
                        <h2>Gallery</h2>
                        <MediaPicker
                            v-model="galleryPick"
                            label="Add gallery image"
                        />
                        <div class="gallery-editor">
                            <div
                                v-for="(id, index) in form.gallery_ids"
                                :key="id"
                                class="gallery-editor-row"
                                draggable="true"
                                @dragstart="galleryDrag = index"
                                @dragover.prevent
                                @drop.prevent="drop(index)"
                            >
                                <Icon name="grip" :size="15" /><img
                                    v-if="media(id)"
                                    :src="media(id).url"
                                    :alt="media(id).alt || ''"
                                /><span>{{ media(id)?.name }}</span
                                ><button
                                    type="button"
                                    aria-label="Move gallery image up"
                                    :disabled="index === 0"
                                    @click="reorder(index, -1)"
                                >
                                    <Icon
                                        name="chevron-down"
                                        class="rotate-180"
                                        :size="14"
                                    /></button
                                ><button
                                    type="button"
                                    aria-label="Move gallery image down"
                                    :disabled="
                                        index === form.gallery_ids.length - 1
                                    "
                                    @click="reorder(index, 1)"
                                >
                                    <Icon
                                        name="chevron-down"
                                        :size="14"
                                    /></button
                                ><button
                                    type="button"
                                    aria-label="Remove gallery image"
                                    @click="form.gallery_ids.splice(index, 1)"
                                >
                                    <Icon name="x" :size="14" />
                                </button>
                            </div>
                        </div>
                    </section>
                    <section class="panel">
                        <h2>Section visibility</h2>
                        <p class="field-help mb-3">
                            Check sections to hide. Empty sections are omitted
                            automatically.
                        </p>
                        <div class="flex flex-col gap-3">
                            <label
                                v-for="[key, label] in [
                                    ...sections,
                                    ['features', 'Key features'],
                                    ['skills', 'Technology stack'],
                                    ['gallery', 'Project gallery'],
                                ]"
                                :key="key"
                                class="checkbox-field"
                                ><input
                                    v-model="form.hidden_sections"
                                    type="checkbox"
                                    :value="key"
                                />{{ label }}</label
                            >
                        </div>
                    </section>
                </aside>
            </div>
            <div
                v-if="Object.keys(form.errors).length"
                class="flash-message error"
                role="alert"
            >
                <div>
                    <p>Please check the following:</p>
                    <p v-for="(error, key) in form.errors" :key="key">
                        {{ key.replaceAll("_", " ") }}: {{ error }}
                    </p>
                </div>
            </div>
            <div class="form-actions">
                <button
                    class="button button-primary"
                    :disabled="form.processing"
                >
                    {{ form.processing ? "Saving…" : "Save project" }}
                </button>
            </div>
        </form>
    </AdminLayout>
</template>
