<script setup>
import { reactive } from "vue";
import { Link, router } from "@inertiajs/vue3";
import PublicLayout from "../../layouts/PublicLayout.vue";
import Seo from "../../components/Seo.vue";
import ProjectCard from "../../components/ProjectCard.vue";
import Pagination from "../../components/Pagination.vue";
import Icon from "../../components/Icon.vue";
const props = defineProps({
    projects: Object,
    categories: Array,
    filters: Object,
    seo: Object,
});
const form = reactive({
    search: props.filters.search || "",
    category: props.filters.category || "",
});
function filter() {
    router.get("/projects", form, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>
<template>
    <PublicLayout
        ><Seo :seo="seo" />
        <section class="container archive-heading">
            <p class="eyebrow">Project archive</p>
            <h1>Work with<br /><span class="text-muted">purpose.</span></h1>
            <p>
                Enterprise integrations, payment systems, and platforms built
                around real business needs.
            </p>
        </section>
        <section class="container archive-section">
            <form class="project-filters" @submit.prevent="filter">
                <div
                    class="filter-categories"
                    role="group"
                    aria-label="Filter projects by category"
                >
                    <button
                        type="button"
                        :class="{ active: !form.category }"
                        @click="
                            form.category = '';
                            filter();
                        "
                    >
                        All projects</button
                    ><button
                        v-for="category in categories"
                        :key="category.slug"
                        type="button"
                        :class="{ active: form.category === category.slug }"
                        @click="
                            form.category = category.slug;
                            filter();
                        "
                    >
                        {{ category.name }}
                    </button>
                </div>
                <div class="search-field">
                    <Icon name="search" :size="18" /><input
                        v-model="form.search"
                        type="search"
                        aria-label="Search projects"
                        placeholder="Search projects…"
                    /><button
                        type="submit"
                        class="icon-button"
                        aria-label="Search"
                    >
                        <Icon name="chevron-right" :size="18" />
                    </button>
                </div>
            </form>
            <p class="archive-count mono">
                {{ projects.total }}
                {{ projects.total === 1 ? "PROJECT" : "PROJECTS"
                }}<template v-if="form.category || form.search">
                    / FILTERED</template
                >
            </p>
            <div class="project-archive-grid">
                <ProjectCard
                    v-for="project in projects.data"
                    :key="project.id"
                    :project="project"
                />
            </div>
            <div v-if="!projects.data.length" class="empty-state">
                <Icon name="search" :size="32" />
                <h2>No projects found.</h2>
                <p>Try a different search or category.</p>
                <button
                    class="text-link"
                    @click="
                        form.search = '';
                        form.category = '';
                        filter();
                    "
                >
                    Clear filters
                </button>
            </div>
            <Pagination :links="projects.links" />
        </section>
    </PublicLayout>
</template>
