<script setup>
import { ref } from "vue";
import Icon from "./Icon.vue";
defineProps({ images: Array, title: String });
const dialog = ref(null),
    index = ref(0);
function open(i) {
    index.value = i;
    dialog.value.showModal();
}
function key(event, images) {
    if (event.key === "ArrowRight") {
        index.value = (index.value + 1) % images.length;
    }
    if (event.key === "ArrowLeft") {
        index.value = (index.value - 1 + images.length) % images.length;
    }
}
</script>
<template>
    <div class="project-gallery">
        <button
            v-for="(image, i) in images"
            :key="image.id"
            class="gallery-thumbnail"
            :aria-label="
                'Enlarge ' + (image.alt || title + ' image ' + (i + 1))
            "
            @click="open(i)"
        >
            <img
                :src="image.url"
                :alt="image.alt || title + ' project image'"
                loading="lazy"
                :width="image.width"
                :height="image.height"
            />
        </button>
    </div>
    <dialog
        ref="dialog"
        class="gallery-dialog"
        aria-label="Project image gallery"
        @keydown="key($event, images)"
        @click="
            (e) => {
                if (e.target === dialog) dialog.close();
            }
        "
    >
        <button
            class="gallery-close icon-button"
            aria-label="Close gallery"
            @click="dialog.close()"
        >
            <Icon name="x" /></button
        ><template v-if="images[index]"
            ><img :src="images[index].url" :alt="images[index].alt || title" />
            <div class="gallery-controls">
                <button
                    class="button button-outline"
                    @click="index = (index - 1 + images.length) % images.length"
                >
                    Previous</button
                ><span class="mono">{{ index + 1 }} / {{ images.length }}</span
                ><button
                    class="button button-outline"
                    @click="index = (index + 1) % images.length"
                >
                    Next
                </button>
            </div>
            <p>{{ images[index].alt }}</p></template
        >
    </dialog>
</template>
