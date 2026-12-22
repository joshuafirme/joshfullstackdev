<script setup>
import { usePage, Link } from "@inertiajs/vue3";
import { computed, ref, onMounted, onUnmounted } from "vue";
import Icon from "../components/Icon.vue";
const page = usePage(),
    profile = computed(() => page.props.profile),
    settings = computed(() => page.props.settings);
const menu = ref(null),
    menuButton = ref(null),
    showScrollTop = ref(false);
const nav = [
    ["Home", "/"],
    ["About", "/#about"],
    ["Projects", "/projects"],
    ["Experience", "/#experience"],
    ["Contact", "/#contact"],
];
const visibleNav = computed(() =>
    nav.filter(
        ([label]) =>
            !(settings.value?.hidden_sections || []).includes(
                label.toLowerCase(),
            ),
    ),
);
function closeMenu() {
    menu.value?.close();
    menuButton.value?.focus();
}
function updateScrollPosition() {
    showScrollTop.value = window.scrollY > 400;
}
function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches
            ? "instant"
            : "smooth",
    });
}
let observer;
onMounted(() => {
    updateScrollPosition();
    window.addEventListener("scroll", updateScrollPosition, { passive: true });
    observer = new IntersectionObserver(
        (entries) =>
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    observer.unobserve(entry.target);
                }
            }),
        { threshold: 0.08 },
    );
    document.querySelectorAll(".reveal").forEach((el) => {
        el.classList.add("reveal-ready");
        observer.observe(el);
    });
    if (settings.value?.analytics_domain && settings.value?.analytics_url) {
        const script = document.createElement("script");
        script.defer = true;
        script.dataset.domain = settings.value.analytics_domain;
        script.src = settings.value.analytics_url;
        document.head.appendChild(script);
    }
});
onUnmounted(() => {
    observer?.disconnect();
    window.removeEventListener("scroll", updateScrollPosition);
});
</script>
<template>
    <a class="skip-link" href="#main">Skip to content</a>
    <div class="public-shell">
        <header class="site-header">
            <div class="container header-inner">
                <Link
                    href="/"
                    class="wordmark"
                    :aria-label="profile?.name + ' home'"
                    ><img
                        v-if="settings?.logo_id"
                        :src="'/media/' + settings.logo_id"
                        :alt="settings.site_name"
                        class="logo-image"
                    /><template v-else
                        >{{ profile?.name
                        }}<span class="wordmark-dot">.</span></template
                    ></Link
                >
                <nav class="desktop-nav" aria-label="Main navigation">
                    <Link
                        v-for="[label, url] in visibleNav"
                        :key="label"
                        :href="url"
                        :class="{
                            active:
                                label === 'Projects'
                                    ? page.url.startsWith('/projects')
                                    : label === 'Home' && page.url === '/',
                        }"
                        >{{ label }}</Link
                    >
                </nav>
                <a
                    v-if="profile?.cv_id"
                    href="/cv"
                    class="button button-small button-outline header-cv"
                    ><Icon name="download" :size="15" /> Download CV</a
                >
                <button
                    ref="menuButton"
                    class="icon-button mobile-toggle"
                    aria-label="Open navigation"
                    aria-haspopup="dialog"
                    @click="menu.showModal()"
                >
                    <Icon name="menu" />
                </button>
            </div>
        </header>
        <dialog
            ref="menu"
            class="mobile-menu"
            aria-label="Mobile navigation"
            @click="
                (e) => {
                    if (e.target === menu) closeMenu();
                }
            "
        >
            <div class="mobile-menu-inner">
                <div class="flex items-center justify-between">
                    <span class="wordmark">{{ profile?.name }}.</span
                    ><button
                        class="icon-button"
                        aria-label="Close navigation"
                        @click="closeMenu"
                    >
                        <Icon name="x" />
                    </button>
                </div>
                <nav aria-label="Mobile">
                    <Link
                        v-for="[label, url] in visibleNav"
                        :key="label"
                        :href="url"
                        @click="closeMenu"
                        >{{ label }}</Link><a
                        v-if="profile?.cv_id"
                        href="/cv"
                        @click="closeMenu"
                        >Download CV</a
                    >
                </nav>
                <div class="flex gap-4">
                    <a
                        v-for="(url, name) in profile?.social_links"
                        :key="name"
                        :href="url"
                        target="_blank"
                        rel="noopener noreferrer"
                        :aria-label="name"
                        class="icon-button"
                        ><Icon :name="name === 'makopa' ? 'globe' : name"
                    /></a>
                </div>
            </div>
        </dialog>
        <main id="main"><slot /></main>
        <footer class="site-footer">
            <div class="container">
                <div class="footer-top">
                    <Link href="/" class="wordmark"
                        >{{ profile?.name
                        }}<span class="wordmark-dot">.</span></Link
                    >
                    <p>{{ settings?.footer_content }}</p>
                    <div class="flex gap-3">
                        <a
                            v-for="(url, name) in profile?.social_links"
                            :key="name"
                            :href="url"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="name"
                            class="icon-button"
                            ><Icon
                                :name="name === 'makopa' ? 'globe' : name"
                                :size="18"
                        /></a>
                    </div>
                </div>
                <div class="footer-bottom">
                    <span
                        >© {{ new Date().getFullYear() }}
                        {{ profile?.name }}</span
                    ><span>{{ profile?.location }}</span
                    ><a href="#main">Back to top</a>
                </div>
            </div>
        </footer>
        <Transition name="scroll-top">
            <button
                v-if="showScrollTop"
                type="button"
                class="scroll-top"
                aria-label="Back to top"
                title="Back to top"
                @click="scrollToTop"
            >
                <Icon name="chevron-down" :size="22" class="rotate-180" />
            </button>
        </Transition>
    </div>
</template>
