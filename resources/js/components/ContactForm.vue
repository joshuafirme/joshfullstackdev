<script setup>
import { useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import Icon from "./Icon.vue";
const props = defineProps({ startedAt: Number });
const sent = ref(false),
    failure = ref("");
const form = useForm({
    name: "",
    email: "",
    subject: "",
    message: "",
    website: "",
    started_at: props.startedAt,
});
function submit() {
    sent.value = false;
    failure.value = "";
    form.post("/contact", {
        preserveScroll: true,
        onNetworkError: () => {
            failure.value =
                "Connection interrupted. Please try again, or email me directly.";
            return false;
        },
        onHttpException: () => {
            failure.value =
                "Your message could not be sent. Please try again later, or email me directly.";
            return false;
        },
        onSuccess: () => {
            sent.value = true;
            form.reset("name", "email", "subject", "message");
        },
        onError: () => {
            sent.value = false;
        },
    });
}
</script>
<template>
    <form class="contact-form" @submit.prevent="submit">
        <p v-if="failure" class="flash-message error" role="alert">
            {{ failure }}
        </p>
        <div v-if="sent" class="success-message" role="status">
            <Icon name="circle-check" /> Your message is on its way. I’ll get
            back to you by email.
        </div>
        <div class="form-row">
            <div class="field">
                <label for="contact-name">Your name</label
                ><input
                    id="contact-name"
                    v-model="form.name"
                    name="name"
                    autocomplete="name"
                    placeholder="Alex Rivera"
                    required
                    maxlength="150"
                    :aria-invalid="!!form.errors.name"
                    aria-describedby="error-name"
                />
                <p v-if="form.errors.name" id="error-name" class="field-error">
                    {{ form.errors.name }}
                </p>
            </div>
            <div class="field">
                <label for="contact-email">Email address</label
                ><input
                    id="contact-email"
                    v-model="form.email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    placeholder="alex@company.com"
                    required
                    maxlength="255"
                    :aria-invalid="!!form.errors.email"
                    aria-describedby="error-email"
                />
                <p
                    v-if="form.errors.email"
                    id="error-email"
                    class="field-error"
                >
                    {{ form.errors.email }}
                </p>
            </div>
        </div>
        <div class="field">
            <label for="contact-subject">What do you have in mind?</label
            ><input
                id="contact-subject"
                v-model="form.subject"
                name="subject"
                placeholder="A project, a collaboration, an interesting challenge…"
                required
                maxlength="200"
                :aria-invalid="!!form.errors.subject"
                aria-describedby="error-subject"
            />
            <p
                v-if="form.errors.subject"
                id="error-subject"
                class="field-error"
            >
                {{ form.errors.subject }}
            </p>
        </div>
        <div class="field">
            <label for="contact-message">Tell me a little more</label
            ><textarea
                id="contact-message"
                v-model="form.message"
                name="message"
                rows="5"
                minlength="20"
                maxlength="5000"
                placeholder="The problem you’re solving, your goals, and how I can help."
                required
                :aria-invalid="!!form.errors.message"
                aria-describedby="error-message"
            />
            <p
                v-if="form.errors.message"
                id="error-message"
                class="field-error"
            >
                {{ form.errors.message }}
            </p>
        </div>
        <div class="honeypot" aria-hidden="true">
            <label for="website">Website</label
            ><input
                id="website"
                v-model="form.website"
                tabindex="-1"
                autocomplete="off"
            />
        </div>
        <div class="form-submit">
            <p>Your details are used only to respond to this inquiry.</p>
            <button
                class="button button-primary"
                type="submit"
                :disabled="form.processing"
            >
                <Icon
                    v-if="form.processing"
                    name="loader"
                    class="spin"
                    :size="17"
                />{{ form.processing ? "Sending…" : "Send message" }}
            </button>
        </div>
        <p v-if="form.errors.website" class="field-error" role="alert">
            Unable to send. Please leave the website field empty.
        </p>
    </form>
</template>
