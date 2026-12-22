<script setup>
import { ref, reactive, watch, computed } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import AdminLayout from "../../../layouts/AdminLayout.vue";
import Icon from "../../../components/Icon.vue";
import Pagination from "../../../components/Pagination.vue";
import ConfirmDialog from "../../../components/ConfirmDialog.vue";
const props = defineProps({
        projects: Object,
        filters: Object,
        categories: Array,
    }),
    page = usePage(),
    rows = ref([...props.projects.data]),
    dragId = ref(null),
    selected = ref(null),
    confirm = ref(null);
const filters = reactive({
    search: props.filters.search || "",
    status: props.filters.status || "",
    category: props.filters.category || "",
    sort: typeof props.filters.sort === "string" ? props.filters.sort : "order",
});
watch(
    () => props.projects.data,
    (value) => (rows.value = [...value]),
);
function filter() {
    router.get("/admin/projects", filters, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
const canReorder = computed(
    () =>
        filters.sort === "order" &&
        !filters.status &&
        !filters.search &&
        !filters.category,
);
function drop(target) {
    if (!canReorder.value) return;
    const from = rows.value.findIndex((p) => p.id === dragId.value),
        to = rows.value.findIndex((p) => p.id === target);
    if (from < 0 || to < 0) return;
    const [row] = rows.value.splice(from, 1);
    rows.value.splice(to, 0, row);
    dragId.value = null;
    router.post(
        "/admin/projects/reorder",
        {
            ids: rows.value.map((p) => p.id),
            offset: (props.projects.current_page - 1) * props.projects.per_page,
        },
        { preserveScroll: true },
    );
}
function move(index, direction) {
    if (index + direction < 0 || index + direction >= rows.value.length) return;
    dragId.value = rows.value[index].id;
    drop(rows.value[index + direction].id);
}
</script>
<template>
    <AdminLayout title="Projects"
        ><div class="admin-page-heading">
            <div>
                <h1>Projects</h1>
                <p>
                    Your work, thoughtfully documented.
                    {{ projects.total }} records.
                </p>
            </div>
            <Link
                href="/admin/projects/create"
                class="button button-primary button-small"
                ><Icon name="plus" :size="17" />New project</Link
            >
        </div>
        <form class="admin-toolbar" @submit.prevent="filter">
            <div class="admin-filter-form">
                <div class="search-field">
                    <Icon name="search" :size="17" /><input
                        v-model="filters.search"
                        type="search"
                        aria-label="Search projects"
                        placeholder="Search projects or clients…"
                    />
                </div>
                <select
                    v-model="filters.category"
                    aria-label="Project category"
                    @change="filter"
                >
                    <option value="">All categories</option>
                    <option
                        v-for="category in categories"
                        :key="category.id"
                        :value="category.id"
                    >
                        {{ category.name }}
                    </option></select
                ><select
                    v-model="filters.status"
                    aria-label="Publication status"
                    @change="filter"
                >
                    <option value="">All statuses</option>
                    <option value="published">Published</option>
                    <option value="draft">Draft</option>
                    <option value="trash">Trash</option></select
                ><select
                    v-model="filters.sort"
                    aria-label="Sort projects"
                    @change="filter"
                >
                    <option value="order">Display order</option>
                    <option value="updated">Recently updated</option>
                    <option value="title">Title</option></select
                ><button class="button button-outline button-small">
                    Search
                </button>
            </div>
        </form>
        <p v-if="canReorder" class="admin-note">
            Drag rows to reorder projects, or use the move controls. Set a
            display order in the editor for precise placement.
        </p>
        <div v-if="rows.length" class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Project</th>
                        <th>Status</th>
                        <th>Featured</th>
                        <th>Updated</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(project, index) in rows"
                        :key="project.id"
                        class="draggable-row"
                        :class="{ dragging: dragId === project.id }"
                        :draggable="canReorder"
                        @dragstart="if (canReorder) dragId = project.id;"
                        @dragend="dragId = null"
                        @dragover.prevent
                        @drop.prevent="drop(project.id)"
                    >
                        <td>
                            <div class="flex items-center gap-1">
                                <Icon
                                    name="grip"
                                    :size="17"
                                    class="drag-handle"
                                /><template v-if="canReorder"
                                    ><button
                                        class="icon-button"
                                        :disabled="index === 0"
                                        :aria-label="
                                            'Move ' + project.title + ' up'
                                        "
                                        @click="move(index, -1)"
                                    >
                                        <Icon
                                            name="chevron-down"
                                            class="rotate-180"
                                            :size="13"
                                        /></button
                                    ><button
                                        class="icon-button"
                                        :disabled="index === rows.length - 1"
                                        :aria-label="
                                            'Move ' + project.title + ' down'
                                        "
                                        @click="move(index, 1)"
                                    >
                                        <Icon
                                            name="chevron-down"
                                            :size="13"
                                        /></button></template
                                ><span v-else>{{ project.display_order }}</span>
                            </div>
                        </td>
                        <td>
                            <Link
                                :href="
                                    '/admin/projects/' + project.id + '/edit'
                                "
                                class="table-primary"
                                >{{ project.title }}</Link><span
                                class="table-secondary"
                                >{{ project.client }}</span
                            >
                        </td>
                        <td>
                            <span
                                class="status-label"
                                :class="'status-' + project.publication_status"
                                >{{ project.publication_status }}</span
                            >
                        </td>
                        <td>
                            <Icon
                                v-if="project.is_featured"
                                name="check"
                                :size="17"
                                class="text-accent"
                            /><span v-else class="text-muted">—</span>
                        </td>
                        <td>
                            {{
                                new Date(
                                    project.updated_at,
                                ).toLocaleDateString()
                            }}
                        </td>
                        <td>
                            <div class="table-actions">
                                <template v-if="filters.status !== 'trash'"
                                    ><Link
                                        :href="
                                            '/admin/projects/' +
                                            project.id +
                                            '/edit'
                                        "
                                        class="icon-button"
                                        aria-label="Edit project"
                                        ><Icon name="pencil" :size="16" /></Link
                                    ><a
                                        :href="
                                            '/admin/projects/' +
                                            project.id +
                                            '/preview'
                                        "
                                        target="_blank"
                                        rel="noopener"
                                        class="icon-button"
                                        aria-label="Preview project"
                                        ><Icon name="eye" :size="16" /></a
                                    ><button
                                        class="icon-button"
                                        :aria-label="
                                            project.publication_status ===
                                            'published'
                                                ? 'Unpublish project'
                                                : 'Publish project'
                                        "
                                        @click="
                                            router.post(
                                                '/admin/projects/' +
                                                    project.id +
                                                    '/publish',
                                                {
                                                    publication_status:
                                                        project.publication_status ===
                                                        'published'
                                                            ? 'draft'
                                                            : 'published',
                                                },
                                                { preserveScroll: true },
                                            )
                                        "
                                    >
                                        <Icon
                                            :name="
                                                project.publication_status ===
                                                'published'
                                                    ? 'eye-off'
                                                    : 'globe'
                                            "
                                            :size="16"
                                        /></button
                                    ><button
                                        class="icon-button"
                                        aria-label="Move project to trash"
                                        @click="
                                            selected = project;
                                            confirm.open();
                                        "
                                    >
                                        <Icon
                                            name="trash"
                                            :size="16"
                                        /></button></template
                                ><button
                                    v-else
                                    class="button button-outline button-small"
                                    @click="
                                        router.post(
                                            '/admin/projects/' +
                                                project.id +
                                                '/restore',
                                            {},
                                            { preserveScroll: true },
                                        )
                                    "
                                >
                                    <Icon name="restore" :size="16" />Restore
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else class="empty-state">
            <Icon name="projects" :size="32" />
            <p>No projects match these filters.</p>
        </div>
        <Pagination :links="projects.links" /><ConfirmDialog
            ref="confirm"
            title="Move project to trash?"
            message="It will be removed from the website. You can restore it from the Trash filter."
            label="Move to trash"
            @confirm="router.delete('/admin/projects/' + selected.id)"
        />
    </AdminLayout>
</template>
