<script setup>
import { Link } from "@inertiajs/vue3";
import ProjectArtwork from "./ProjectArtwork.vue";
defineProps({ project: Object, compact: Boolean });
</script>
<template>
    <article class="project-card" :class="{ compact }">
        <Link
            :href="'/projects/' + project.slug"
            class="project-image-link"
            :aria-label="'Read ' + project.title + ' case study'"
        >
            <img
                v-if="project.featured_image"
                :src="project.featured_image.url"
                :alt="project.featured_image.alt || project.title"
                :width="project.featured_image.width"
                :height="project.featured_image.height"
                loading="lazy"
                decoding="async"
            />
            <ProjectArtwork
                v-else
                :type="project.illustration"
                :label="project.title"
            />
        </Link>
        <div class="project-meta mono">
            <span>{{ project.category?.name }}</span
            ><span>{{ project.status }}</span>
        </div>
        <div class="project-title-row">
            <h3>
                <Link :href="'/projects/' + project.slug">{{
                    project.title
                }}</Link>
            </h3>
            <Link
                :href="'/projects/' + project.slug"
                class="text-link case-link"
                >View case study</Link
            >
        </div>
        <p>{{ project.short_description }}</p>
        <div class="project-stack mono">
            <span
                v-for="skill in project.skills?.slice(0, 4)"
                :key="skill.id"
                >{{ skill.name }}</span
            >
        </div>
    </article>
</template>
