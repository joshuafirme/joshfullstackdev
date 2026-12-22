<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from "vue";
import { Head, Link, usePage, router } from "@inertiajs/vue3";
import Icon from "../components/Icon.vue";
const props = defineProps({ title: String });
const page = usePage(),
    collapsed = ref(false),
    mobileOpen = ref(false),
    mobile = ref(false),
    sidebar = ref(null),
    toggle = ref(null),
    dismissed = ref(false);
const nav = computed(() => page.props.admin?.navigation || []);
const icon = (name) =>
    ({
        "skill-categories": "layers",
        skills: "code",
        "project-categories": "projects",
        profile: "profile",
        experiences: "experiences",
        educations: "educations",
        certifications: "certifications",
        settings: "settings",
    })[name] || "file";
watch(
    () => page.props.flash,
    () => (dismissed.value = false),
);
let match;
function resize() {
    mobile.value = match.matches;
}
function toggleSidebar() {
    if (mobile.value) {
        mobileOpen.value = !mobileOpen.value;
        if (mobileOpen.value) {
            setTimeout(() => sidebar.value?.querySelector("a")?.focus(), 0);
        }
    } else {
        collapsed.value = !collapsed.value;
        localStorage.setItem("studio-collapsed", String(collapsed.value));
    }
}
function closeSidebar() {
    mobileOpen.value = false;
    toggle.value?.focus();
}
function key(event) {
    if (event.key === "Escape" && mobileOpen.value) closeSidebar();
}
onMounted(() => {
    match = window.matchMedia("(max-width:900px)");
    resize();
    match.addEventListener("change", resize);
    collapsed.value = localStorage.getItem("studio-collapsed") === "true";
    window.addEventListener("keydown", key);
});
onUnmounted(() => {
    match?.removeEventListener("change", resize);
    window.removeEventListener("keydown", key);
});
</script>
<template>
    <Head
        ><title>{{ title }} — Content Studio</title
        ><meta name="robots" content="noindex,nofollow"
    /></Head>
    <a href="#admin-main" class="skip-link">Skip to content</a>
    <div
        class="admin-shell"
        :class="{
            'sidebar-collapsed': collapsed,
            'admin-mobile-open': mobileOpen,
        }"
    >
        <button
            v-if="mobileOpen"
            class="mobile-admin-shade"
            aria-label="Close sidebar"
            @click="closeSidebar"
        />
        <aside
            ref="sidebar"
            class="admin-sidebar"
            aria-label="Content studio navigation"
            :inert="mobile && !mobileOpen"
        >
            <Link href="/admin" class="admin-brand"
                ><div class="admin-brand-mark">JF</div>
                <div>
                    <strong>{{ page.props.settings?.site_name }}</strong><small
                        >Content studio</small
                    >
                </div></Link
            >
            <nav class="sidebar-nav">
                <Link
                    href="/admin"
                    :class="{ active: page.url === '/admin' }"
                    title="Dashboard"
                    @click="mobileOpen = false"
                    ><Icon name="dashboard" :size="18" /><span
                        >Dashboard</span
                    ></Link
                >
                <div class="sidebar-label">Portfolio</div>
                <Link
                    href="/admin/projects"
                    :class="{ active: page.url.startsWith('/admin/projects') }"
                    title="Projects"
                    @click="mobileOpen = false"
                    ><Icon name="projects" :size="18" /><span
                        >Projects</span
                    ></Link
                >
                <Link
                    v-for="item in nav.filter((n) => n.key !== 'settings')"
                    :key="item.key"
                    :href="'/admin/content/' + item.key"
                    :class="{
                        active: page.url.includes('/content/' + item.key),
                    }"
                    :title="item.label"
                    @click="mobileOpen = false"
                    ><Icon :name="icon(item.key)" :size="18" /><span>{{
                        item.label
                    }}</span></Link
                >
                <div class="sidebar-label">Developer Workspace</div>
                <Link
                    v-for="item in [
                        ['Overview', '/admin/workspace', 'dashboard'],
                        [
                            'Dev Projects',
                            '/admin/workspace/records/projects',
                            'projects',
                        ],
                        [
                            'Conversations',
                            '/admin/workspace/conversations',
                            'terminal',
                        ],
                        [
                            'Knowledge Base',
                            '/admin/workspace/records/knowledge',
                            'file',
                        ],
                        [
                            'Project Handoffs',
                            '/admin/workspace/records/handoffs',
                            'workflow',
                        ],
                        [
                            'Development Tasks',
                            '/admin/workspace/records/tasks',
                            'check',
                        ],
                        [
                            'Connected Devices',
                            '/admin/workspace/devices',
                            'server',
                        ],
                        ['Sync Logs', '/admin/workspace/sync-logs', 'list'],
                        [
                            'Workspace Settings',
                            '/admin/workspace/settings',
                            'lock',
                        ],
                    ]"
                    :key="item[1]"
                    :href="item[1]"
                    :title="item[0]"
                    :class="{
                        active:
                            item[1] === '/admin/workspace'
                                ? page.url === item[1]
                                : page.url.startsWith(item[1]),
                    }"
                    @click="mobileOpen = false"
                    ><Icon :name="item[2]" :size="18" /><span>{{
                        item[0]
                    }}</span></Link
                >
                <div class="sidebar-label">Manage</div>
                <Link
                    href="/admin/media"
                    :class="{ active: page.url.startsWith('/admin/media') }"
                    title="Media library"
                    @click="mobileOpen = false"
                    ><Icon name="image" :size="18" /><span
                        >Media library</span
                    ></Link
                >
                <Link
                    href="/admin/inquiries"
                    :class="{ active: page.url.startsWith('/admin/inquiries') }"
                    title="Contact inquiries"
                    @click="mobileOpen = false"
                    ><Icon name="mail" :size="18" /><span>Inquiries</span
                    ><span
                        v-if="page.props.admin?.unread"
                        class="sidebar-count"
                        >{{ page.props.admin.unread }}</span
                    ></Link
                >
                <Link
                    href="/admin/content/settings"
                    :class="{ active: page.url.includes('/content/settings') }"
                    title="Website settings"
                    @click="mobileOpen = false"
                    ><Icon name="settings" :size="18" /><span
                        >Website settings</span
                    ></Link
                >
                <Link
                    href="/admin/account"
                    :class="{ active: page.url === '/admin/account' }"
                    title="Account security"
                    @click="mobileOpen = false"
                    ><Icon name="shield" :size="18" /><span
                        >Account & security</span
                    ></Link
                >
            </nav>
            <div class="sidebar-bottom">
                <a href="/" target="_blank" rel="noopener" title="View website"
                    ><Icon name="external" :size="17" /><span
                        >View website</span
                    ></a
                ><Link
                    href="/admin/logout"
                    method="post"
                    as="button"
                    class="button button-quiet button-small"
                    title="Sign out"
                    ><Icon name="logout" :size="17" /><span
                        >Sign out</span
                    ></Link
                >
            </div>
        </aside>
        <div class="admin-main">
            <header class="admin-topbar">
                <div class="flex items-center gap-4">
                    <button
                        ref="toggle"
                        class="icon-button"
                        :aria-label="
                            mobile
                                ? 'Toggle navigation'
                                : collapsed
                                  ? 'Expand sidebar'
                                  : 'Collapse sidebar'
                        "
                        :aria-expanded="mobile ? mobileOpen : !collapsed"
                        @click="toggleSidebar"
                    >
                        <Icon
                            :name="collapsed ? 'expand' : 'collapse'"
                            :size="19"
                        />
                    </button>
                    <nav class="breadcrumbs" aria-label="Breadcrumb">
                        <Link href="/admin">Studio</Link><span>/</span
                        ><span>{{ title }}</span>
                    </nav>
                </div>
                <div class="admin-topbar-right">
                    <Link
                        href="/admin/inquiries"
                        class="icon-button"
                        :aria-label="
                            (page.props.admin?.unread || 0) +
                            ' unread inquiries'
                        "
                        ><Icon name="mail" :size="18" /></Link
                    ><span class="text-muted text-xs">{{
                        page.props.auth?.user?.name
                    }}</span>
                    <div class="admin-avatar">
                        {{
                            page.props.auth?.user?.name
                                ?.split(" ")
                                .map((x) => x[0])
                                .slice(0, 2)
                                .join("")
                        }}
                    </div>
                </div>
            </header>
            <main id="admin-main" class="admin-content">
                <div
                    v-if="
                        !dismissed &&
                        (page.props.flash?.success || page.props.flash?.error)
                    "
                    class="flash-message"
                    :class="{ error: page.props.flash.error }"
                    role="status"
                >
                    <span>{{
                        page.props.flash.success || page.props.flash.error
                    }}</span><button
                        aria-label="Dismiss notification"
                        class="icon-button"
                        @click="dismissed = true"
                    >
                        <Icon name="x" :size="16" />
                    </button>
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
