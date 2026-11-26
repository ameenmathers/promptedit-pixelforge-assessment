<script setup>
import { ref } from "vue";
import { Link } from "@inertiajs/vue3";
import { usd } from "../money";
import { statusLabel } from "../useGenerations";
defineProps({ generation: Object });
const imageError = ref(false);
</script>

<template>
    <article
        v-if="generation"
        class="generation latest-preview"
        :key="generation.id"
    >
        <div
            class="image-surface"
            :class="{
                'is-loading': ['submitting', 'queued', 'processing'].includes(
                    generation.status,
                ),
            }"
        >
            <img
                v-if="
                    generation.image_url &&
                    !generation.image_expired &&
                    !imageError
                "
                :key="generation.image_url"
                :src="generation.image_url"
                :alt="generation.prompt"
                @error="imageError = true"
            />
            <div v-else class="image-message">
                <span
                    class="state-marker"
                    :class="generation.status"
                    aria-hidden="true"
                ></span>
                <strong>{{
                    generation.status === "succeeded"
                        ? "Image preview expired"
                        : statusLabel(generation.status)
                }}</strong>
                <p>
                    {{
                        generation.status === "succeeded"
                            ? "Image links last 24 hours. Your cost record is preserved."
                            : generation.status === "failed"
                              ? "No charge for this generation."
                              : "Your image updates here when it is ready."
                    }}
                </p>
            </div>
        </div>
        <div class="result-heading">
            <span class="status" :class="generation.status">{{
                statusLabel(generation.status)
            }}</span>
        </div>
        <h3>{{ generation.prompt }}</h3>
        <p class="result-meta">
            {{ generation.size }} · {{ generation.quality }} quality
        </p>
        <p v-if="generation.scenario_labels.length" class="scenario-labels">
            <span v-for="label in generation.scenario_labels" :key="label">{{
                label
            }}</span>
        </p>
        <dl class="cost-lines">
            <div>
                <dt>Estimate</dt>
                <dd>{{ usd(generation.estimated_usd) }}</dd>
            </div>
            <div>
                <dt>Final charge</dt>
                <dd>
                    {{
                        generation.actual_usd === null
                            ? "Pending"
                            : usd(generation.actual_usd)
                    }}
                </dd>
            </div>
        </dl>
        <p v-if="generation.error_message" class="result-error">
            {{ generation.error_message }}
        </p>
        <div class="result-actions">
            <Link :href="`/studio?reuse=${generation.id}`">Reuse prompt</Link
            ><a
                v-if="
                    generation.image_url &&
                    !generation.image_expired &&
                    !imageError
                "
                :href="generation.image_url"
                target="_blank"
                rel="noopener noreferrer"
                >Open image</a
            >
        </div>
    </article>
</template>
