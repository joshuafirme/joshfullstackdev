<script setup>
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import Icon from "../../components/Icon.vue";
const page = usePage(),
    form = useForm({ email: "", password: "", remember: false });
function submit() {
    form.post("/admin/login", { onFinish: () => form.reset("password") });
}
</script>
<template>
    <Head
        ><title>Sign in — Content Studio</title
        ><meta name="robots" content="noindex,nofollow"
    /></Head>
    <div class="login-page">
        <div class="login-intro">
            <Link href="/" class="wordmark"
                >{{ page.props.profile?.name
                }}<span class="wordmark-dot">.</span></Link
            >
            <div>
                <p class="eyebrow">Behind the scenes</p>
                <h1>A considered space<br />for your work.</h1>
                <p>
                    Manage the projects, stories, and details that make this
                    portfolio yours.
                </p>
            </div>
            <span class="mono text-muted">PORTFOLIO / CONTENT STUDIO</span>
        </div>
        <div class="login-content">
            <form class="login-form" @submit.prevent="submit">
                <p class="eyebrow">
                    <Icon name="lock" :size="16" />Content studio
                </p>
                <h2>Welcome back.</h2>
                <p>Sign in to manage your portfolio.</p>
                <div class="field">
                    <label for="login-email">Email address</label
                    ><input
                        id="login-email"
                        v-model="form.email"
                        type="email"
                        autocomplete="username"
                        required
                        autofocus
                    />
                    <p
                        v-if="form.errors.email"
                        class="field-error"
                        role="alert"
                    >
                        {{ form.errors.email }}
                    </p>
                </div>
                <div class="field">
                    <label for="login-password">Password</label
                    ><input
                        id="login-password"
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        required
                    />
                    <p v-if="form.errors.password" class="field-error">
                        {{ form.errors.password }}
                    </p>
                </div>
                <label class="checkbox-field"
                    ><input v-model="form.remember" type="checkbox" />Remember
                    this device</label
                ><button
                    class="button button-primary"
                    :disabled="form.processing"
                >
                    <Icon
                        v-if="form.processing"
                        name="loader"
                        class="spin"
                        :size="17"
                    />{{ form.processing ? "Signing in…" : "Sign in" }}</button
                ><Link href="/" class="text-link mt-7"
                    >Return to portfolio</Link
                >
            </form>
        </div>
    </div>
</template>
