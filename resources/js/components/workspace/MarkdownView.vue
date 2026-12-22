<script setup>
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from "vue";
const props = defineProps({ html: String });
const root = ref(null);
let cleanups = [];
async function attach() {
    await nextTick();
    cleanups.forEach((fn) => fn());
    cleanups = [];
    root.value?.querySelectorAll("pre").forEach((pre) => {
        const code = pre.querySelector("code");
        if (!code) return;
        const button = document.createElement("button");
        button.type = "button";
        button.className = "workspace-code-copy";
        button.textContent = "Copy code";
        const click = async () => {
            try {
                await navigator.clipboard.writeText(code.textContent);
                button.textContent = "Copied";
            } catch {
                button.textContent = "Copy unavailable";
            }
        };
        button.addEventListener("click", click);
        pre.appendChild(button);
        cleanups.push(() => {
            button.removeEventListener("click", click);
            button.remove();
        });
    });
}
onMounted(attach);
watch(() => props.html, attach);
onBeforeUnmount(() => cleanups.forEach((fn) => fn()));
</script>
<template><div ref="root" class="workspace-markdown" v-html="html" /></template>
