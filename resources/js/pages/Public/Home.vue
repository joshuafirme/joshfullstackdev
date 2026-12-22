<script setup>
import { computed, ref } from "vue";
import { usePage, Link } from "@inertiajs/vue3";
import PublicLayout from "../../layouts/PublicLayout.vue";
import Seo from "../../components/Seo.vue";
import Icon from "../../components/Icon.vue";
import ArchitectureVisual from "../../components/ArchitectureVisual.vue";
import ProjectCard from "../../components/ProjectCard.vue";
import ContactForm from "../../components/ContactForm.vue";
const props = defineProps({
    projects: Array,
    skillCategories: Array,
    experiences: Array,
    educations: Array,
    certifications: Array,
    seo: Object,
    contactStartedAt: Number,
});
const page = usePage(),
    profile = computed(() => page.props.profile);
const visible = (section) =>
    !(page.props.settings?.hidden_sections || []).includes(section);
const featured = computed(() => props.projects.filter((p) => p.is_featured));
const openExperience = ref(props.experiences[0]?.id);
function period(experience) {
    const format = (value) =>
        new Date(value + "T00:00:00").toLocaleDateString("en", {
            month: "short",
            year: "numeric",
        });
    return (
        format(experience.start_date) +
        " — " +
        (experience.end_date ? format(experience.end_date) : "Present")
    );
}
</script>
<template>
    <PublicLayout
        ><Seo :seo="seo" />
        <section class="hero container">
            <div class="hero-copy">
                <p class="eyebrow">
                    <span class="accent-line" />{{ profile?.headline }}
                </p>
                <h1>{{ profile?.hero_heading }}</h1>
                <p class="hero-description">{{ profile?.hero_description }}</p>
                <div class="hero-actions">
                    <Link href="/#projects" class="button button-primary"
                        >Explore my work</Link
                    ><a
                        v-if="profile?.cv_id"
                        href="/cv"
                        class="button button-quiet"
                        ><Icon name="download" :size="17" />Download CV</a
                    >
                </div>
                <div class="hero-foot">
                    <span class="location"
                        ><Icon name="map-pin" :size="15" />{{
                            profile?.location
                        }}</span
                    >
                    <div class="flex gap-4">
                        <a
                            v-for="name in ['github', 'linkedin']"
                            :key="name"
                            :href="profile?.social_links?.[name]"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="name"
                            class="social-link"
                            ><Icon :name="name" :size="18" /><span>{{
                                name === "github" ? "GitHub" : "LinkedIn"
                            }}</span></a
                        >
                    </div>
                </div>
            </div>
            <ArchitectureVisual />
        </section>
        <div class="discipline-strip">
            <div class="container">
                <span>BUSINESS UNDERSTANDING</span
                ><span>THOUGHTFUL ARCHITECTURE</span
                ><span>RELIABLE DELIVERY</span>
            </div>
        </div>
        <section
            v-if="visible('projects')"
            id="projects"
            class="section container"
        >
            <div class="section-heading reveal">
                <div>
                    <p class="eyebrow">Selected work</p>
                    <h2>
                        Complex problems.<br /><span class="text-muted"
                            >Considered solutions.</span
                        >
                    </h2>
                </div>
                <div class="section-heading-aside">
                    <p>
                        A selection of enterprise systems, payment integrations,
                        and digital platforms I’ve helped build.
                    </p>
                    <Link href="/projects" class="text-link"
                        >Explore all projects
                        <span class="mono">({{ projects.length }})</span></Link
                    >
                </div>
            </div>
            <div class="featured-projects">
                <ProjectCard
                    v-for="(project, index) in featured"
                    :key="project.id"
                    :project="project"
                    class="reveal"
                    :class="{
                        'project-wide': index === 0,
                        'project-offset': index === 2,
                    }"
                />
            </div>
            <div v-if="!featured.length" class="empty-state">
                Selected work will appear here as projects are published.
            </div>
        </section>
        <section
            v-if="visible('about')"
            id="about"
            class="about-section section"
        >
            <div class="container about-layout">
                <div class="reveal">
                    <p class="eyebrow">The person behind the code</p>
                    <h2>
                        Engineering with<br /><span class="text-muted"
                            >the whole picture<br />in mind.</span
                        >
                    </h2>
                    <img
                        v-if="profile?.photo"
                        :src="profile.photo.url"
                        :alt="profile.photo.alt || profile.name"
                        class="profile-photo"
                        loading="lazy"
                        :width="profile.photo.width"
                        :height="profile.photo.height"
                    />
                    <div v-else class="about-signature">
                        <span class="signature">{{ profile?.name }}</span
                        ><span class="mono">{{ profile?.headline }}</span>
                    </div>
                </div>
                <div class="reveal">
                    <div class="prose about-prose" v-html="profile?.about" />
                    <div class="about-highlights">
                        <div
                            v-for="highlight in profile?.highlights"
                            :key="highlight"
                        >
                            <Icon name="check" :size="16" /><span>{{
                                highlight
                            }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section
            v-if="visible('expertise')"
            id="expertise"
            class="section container"
        >
            <div class="section-heading reveal">
                <div>
                    <p class="eyebrow">Technical expertise</p>
                    <h2>
                        The right tools.<br /><span class="text-muted"
                            >A solid foundation.</span
                        >
                    </h2>
                </div>
                <p class="section-heading-aside">
                    From the first database model to the production environment.
                    A practical toolkit for end-to-end delivery.
                </p>
            </div>
            <div class="expertise-list">
                <div
                    v-for="category in skillCategories"
                    :key="category.id"
                    class="expertise-row reveal"
                >
                    <div class="expertise-title">
                        <Icon :name="category.icon" :size="22" />
                        <h3>{{ category.name }}</h3>
                    </div>
                    <div class="skill-list">
                        <span
                            v-for="skill in category.skills"
                            :key="skill.id"
                            :title="skill.description || undefined"
                            >{{ skill.name }}</span
                        >
                    </div>
                </div>
            </div>
        </section>
        <section
            v-if="visible('experience')"
            id="experience"
            class="section experience-section"
        >
            <div class="container experience-layout">
                <div class="reveal">
                    <p class="eyebrow">Professional experience</p>
                    <h2>
                        Built through<br /><span class="text-muted"
                            >real-world work.</span
                        >
                    </h2>
                    <a
                        v-if="profile?.cv_id"
                        href="/cv"
                        class="text-link cv-link"
                        ><Icon name="download" :size="17" />Download full CV</a
                    >
                </div>
                <div class="timeline">
                    <article
                        v-for="experience in experiences"
                        :key="experience.id"
                        class="timeline-entry reveal"
                        :class="{ expanded: openExperience === experience.id }"
                    >
                        <button
                            :aria-expanded="openExperience === experience.id"
                            :aria-controls="'experience-' + experience.id"
                            @click="
                                openExperience =
                                    openExperience === experience.id
                                        ? null
                                        : experience.id
                            "
                        >
                            <span class="timeline-dot" /><span
                                ><span class="mono timeline-date">{{
                                    period(experience)
                                }}</span>
                                <h3>{{ experience.position }}</h3>
                                <span class="timeline-company"
                                    >{{ experience.company
                                    }}<template v-if="experience.location">
                                        · {{ experience.location }}</template
                                    ></span
                                ></span
                            ><Icon
                                name="plus"
                                class="timeline-toggle"
                                :size="20"
                            />
                        </button>
                        <div
                            v-show="openExperience === experience.id"
                            :id="'experience-' + experience.id"
                            class="timeline-content"
                        >
                            <div
                                class="prose"
                                v-html="experience.responsibilities"
                            />
                            <div
                                v-if="experience.achievements"
                                class="prose"
                                v-html="experience.achievements"
                            />
                            <a
                                v-if="experience.website"
                                :href="experience.website"
                                class="text-link"
                                target="_blank"
                                rel="noopener noreferrer"
                                >Company website</a
                            >
                        </div>
                    </article>
                </div>
            </div>
        </section>
        <section
            v-if="visible('education')"
            class="section container education-layout"
        >
            <div class="reveal">
                <p class="eyebrow">Education</p>
                <div
                    v-for="education in educations"
                    :key="education.id"
                    class="education-entry"
                >
                    <h3>{{ education.degree }}</h3>
                    <p class="text-muted">{{ education.institution }}</p>
                    <p class="mono">{{ education.period }}</p>
                    <div class="prose" v-html="education.achievements" />
                </div>
            </div>
            <div class="reveal">
                <p class="eyebrow">Certifications & training</p>
                <div
                    v-for="certification in certifications"
                    :key="certification.id"
                    class="certification-row"
                >
                    <div>
                        <h3>{{ certification.title }}</h3>
                        <p>
                            {{ certification.issuer
                            }}<template v-if="certification.issued_at">
                                ·
                                {{
                                    new Date(
                                        certification.issued_at + "T00:00:00",
                                    ).toLocaleDateString("en", {
                                        month: "short",
                                        year: "numeric",
                                    })
                                }}</template
                            >
                        </p>
                    </div>
                    <a
                        v-if="certification.credential_url"
                        :href="certification.credential_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="icon-button"
                        :aria-label="'Verify ' + certification.title"
                        ><Icon name="external" :size="18" /></a
                    ><a
                        v-else-if="certification.image"
                        :href="certification.image.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-link"
                        >Certificate</a
                    >
                </div>
            </div>
        </section>
        <section v-if="visible('ai')" class="ai-section">
            <div class="container ai-layout reveal">
                <div class="ai-mark">
                    <Icon name="terminal" :size="30" /><span class="mono"
                        >A MODERN WORKFLOW.<br />A HUMAN PERSPECTIVE.</span
                    >
                </div>
                <div>
                    <h2>{{ profile?.ai_heading }}</h2>
                    <p>{{ profile?.ai_description }}</p>
                </div>
            </div>
        </section>
        <section
            v-if="visible('contact')"
            id="contact"
            class="section container contact-layout"
        >
            <div class="reveal">
                <p class="eyebrow">Start a conversation</p>
                <h2>
                    Let’s build<br />something<br /><span class="text-accent"
                        >meaningful.</span
                    >
                </h2>
                <p class="contact-intro">
                    Have a business problem to solve or a project in mind? I’d
                    like to hear about it.
                </p>
                <a :href="'mailto:' + profile?.email" class="contact-email">{{
                    profile?.email
                }}</a>
                <div class="contact-socials">
                    <a
                        v-for="(url, name) in profile?.social_links"
                        :key="name"
                        :href="url"
                        target="_blank"
                        rel="noopener noreferrer"
                        ><Icon
                            :name="name === 'makopa' ? 'globe' : name"
                            :size="18"
                        />{{
                            name === "github"
                                ? "GitHub"
                                : name === "linkedin"
                                  ? "LinkedIn"
                                  : "Makopa"
                        }}</a
                    >
                </div>
            </div>
            <ContactForm :started-at="contactStartedAt" class="reveal" />
        </section>
    </PublicLayout>
</template>
