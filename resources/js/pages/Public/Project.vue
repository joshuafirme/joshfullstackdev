<script setup>
import { Link } from "@inertiajs/vue3";
import PublicLayout from "../../layouts/PublicLayout.vue";
import Seo from "../../components/Seo.vue";
import ProjectArtwork from "../../components/ProjectArtwork.vue";
import ProjectCard from "../../components/ProjectCard.vue";
import ProjectGallery from "../../components/ProjectGallery.vue";
import ArchitectureVisual from "../../components/ArchitectureVisual.vue";
import Icon from "../../components/Icon.vue";
defineProps({ project: Object, related: Array, seo: Object, preview: Boolean });
const sections = [
    ["overview", "Overview"],
    ["business_problem", "The business problem"],
    ["solution", "The approach"],
    ["role", "My contribution"],
    ["architecture", "Technical architecture"],
    ["challenges", "Engineering challenges"],
    ["results", "Verified results"],
];
function date(value) {
    return new Date(value + "T00:00:00").toLocaleDateString("en", {
        month: "short",
        year: "numeric",
    });
}
</script>
<template>
    <PublicLayout
        ><Seo :seo="seo" :project="project" />
        <div v-if="preview" class="preview-banner">
            <Icon name="eye" :size="16" /> Administrator preview ·
            {{ project.publication_status
            }}<Link :href="'/admin/projects/' + project.id + '/edit'"
                >Return to editor</Link
            >
        </div>
        <header class="container case-header">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span
                ><Link href="/projects">Projects</Link><span>/</span
                ><span>{{ project.title }}</span>
            </nav>
            <p class="eyebrow">{{ project.category?.name }}</p>
            <h1>{{ project.title }}</h1>
            <p class="case-summary">{{ project.short_description }}</p>
            <dl class="case-facts">
                <div v-if="project.client">
                    <dt>Organization</dt>
                    <dd>{{ project.client }}</dd>
                </div>
                <div>
                    <dt>Status</dt>
                    <dd>
                        <span
                            v-if="project.status === 'Ongoing'"
                            class="status-dot"
                        />{{ project.status }}
                    </dd>
                </div>
                <div v-if="project.start_date">
                    <dt>Project period</dt>
                    <dd>
                        {{ date(project.start_date) }} —
                        {{
                            project.end_date
                                ? date(project.end_date)
                                : "Present"
                        }}
                    </dd>
                </div>
                <div v-if="project.external_url">
                    <dt>On the web</dt>
                    <dd>
                        <a
                            :href="project.external_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-link"
                            >Visit website <Icon name="external" :size="15"
                        /></a>
                    </dd>
                </div>
            </dl>
        </header>
        <div class="container case-cover">
            <img
                v-if="project.featured_image"
                :src="project.featured_image.url"
                :alt="project.featured_image.alt || project.title"
                :width="project.featured_image.width"
                :height="project.featured_image.height"
                fetchpriority="high"
            /><ProjectArtwork
                v-else
                :type="project.illustration"
                :label="project.title"
            />
        </div>
        <div class="container case-body">
            <aside class="case-index">
                <span class="eyebrow">Inside the project</span>
                <nav aria-label="Case study sections">
                    <a
                        v-for="[key, label] in sections.filter(
                            ([key]) => project[key],
                        )"
                        :key="key"
                        :href="'#' + key"
                        >{{ label }}</a
                    ><a v-if="project.features?.length" href="#features"
                        >Key features</a
                    ><a v-if="project.gallery?.length" href="#gallery"
                        >Project gallery</a
                    >
                </nav>
            </aside>
            <div class="case-content">
                <template v-for="[key, label] in sections" :key="key"
                    ><section
                        v-if="project[key]"
                        :id="key"
                        class="case-content-section"
                    >
                        <p class="eyebrow">{{ label }}</p>
                        <div class="prose case-prose" v-html="project[key]" />
                        <ArchitectureVisual
                            v-if="key === 'architecture'"
                        /></section
                ></template>
                <section
                    v-if="project.features?.length"
                    id="features"
                    class="case-content-section"
                >
                    <h2>Built into the system.</h2>
                    <ul class="feature-list">
                        <li v-for="feature in project.features" :key="feature">
                            <Icon name="check" :size="17" />{{ feature }}
                        </li>
                    </ul>
                </section>
                <section
                    v-if="project.skills?.length"
                    id="skills"
                    class="case-content-section"
                >
                    <p class="eyebrow">Technology & capabilities</p>
                    <div class="case-skills">
                        <span v-for="skill in project.skills" :key="skill.id">{{
                            skill.name
                        }}</span>
                    </div>
                </section>
            </div>
        </div>
        <section
            v-if="project.gallery?.length"
            id="gallery"
            class="container section"
        >
            <div class="section-heading">
                <h2>A closer look.</h2>
                <p>Explore the project gallery.</p>
            </div>
            <ProjectGallery :images="project.gallery" :title="project.title" />
        </section>
        <section
            v-if="related.length"
            class="container section related-section"
        >
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Keep exploring</p>
                    <h2>More work.</h2>
                </div>
                <Link href="/projects" class="text-link">All projects</Link>
            </div>
            <div class="related-grid">
                <ProjectCard
                    v-for="item in related"
                    :key="item.id"
                    :project="item"
                />
            </div>
        </section>
        <section class="case-cta container">
            <h2>Have a similar challenge?</h2>
            <Link href="/#contact" class="button button-primary"
                >Let’s talk</Link
            >
        </section>
    </PublicLayout>
</template>
