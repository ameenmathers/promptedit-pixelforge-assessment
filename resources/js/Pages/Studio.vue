<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import AppShell from "../Components/AppShell.vue";
import { usd } from "../money";

const props = defineProps({
    history: Object,
    pricing: Object,
    pricingError: String,
    providerReady: Boolean,
});
const page = usePage();
const form = useForm({
    prompt: "",
    size: "1024x1024",
    quality: "medium",
    reference_images: [],
    request_key: crypto.randomUUID(),
});
const references = ref("");
const quote = ref(null);
const estimating = ref(false);
const quoteError = ref("");
const results = ref(props.history.data);
const pollError = ref("");
const filter = ref("all");
const imageErrors = ref({});
let estimateTimer,
    pollTimer,
    estimateAbort,
    disposed = false;
const pending = computed(() =>
    results.value.some((g) =>
        ["submitting", "queued", "processing"].includes(g.status),
    ),
);
const visible = computed(() =>
    results.value.filter(
        (g) => filter.value === "all" || g.status === filter.value,
    ),
);
const canGenerate = computed(
    () =>
        props.providerReady &&
        quote.value &&
        !estimating.value &&
        !form.processing &&
        references.value.split("\n").filter((s) => s.trim()).length <= 4,
);
const csrf = () => {
    const cookie = document.cookie
        .split("; ")
        .find((value) => value.startsWith("XSRF-TOKEN="));
    return cookie ? decodeURIComponent(cookie.slice("XSRF-TOKEN=".length)) : "";
};
const input = () => ({
    prompt: form.prompt,
    size: form.size,
    quality: form.quality,
    reference_images: references.value
        .split("\n")
        .map((s) => s.trim())
        .filter(Boolean),
});
watch(
    () => props.history,
    (h) => (results.value = h.data),
);
watch(
    [() => form.prompt, () => form.size, () => form.quality, references],
    () => {
        clearTimeout(estimateTimer);
        estimateAbort?.abort();
        quote.value = null;
        quoteError.value = "";
        if (!form.prompt.trim() || !props.pricing) {
            estimating.value = false;
            return;
        }
        estimating.value = true;
        estimateTimer = setTimeout(estimate, 550);
    },
);
async function estimate() {
    estimateAbort = new AbortController();
    const own = estimateAbort;
    try {
        const response = await fetch("/estimate", {
            method: "POST",
            credentials: "same-origin",
            signal: own.signal,
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-XSRF-TOKEN": csrf(),
            },
            body: JSON.stringify(input()),
        });
        const data = await response.json();
        if (!response.ok)
            throw new Error(
                response.status === 401
                    ? "Your session expired. Sign in again."
                    : Object.values(data.errors || {}).flat()[0] ||
                          data.message ||
                          "Could not fetch an estimate. Try again.",
            );
        if (!own.signal.aborted) quote.value = data;
    } catch (e) {
        if (e.name !== "AbortError" && !disposed)
            quoteError.value =
                e.message || "Check your connection and try again.";
    } finally {
        if (estimateAbort === own) estimating.value = false;
    }
}
function submit() {
    if (!canGenerate.value) return;
    Object.assign(form, input());
    form.post("/generations", {
        preserveScroll: true,
        onSuccess: () => {
            form.request_key = crypto.randomUUID();
        },
    });
}
async function poll() {
    if (disposed) return;
    if (document.hidden || !pending.value || props.history.current_page !== 1) {
        pollTimer = setTimeout(poll, 4000);
        return;
    }
    try {
        const response = await fetch("/generations/status", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
        });
        if (!response.ok)
            throw new Error(
                "Status updates paused. Check your connection or sign in again.",
            );
        const data = await response.json();
        results.value = data.items;
        page.props.auth.balance_usd = data.balance_usd;
        pollError.value = "";
    } catch (e) {
        pollError.value = e.message;
    }
    if (!disposed) pollTimer = setTimeout(poll, pollError.value ? 12000 : 4000);
}
function reuse(g) {
    form.prompt = g.prompt;
    form.size = g.size;
    form.quality = g.quality;
    references.value = g.reference_images.join("\n");
    document.getElementById("prompt")?.focus();
}
const statusLabel = (s) =>
    ({
        submitting: "Submitting",
        queued: "Queued",
        processing: "Processing",
        succeeded: "Succeeded",
        failed: "Failed",
    })[s] || s;
onMounted(() => {
    pollTimer = setTimeout(poll, 4000);
});
onBeforeUnmount(() => {
    disposed = true;
    clearTimeout(estimateTimer);
    clearTimeout(pollTimer);
    estimateAbort?.abort();
});
</script>

<template>
    <Head title="Create images" />
    <AppShell
        title="Your next image starts here."
        subtitle="Describe it. See the estimate. Keep every result in view."
    >
        <p v-if="!providerReady" class="error-banner" role="alert">
            The provider connection is not configured yet. You can explore the
            workspace, but image generation is unavailable.
        </p>
        <p v-if="pricingError" class="error-banner" role="alert">
            {{ pricingError }}
        </p>
        <div class="workspace">
            <section class="composer" aria-labelledby="compose-title">
                <h2 id="compose-title">Create an image</h2>
                <form @submit.prevent="submit">
                    <div class="field">
                        <div class="label-row">
                            <label for="prompt">Prompt</label
                            ><small>{{ form.prompt.length }}/4,000</small>
                        </div>
                        <textarea
                            id="prompt"
                            v-model="form.prompt"
                            rows="5"
                            maxlength="4000"
                            required
                            placeholder="A quiet courtyard in the morning, soft natural light…"
                            :aria-invalid="!!form.errors.prompt"
                        ></textarea>
                        <p v-if="form.errors.prompt" class="field-error">
                            {{ form.errors.prompt }}
                        </p>
                    </div>
                    <div class="two-fields">
                        <div class="field">
                            <label for="size">Image shape</label
                            ><select id="size" v-model="form.size">
                                <option value="1024x1024">
                                    Square · 1024 × 1024
                                </option>
                                <option value="1536x1024">
                                    Landscape · 1536 × 1024
                                </option>
                                <option value="1024x1536">
                                    Portrait · 1024 × 1536
                                </option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="quality">Quality</label
                            ><select id="quality" v-model="form.quality">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="references"
                            >Reference image URLs
                            <span class="optional">(optional)</span></label
                        ><textarea
                            id="references"
                            v-model="references"
                            rows="2"
                            placeholder="https://example.com/image.png"
                            aria-describedby="reference-help"
                        ></textarea
                        ><small id="reference-help"
                            >One http(s) URL per line, up to four. Each adds
                            input-image tokens.</small
                        >
                        <p
                            v-for="(message, key) in Object.fromEntries(
                                Object.entries(form.errors).filter(([k]) =>
                                    k.startsWith('reference_images'),
                                ),
                            )"
                            :key="key"
                            class="field-error"
                        >
                            {{ message }}
                        </p>
                    </div>
                    <div class="quote" aria-live="polite">
                        <div class="quote-total">
                            <span>Estimated charge</span
                            ><strong>{{
                                estimating
                                    ? "Calculating…"
                                    : quote
                                      ? usd(quote.estimate_usd)
                                      : "—"
                            }}</strong>
                        </div>
                        <div v-if="quote" class="quote-range">
                            <span>Expected range</span
                            ><span
                                >{{ usd(quote.minimum_usd) }} –
                                {{ usd(quote.maximum_usd) }}</span
                            >
                        </div>
                        <p>
                            Includes a 25% markup. Final price uses actual token
                            usage. Failed generations cost nothing.
                        </p>
                        <small v-if="quote"
                            >Up to {{ usd(quote.maximum_usd) }} is reserved from
                            your demo balance. Unused credits return when the
                            image finishes.</small
                        >
                    </div>
                    <p v-if="quoteError" class="field-error" role="alert">
                        {{ quoteError }}
                        <button
                            type="button"
                            class="text-button"
                            @click="estimate"
                        >
                            Retry estimate
                        </button>
                    </p>
                    <p
                        v-if="form.errors.provider"
                        class="field-error"
                        role="alert"
                    >
                        {{ form.errors.provider }}
                    </p>
                    <button class="primary full" :disabled="!canGenerate">
                        {{
                            form.processing
                                ? "Submitting request…"
                                : "Generate image"
                        }}
                    </button>
                    <p class="composer-note">
                        Pixelforge creates abstract placeholder images for this
                        assessment.
                    </p>
                </form>
            </section>
            <section class="history" aria-labelledby="history-title">
                <div class="section-heading">
                    <h2 id="history-title">
                        Recent images
                        <span class="count">{{ history.total }}</span>
                    </h2>
                    <label class="filter"
                        ><span class="sr-only">Filter results on this page</span
                        ><select v-model="filter">
                            <option value="all">All statuses</option>
                            <option value="submitting">Submitting</option>
                            <option value="queued">Queued</option>
                            <option value="processing">Processing</option>
                            <option value="succeeded">Succeeded</option>
                            <option value="failed">Failed</option>
                        </select></label
                    >
                </div>
                <p v-if="pollError" class="error-banner" role="status">
                    {{ pollError }} Updates retry automatically.
                </p>
                <div v-if="!results.length" class="empty-state">
                    <div class="empty-frame" aria-hidden="true"></div>
                    <h3>Your ideas belong here.</h3>
                    <p>
                        Write a prompt on the left to create your first image.
                        You’ll see its progress, estimate and final charge here.
                    </p>
                </div>
                <p v-else-if="!visible.length" class="empty-filter">
                    No {{ filter }} images on this page. Choose another status
                    to see more.
                </p>
                <div v-else class="image-grid">
                    <article
                        v-for="g in visible"
                        :key="g.id"
                        class="generation"
                    >
                        <div
                            class="image-surface"
                            :class="{
                                'is-loading': [
                                    'submitting',
                                    'queued',
                                    'processing',
                                ].includes(g.status),
                            }"
                        >
                            <img
                                v-if="
                                    g.image_url &&
                                    !g.image_expired &&
                                    !imageErrors[g.id]
                                "
                                :src="g.image_url"
                                :alt="g.prompt"
                                loading="lazy"
                                @error="imageErrors[g.id] = true"
                            />
                            <div v-else class="image-message">
                                <span
                                    class="state-marker"
                                    :class="g.status"
                                    aria-hidden="true"
                                ></span
                                ><strong>{{
                                    g.status === "succeeded"
                                        ? "Image preview expired"
                                        : statusLabel(g.status)
                                }}</strong>
                                <p>
                                    {{
                                        g.status === "succeeded"
                                            ? "The provider keeps image links for 24 hours. Your cost record is preserved."
                                            : g.status === "failed"
                                              ? "No charge for this generation."
                                              : "We’ll keep the status up to date."
                                    }}
                                </p>
                            </div>
                        </div>
                        <div class="result-heading">
                            <span class="status" :class="g.status">{{
                                statusLabel(g.status)
                            }}</span
                            ><time :datetime="g.created_at">{{
                                new Date(g.created_at).toLocaleDateString(
                                    undefined,
                                    { month: "short", day: "numeric" },
                                )
                            }}</time>
                        </div>
                        <h3>{{ g.prompt }}</h3>
                        <p class="result-meta">
                            {{ g.size }} · {{ g.quality }} quality
                        </p>
                        <dl class="cost-lines">
                            <div>
                                <dt>Estimate</dt>
                                <dd>{{ usd(g.estimated_usd) }}</dd>
                            </div>
                            <div>
                                <dt>
                                    {{
                                        g.actual_usd === null
                                            ? "Final charge"
                                            : "Charged"
                                    }}
                                </dt>
                                <dd>
                                    {{
                                        g.actual_usd === null
                                            ? "Pending"
                                            : usd(g.actual_usd)
                                    }}
                                </dd>
                            </div>
                        </dl>
                        <p v-if="g.error_message" class="result-error">
                            {{ g.error_message }}
                        </p>
                        <div class="result-actions">
                            <button class="text-button" @click="reuse(g)">
                                Reuse prompt</button
                            ><a
                                v-if="
                                    g.image_url &&
                                    !g.image_expired &&
                                    !imageErrors[g.id]
                                "
                                :href="g.image_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                >Open image</a
                            >
                        </div>
                        <details v-if="g.usage" class="usage-details">
                            <summary>Token usage</summary>
                            <dl>
                                <div
                                    v-for="key in [
                                        'input_text_tokens',
                                        'input_image_tokens',
                                        'output_tokens',
                                        'reasoning_tokens',
                                    ]"
                                    :key="key"
                                >
                                    <dt>{{ key.replaceAll("_", " ") }}</dt>
                                    <dd>
                                        {{ g.usage[key] }} at ${{
                                            g.rates[key]
                                        }}/1M
                                    </dd>
                                </div>
                            </dl>
                        </details>
                    </article>
                </div>
                <nav
                    v-if="history.last_page > 1"
                    class="pagination"
                    aria-label="History pages"
                >
                    <template
                        v-for="(link, index) in history.links"
                        :key="index"
                        ><Link
                            v-if="link.url"
                            :href="link.url"
                            :class="{ current: link.active }"
                            :aria-current="link.active ? 'page' : undefined"
                            preserve-scroll
                            >{{
                                link.label
                                    .replace("&laquo;", "‹")
                                    .replace("&raquo;", "›")
                            }}</Link
                        ><span v-else class="disabled">{{
                            link.label
                                .replace("&laquo;", "‹")
                                .replace("&raquo;", "›")
                        }}</span></template
                    >
                </nav>
            </section>
        </div>
    </AppShell>
</template>
