<script setup>
import { Link } from "@inertiajs/vue3";
defineProps({ links: Array });
function text(label) {
    return label.replace(/&laquo;|&raquo;|\u00ab|\u00bb/g, "").trim();
}
</script>
<template>
    <nav v-if="links?.length > 3" class="pagination" aria-label="Pagination">
        <template v-for="(link, i) in links" :key="i"
            ><Link
                v-if="link.url"
                :href="link.url"
                :class="{ active: link.active }"
                :aria-current="link.active ? 'page' : undefined"
                preserve-scroll
                >{{ text(link.label) }}</Link
            ><span v-else aria-disabled="true">{{
                text(link.label)
            }}</span></template
        >
    </nav>
</template>
