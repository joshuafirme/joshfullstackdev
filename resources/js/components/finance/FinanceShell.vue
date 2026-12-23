<script setup>
import { Link } from "@inertiajs/vue3";
import AdminLayout from "../../layouts/AdminLayout.vue";
import Icon from "../Icon.vue";
import { base } from "./format.mjs";
defineProps({ title: String, description: String });
</script>
<template>
    <AdminLayout :title="title"
        ><div class="workspace-wrap finance-wrap">
            <div class="finance-breadcrumb">
                <Icon name="lock" :size="13" /><Link :href="base"
                    >Finance Management</Link
                ><span>/</span><span>{{ title }}</span>
            </div>
            <div class="admin-page-heading">
                <div>
                    <h1>{{ title }}</h1>
                    <p v-if="description">{{ description }}</p>
                </div>
                <div class="flex flex-wrap gap-3 finance-actions">
                    <slot name="actions" />
                </div>
            </div>
            <slot /></div
    ></AdminLayout>
</template>
