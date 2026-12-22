<script setup>
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
defineProps({ seo: Object, project: Object });
const page = usePage();
const schema = computed(() =>
    JSON.stringify({
        "@context": "https://schema.org",
        "@type": "Person",
        name: page.props.profile?.name,
        jobTitle: page.props.profile?.headline,
        url: page.props.seo?.canonical,
        sameAs: Object.values(page.props.profile?.social_links || {}).filter(
            Boolean,
        ),
        address: { "@type": "PostalAddress", addressCountry: "PH" },
    }).replace(/</g, "\\u003c"),
);
</script>
<template>
    <Head>
        <title>{{ seo?.title || page.props.settings?.site_name }}</title>
        <meta
            head-key="description"
            name="description"
            :content="seo?.description || page.props.settings?.seo_description"
        />
        <link
            v-if="seo?.canonical"
            head-key="canonical"
            rel="canonical"
            :href="seo.canonical"
        />
        <meta
            head-key="robots"
            name="robots"
            :content="seo?.noindex ? 'noindex, nofollow' : 'index, follow'"
        />
        <meta head-key="og:title" property="og:title" :content="seo?.title" />
        <meta
            head-key="og:description"
            property="og:description"
            :content="seo?.description"
        />
        <meta head-key="og:url" property="og:url" :content="seo?.canonical" />
        <meta
            head-key="og:type"
            property="og:type"
            :content="project ? 'article' : 'website'"
        />
        <meta head-key="og:image" property="og:image" :content="seo?.image" />
        <meta
            head-key="twitter:card"
            name="twitter:card"
            content="summary_large_image"
        />
        <component
            :is="'script'"
            head-key="schema"
            type="application/ld+json"
            v-text="schema"
        />
    </Head>
</template>
