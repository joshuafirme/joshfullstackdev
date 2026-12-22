<script setup>
import { reactive } from "vue";
import { router } from "@inertiajs/vue3";
import AdminLayout from "../../layouts/AdminLayout.vue";
import UploadZone from "../../components/UploadZone.vue";
import MediaItem from "../../components/MediaItem.vue";
import Pagination from "../../components/Pagination.vue";
import Icon from "../../components/Icon.vue";
const props = defineProps({ media: Object, filters: Object }),
    form = reactive({
        search: props.filters.search || "",
        type: props.filters.type || "",
    });
function filter() {
    router.get("/admin/media", form, {
        preserveState: true,
        preserveScroll: true,
    });
}
</script>
<template>
    <AdminLayout title="Media library"
        ><div class="admin-page-heading">
            <div>
                <h1>Media library</h1>
                <p>
                    Upload once. Reuse across your portfolio. Images are resized
                    and optimized as WebP.
                </p>
            </div>
        </div>
        <UploadZone />
        <form class="admin-toolbar" @submit.prevent="filter">
            <div class="admin-filter-form">
                <div class="search-field">
                    <Icon name="search" :size="17" /><input
                        v-model="form.search"
                        aria-label="Search media"
                        type="search"
                        placeholder="Search files…"
                    />
                </div>
                <select
                    v-model="form.type"
                    aria-label="File type"
                    @change="filter"
                >
                    <option value="">All files</option>
                    <option value="image">Images</option>
                    <option value="document">PDF documents</option></select
                ><button class="button button-outline button-small">
                    Search
                </button>
            </div>
        </form>
        <div v-if="media.data.length" class="media-library-grid">
            <MediaItem
                v-for="item in media.data"
                :key="item.id"
                :media="item"
            />
        </div>
        <div v-else class="empty-state">
            <Icon name="image" :size="32" />
            <p>No files found. Upload your first asset above.</p>
        </div>
        <Pagination :links="media.links"
    /></AdminLayout>
</template>
