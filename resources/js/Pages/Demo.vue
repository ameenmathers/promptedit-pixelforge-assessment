<script setup>
import { Head, Link } from "@inertiajs/vue3";
import AppShell from "../Components/AppShell.vue";
import HistoryTable from "../Components/HistoryTable.vue";
import { usd } from "../money";
defineProps({ examples: Array, totals: Object });
</script>
<template>
    <Head title="Assessment examples" />
    <AppShell
        title="An image, and its full accounting."
        subtitle="A read-only tour of selected assessment examples. No sign-in needed."
    >
        <p class="demo-intro">
            Explore successful generation, delayed processing, duplicate
            delivery and failure refunds.
            <Link href="/register">Create an account</Link> to generate your own
            images with $5 in simulated credits.
        </p>
        <HistoryTable :items="examples" read-only />
        <section class="report-section">
            <h2>Selected example totals</h2>
            <p>
                Exact costs for the examples above. The private operator report
                reconciles all production activity against Pixelforge's usage
                endpoint by UTC completion day.
            </p>
            <dl class="demo-totals">
                <div>
                    <dt>Provider cost</dt>
                    <dd>{{ usd(totals.provider_usd) }}</dd>
                </div>
                <div>
                    <dt>User charges</dt>
                    <dd>{{ usd(totals.charged_usd) }}</dd>
                </div>
                <div>
                    <dt>Profit</dt>
                    <dd>{{ usd(totals.profit_usd) }}</dd>
                </div>
            </dl>
        </section>
    </AppShell>
</template>
