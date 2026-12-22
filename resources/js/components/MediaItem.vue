<script setup>
import { ref } from "vue";
import { useForm, router } from "@inertiajs/vue3";
import Icon from "./Icon.vue";
import ConfirmDialog from "./ConfirmDialog.vue";
const props = defineProps({ media: Object }),
    confirm = ref(null),
    form = useForm({ name: props.media.name, alt: props.media.alt || "" });
</script>
<template>
    <article class="media-item">
        <a
            :href="media.url"
            target="_blank"
            rel="noopener"
            class="media-item-preview"
            :aria-label="'Preview ' + media.name"
            ><img
                v-if="media.mime_type.startsWith('image/')"
                :src="media.url"
                :alt="media.alt || ''"
                loading="lazy" /><Icon
                v-else
                name="file"
                :size="55"
                class="text-muted"
        /></a>
        <form
            class="media-item-body"
            @submit.prevent="
                form.patch('/admin/media/' + media.id, { preserveScroll: true })
            "
        >
            <h3>{{ media.name }}</h3>
            <p>
                {{ media.mime_type }} ·
                {{ (media.size / 1024).toFixed(0) }} KB<template
                    v-if="media.width"
                >
                    · {{ media.width }} × {{ media.height }}</template
                >
            </p>
            <div class="field">
                <label :for="'media-name-' + media.id">File label</label
                ><input
                    :id="'media-name-' + media.id"
                    v-model="form.name"
                    maxlength="255"
                    required
                />
            </div>
            <div class="field">
                <label :for="'media-alt-' + media.id">Alternative text</label
                ><input
                    :id="'media-alt-' + media.id"
                    v-model="form.alt"
                    maxlength="255"
                />
            </div>
            <p
                v-for="(error, key) in form.errors"
                :key="key"
                class="field-error"
            >
                {{ error }}
            </p>
            <div class="media-item-actions">
                <button
                    class="button button-outline button-small"
                    :disabled="form.processing"
                >
                    {{ form.processing ? "Saving…" : "Save details" }}</button
                ><button
                    type="button"
                    class="icon-button"
                    aria-label="Delete media"
                    @click="confirm.open()"
                >
                    <Icon name="trash" :size="17" />
                </button>
            </div>
        </form>
        <ConfirmDialog
            ref="confirm"
            title="Delete this file?"
            message="Unused files are permanently deleted. Files referenced by content are protected."
            @confirm="
                router.delete('/admin/media/' + media.id, {
                    preserveScroll: true,
                })
            "
        />
    </article>
</template>
