<script setup>
import { computed, ref } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { usd } from "../money";
defineProps({ title: String, subtitle: String });
const page = usePage();
const auth = computed(() => page.props.auth);
const buying = ref(false);
function buy() {
    if (buying.value) return;
    buying.value = true;
    router.post(
        "/credits",
        { request_key: crypto.randomUUID() },
        { preserveScroll: true, onFinish: () => (buying.value = false) },
    );
}
</script>

<template>
    <div class="app-shell">
        <a class="skip-link" href="#main">Skip to content</a>
        <aside class="sidebar">
            <Link class="wordmark" href="/studio"
                >Stillframe<span class="brand-dot" aria-hidden="true"></span
            ></Link>
            <nav aria-label="Main navigation">
                <Link
                    v-if="auth"
                    href="/studio"
                    :class="{ active: page.url.startsWith('/studio') }"
                    >Create images</Link
                >
                <Link
                    v-if="auth"
                    href="/history"
                    :class="{ active: page.url.startsWith('/history') }"
                    >History</Link
                >
                <Link
                    href="/demo"
                    :class="{ active: page.url.startsWith('/demo') }"
                    >Assessment examples</Link
                >
                <Link
                    v-if="auth?.is_admin"
                    href="/report"
                    :class="{ active: page.url.startsWith('/report') }"
                    >Spend report</Link
                >
            </nav>
            <div class="sidebar-foot">
                <p class="sidebar-note">
                    A little imagination.<br />Every cost accounted for.
                </p>
                <div v-if="auth" class="identity">
                    <span class="avatar">{{
                        auth?.name?.slice(0, 1)
                    }}</span><span>{{ auth?.name }}</span>
                </div>
                <button
                    v-if="auth"
                    class="logout"
                    @click="router.post('/logout')"
                >
                    Sign out
                </button>
            </div>
        </aside>
        <main id="main" class="main">
            <header class="page-header">
                <div>
                    <h1>{{ title }}</h1>
                    <p>{{ subtitle }}</p>
                </div>
                <div v-if="auth" class="balance">
                    <span>Available demo credits</span
                    ><strong>{{ usd(auth?.balance_usd || "0") }}</strong
                    ><button
                        class="text-button"
                        :disabled="buying"
                        @click="buy"
                    >
                        {{ buying ? "Adding credits…" : "Buy credits" }}</button
                    ><small>+$5 demo balance · no payment</small>
                </div>
                <Link v-else href="/register" class="primary"
                    >Create your own account</Link
                >
            </header>
            <p v-if="page.props.notice" class="notice" role="status">
                {{ page.props.notice }}
            </p>
            <p
                v-if="page.props.errors?.balance"
                class="error-banner"
                role="alert"
            >
                {{ page.props.errors.balance }}
            </p>
            <slot />
            <footer class="app-footer">
                Built with Laravel, Vue &amp; Inertia. Pixelforge supplies
                simulated images; no real money is charged.
            </footer>
        </main>
    </div>
</template>
