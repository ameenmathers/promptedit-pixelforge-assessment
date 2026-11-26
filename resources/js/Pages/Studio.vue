<script setup>
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import AppShell from "../Components/AppShell.vue";
import GenerationPreview from "../Components/GenerationPreview.vue";
import { useGenerations } from "../useGenerations";
import { usd } from "../money";
const props = defineProps({
    latest: Array,
    reuse: Object,
    pricing: Object,
    pricingError: String,
    providerReady: Boolean,
});
const form = useForm({
    prompt: props.reuse?.prompt || "",
    size: props.reuse?.size || "1024x1024",
    quality: props.reuse?.quality || "medium",
    reference_images: props.reuse?.reference_images || [],
    request_key: crypto.randomUUID(),
});
const references = ref((props.reuse?.reference_images || []).join("\n"));
const quote = ref(null),
    estimating = ref(false),
    quoteError = ref("");
const results = ref(props.latest);
const { error: pollError } = useGenerations(results);
const promptLength = computed(() => Array.from(form.prompt).length);
const canGenerate = computed(
    () =>
        props.providerReady &&
        quote.value &&
        !estimating.value &&
        !form.processing &&
        promptLength.value <= 4000 &&
        references.value.split("\n").filter((s) => s.trim()).length <= 4,
);
let estimateTimer,
    estimateAbort,
    disposed = false;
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
    () => props.latest,
    (latest) => {
        results.value = latest;
    },
);
watch(
    () => props.reuse,
    (generation) => {
        if (generation) {
            form.prompt = generation.prompt;
            form.size = generation.size;
            form.quality = generation.quality;
            references.value = generation.reference_images.join("\n");
            form.request_key = crypto.randomUUID();
        }
    },
);
watch(
    [() => form.prompt, () => form.size, () => form.quality, references],
    () => {
        clearTimeout(estimateTimer);
        estimateAbort?.abort();
        quote.value = null;
        quoteError.value = "";
        if (
            !form.prompt.trim() ||
            !props.pricing ||
            promptLength.value > 4000
        ) {
            estimating.value = false;
            return;
        }
        estimating.value = true;
        estimateTimer = setTimeout(estimate, 550);
    },
    { immediate: true },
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
onBeforeUnmount(() => {
    disposed = true;
    clearTimeout(estimateTimer);
    estimateAbort?.abort();
});
</script>

<template>
    <Head title="Create images" />
    <AppShell
        title="Your next image starts here."
        subtitle="Describe it. See the estimate. Follow the latest result here, and find every image in History."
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
                            ><small>{{ promptLength }}/4,000</small>
                        </div>
                        <textarea
                            id="prompt"
                            v-model="form.prompt"
                            rows="5"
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
            <section class="latest-result" aria-labelledby="latest-title">
                <div class="section-heading">
                    <h2 id="latest-title">Latest generation</h2>
                    <Link href="/history">View history</Link>
                </div>
                <p v-if="pollError" class="error-banner" role="status">
                    {{ pollError }} Updates retry automatically.
                </p>
                <GenerationPreview
                    v-if="results.length"
                    :key="results[0].id"
                    :generation="results[0]"
                />
                <div v-else class="empty-state">
                    <div class="empty-frame" aria-hidden="true"></div>
                    <h3>Your ideas belong here.</h3>
                    <p>
                        Create your first image to see its progress and final
                        charge here. All your generations are saved in History.
                    </p>
                </div>
            </section>
        </div>
    </AppShell>
</template>
