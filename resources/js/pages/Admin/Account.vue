<script setup>
import { useForm } from "@inertiajs/vue3";
import AdminLayout from "../../layouts/AdminLayout.vue";
import Icon from "../../components/Icon.vue";
const form = useForm({
    current_password: "",
    password: "",
    password_confirmation: "",
});
function submit() {
    form.put("/admin/account", {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>
<template>
    <AdminLayout title="Account & security"
        ><div class="admin-page-heading">
            <div>
                <h1>Account & security</h1>
                <p>Keep your administrator account protected.</p>
            </div>
        </div>
        <form class="panel max-w-xl" @submit.prevent="submit">
            <h2 class="mb-6">Change password</h2>
            <div class="field">
                <label for="current-password">Current password</label
                ><input
                    id="current-password"
                    v-model="form.current_password"
                    type="password"
                    autocomplete="current-password"
                    required
                />
                <p class="field-error">{{ form.errors.current_password }}</p>
            </div>
            <div class="field">
                <label for="new-password">New password</label
                ><input
                    id="new-password"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                    minlength="12"
                    required
                />
                <p class="field-help">
                    At least 12 characters with uppercase and lowercase letters
                    and numbers.
                </p>
                <p class="field-error">{{ form.errors.password }}</p>
            </div>
            <div class="field">
                <label for="confirm-password">Confirm new password</label
                ><input
                    id="confirm-password"
                    v-model="form.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                />
            </div>
            <button class="button button-primary" :disabled="form.processing">
                <Icon name="shield" :size="17" />{{
                    form.processing ? "Updating…" : "Update password"
                }}
            </button>
        </form></AdminLayout
    >
</template>
