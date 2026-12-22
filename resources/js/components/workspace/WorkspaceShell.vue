<script setup>
import { Link } from "@inertiajs/vue3";
import AdminLayout from "../../layouts/AdminLayout.vue";
import Icon from "../Icon.vue";
defineProps({ title: String, description: String });
</script>
<template>
    <AdminLayout :title="title"
        ><div class="workspace-wrap">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
                <div class="flex items-center gap-2 text-xs text-muted">
                    <Icon name="lock" :size="14" /><Link href="/admin/workspace"
                        >Private workspace</Link
                    ><span>/</span><span>{{ title }}</span>
                </div>
                <Link
                    href="/admin/workspace/instructions"
                    class="text-xs text-accent inline-flex items-center gap-2"
                    ><Icon name="help" :size="15" />Sync instructions</Link
                >
            </div>
            <div class="admin-page-heading">
                <div>
                    <h1>{{ title }}</h1>
                    <p v-if="description">{{ description }}</p>
                </div>
                <div class="flex flex-wrap gap-3"><slot name="actions" /></div>
            </div>
            <slot /></div
    ></AdminLayout>
</template>
