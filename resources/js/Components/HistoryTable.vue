<script setup>
import { ref } from "vue";
import { Link } from "@inertiajs/vue3";
import { usd } from "../money";
import { statusLabel } from "../useGenerations";
defineProps({ items: Array, readOnly: Boolean });
const imageErrors = ref({});
const date = (value) =>
    new Date(value).toLocaleString(undefined, {
        year: "numeric",
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
</script>

<template>
    <div
        class="table-scroll history-scroll"
        tabindex="0"
        aria-label="Generation history table, scroll horizontally on smaller screens"
    >
        <table class="history-table">
            <caption class="sr-only">
                Image generations, status, estimates and final charges
            </caption>
            <thead>
                <tr>
                    <th scope="col">Image and prompt</th>
                    <th scope="col">Created</th>
                    <th scope="col">Status</th>
                    <th scope="col">Settings</th>
                    <th scope="col">Estimate</th>
                    <th scope="col">Final charge</th>
                    <th scope="col">Details</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="g in items" :key="g.id">
                    <th scope="row" class="history-prompt">
                        <div class="prompt-cell">
                            <a
                                v-if="
                                    g.image_url &&
                                    !g.image_expired &&
                                    !imageErrors[g.id]
                                "
                                :href="g.image_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                :aria-label="`Open image: ${g.prompt}`"
                                ><img
                                    class="history-thumb"
                                    :src="g.image_url"
                                    alt=""
                                    loading="lazy"
                                    @error="imageErrors[g.id] = true"
                            /></a>
                            <div
                                v-else
                                class="history-thumb thumb-placeholder"
                                aria-hidden="true"
                            >
                                {{
                                    g.status === "failed"
                                        ? "Failed"
                                        : g.status === "succeeded"
                                          ? "Expired"
                                          : "Pending"
                                }}
                            </div>
                            <div>
                                <span class="prompt-copy">{{ g.prompt }}</span>
                                <div
                                    v-if="g.scenario_labels.length"
                                    class="scenario-labels"
                                >
                                    <span
                                        v-for="label in g.scenario_labels"
                                        :key="label"
                                        >{{ label }}</span
                                    >
                                </div>
                                <p
                                    v-if="g.image_expired || imageErrors[g.id]"
                                    class="table-note"
                                >
                                    Preview expired; cost record retained.
                                </p>
                            </div>
                        </div>
                    </th>
                    <td class="history-date">
                        <time :datetime="g.created_at">{{
                            date(g.created_at)
                        }}</time>
                    </td>
                    <td>
                        <span class="status" :class="g.status">{{
                            statusLabel(g.status)
                        }}</span>
                        <p v-if="g.error_message" class="table-note">
                            {{ g.error_message }}
                        </p>
                    </td>
                    <td class="history-settings">
                        {{ g.size }}<br />{{ g.quality }} quality
                    </td>
                    <td class="money-cell">{{ usd(g.estimated_usd) }}</td>
                    <td class="money-cell">
                        {{
                            g.actual_usd === null
                                ? "Pending"
                                : usd(g.actual_usd)
                        }}
                    </td>
                    <td>
                        <div class="history-actions">
                            <Link
                                v-if="!readOnly"
                                :href="`/studio?reuse=${g.id}`"
                                >Reuse prompt</Link
                            >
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
                            <span v-else class="table-note">{{
                                g.status === "failed"
                                    ? "No charge"
                                    : "Awaiting completion"
                            }}</span>
                        </div>
                    </td>
                </tr>
                <tr v-if="!items.length">
                    <td colspan="7" class="table-empty">
                        No generations match this view.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
