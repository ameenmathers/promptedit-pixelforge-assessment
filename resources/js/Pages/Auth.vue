<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
const props = defineProps({ mode: String });
const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    remember: false,
});
const submit = () =>
    form.post(props.mode === "register" ? "/register" : "/login", {
        onFinish: () => form.reset("password", "password_confirmation"),
    });
</script>

<template>
    <Head :title="mode === 'register' ? 'Create your workspace' : 'Sign in'" />
    <div class="auth-page">
        <section class="auth-intro">
            <div class="wordmark">
                Stillframe<span class="brand-dot" aria-hidden="true"></span>
            </div>
            <div>
                <h1>Make room<br />for an idea.</h1>
                <p>
                    Create an image, follow it from prompt to result, and see
                    exactly what it costs.
                </p>
                <div class="auth-principle">
                    <span>Before</span>
                    <p>An estimate before you start.</p>
                </div>
                <div class="auth-principle">
                    <span>After</span>
                    <p>A clear price when it’s done.</p>
                </div>
                <div class="auth-principle">
                    <span>If it fails</span>
                    <p>Failed generations are always free.</p>
                </div>
            </div>
            <p class="auth-foot">A Pixelforge assessment workspace.</p>
        </section>
        <main class="auth-form-wrap">
            <div class="auth-form">
                <h2>
                    {{
                        mode === "register"
                            ? "Create your workspace"
                            : "Welcome back"
                    }}
                </h2>
                <p>
                    {{
                        mode === "register"
                            ? "Start with $5 in demo credits. No payment details needed."
                            : "Sign in to your images and generation history."
                    }}
                </p>
                <form @submit.prevent="submit">
                    <div v-if="mode === 'register'" class="field">
                        <label for="name">Name</label
                        ><input
                            id="name"
                            v-model="form.name"
                            autocomplete="name"
                            required
                            maxlength="100"
                            :aria-invalid="!!form.errors.name"
                        />
                        <p v-if="form.errors.name" class="field-error">
                            {{ form.errors.name }}
                        </p>
                    </div>
                    <div class="field">
                        <label for="email">Email address</label
                        ><input
                            id="email"
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            required
                            :aria-invalid="!!form.errors.email"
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
                        <label for="password">Password</label
                        ><input
                            id="password"
                            v-model="form.password"
                            type="password"
                            :autocomplete="
                                mode === 'register'
                                    ? 'new-password'
                                    : 'current-password'
                            "
                            :minlength="mode === 'register' ? 10 : undefined"
                            required
                            :aria-invalid="!!form.errors.password"
                        />
                        <p v-if="form.errors.password" class="field-error">
                            {{ form.errors.password }}
                        </p>
                        <small v-else-if="mode === 'register'"
                            >Use at least 10 characters.</small
                        >
                    </div>
                    <div v-if="mode === 'register'" class="field">
                        <label for="password_confirmation"
                            >Confirm password</label
                        ><input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                        />
                    </div>
                    <label v-else class="check-label"
                        ><input v-model="form.remember" type="checkbox" />Keep
                        me signed in</label
                    >
                    <button class="primary full" :disabled="form.processing">
                        {{
                            form.processing
                                ? "Please wait…"
                                : mode === "register"
                                  ? "Create workspace"
                                  : "Sign in"
                        }}
                    </button>
                </form>
                <p class="auth-switch">
                    {{
                        mode === "register"
                            ? "Already have a workspace?"
                            : "New to Stillframe?"
                    }}
                    <Link
                        :href="mode === 'register' ? '/login' : '/register'"
                        >{{
                            mode === "register"
                                ? "Sign in"
                                : "Create an account"
                        }}</Link
                    >
                </p>
                <p class="auth-switch">
                    <Link href="/demo"
                        >Explore assessment examples without signing in</Link
                    >
                </p>
            </div>
        </main>
    </div>
</template>
