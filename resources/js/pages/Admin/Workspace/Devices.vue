<script setup>
import { ref } from "vue";
import { useForm } from "@inertiajs/vue3";
import WorkspaceShell from "../../../components/workspace/WorkspaceShell.vue";
import DeviceCard from "../../../components/workspace/DeviceCard.vue";
import Pagination from "../../../components/Pagination.vue";
const props = defineProps({
    devices: Object,
    projects: Array,
    abilities: Array,
    pairingCode: String,
});
const form = useForm({ abilities: [...props.abilities] }),
    copyState = ref("");
async function copy() {
    try {
        await navigator.clipboard.writeText(props.pairingCode);
        copyState.value = "Pairing code copied";
    } catch {
        copyState.value = "Select and copy the code manually.";
    }
}
</script>
<template>
    <WorkspaceShell
        title="Connected devices"
        description="Pair trusted computers and grant access to individual development projects."
        ><div class="panel mb-6">
            <div class="panel-title">
                <h2>Pair a computer</h2>
                <span class="text-xs text-muted"
                    >Single use / expires in 5 minutes</span
                >
            </div>
            <form
                @submit.prevent="
                    form.post('/admin/workspace/devices/pair', {
                        preserveScroll: true,
                    })
                "
            >
                <div class="flex flex-wrap gap-6 mb-5">
                    <label
                        v-for="ability in abilities"
                        :key="ability"
                        class="text-xs flex items-center gap-2"
                        ><input
                            v-model="form.abilities"
                            :value="ability"
                            type="checkbox"
                        />{{ ability }}</label
                    >
                </div>
                <p
                    v-for="(error, key) in form.errors"
                    :key="key"
                    class="field-error"
                >
                    {{ error }}
                </p>
                <button
                    class="button button-primary button-small"
                    :disabled="form.processing"
                >
                    Generate pairing code
                </button>
            </form>
            <div v-if="pairingCode" class="workspace-notice mt-5">
                <p class="text-xs text-muted mb-2">
                    Enter this code into the connector's interactive setup
                    prompt. Do not put it in a command line or share it.
                </p>
                <div class="flex flex-wrap gap-4 items-center">
                    <code class="font-mono break-all select-all">{{
                        pairingCode
                    }}</code
                    ><button class="text-xs text-accent" @click="copy">
                        Copy code
                    </button>
                </div>
                <p v-if="copyState" role="status" class="text-xs mt-2">
                    {{ copyState }}
                </p>
            </div>
        </div>
        <div class="grid gap-6">
            <DeviceCard
                v-for="device in devices.data"
                :key="
                    device.id +
                    '-' +
                    device.updated_at +
                    '-' +
                    device.active_tokens
                "
                :device="device"
                :projects="projects"
            />
            <p v-if="!devices.data.length" class="panel workspace-empty">
                No devices registered. Generate a pairing code, then run the
                connector's setup command on your computer.
            </p>
        </div>
        <Pagination :links="devices.links"
    /></WorkspaceShell>
</template>
