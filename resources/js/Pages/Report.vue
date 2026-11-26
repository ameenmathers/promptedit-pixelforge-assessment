<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import AppShell from "../Components/AppShell.vue";
import { usd } from "../money";
const props = defineProps({
    start: String,
    end: String,
    days: Array,
    users: Array,
    userDays: Array,
    dailyComparison: Array,
    dailyMatch: Boolean,
    providerUsage: Object,
    providerError: String,
    difference_usd: String,
});
const form = useForm({ start_date: props.start, end_date: props.end });
const columns = [
    { title: "By completion day (UTC)", rows: props.days, key: "date" },
    { title: "By user", rows: props.users, key: "name" },
];
</script>
<template>
    <Head title="Spend report" /><AppShell
        title="Every generation, accounted for."
        subtitle="Compare charges, provider costs and profit on the day each image completed."
    >
        <form
            class="report-filters"
            @submit.prevent="form.get('/report', { preserveState: false })"
        >
            <div class="field">
                <label for="start">From (UTC)</label
                ><input
                    id="start"
                    v-model="form.start_date"
                    type="date"
                    required
                />
            </div>
            <div class="field">
                <label for="end">Through (UTC)</label
                ><input id="end" v-model="form.end_date" type="date" required />
            </div>
            <button class="primary" :disabled="form.processing">
                Update report
            </button>
            <p>Up to 92 days</p>
        </form>
        <p
            v-for="(error, key) in form.errors"
            :key="key"
            class="field-error"
            role="alert"
        >
            {{ error }}
        </p>
        <p v-if="providerError" class="error-banner" role="alert">
            {{ providerError }}
        </p>
        <section v-if="providerUsage" class="reconciliation">
            <div>
                <h2>Provider reconciliation</h2>
                <p>
                    This production key’s /v1/usage total, compared with the
                    local ledger.
                </p>
            </div>
            <dl>
                <div>
                    <dt>Provider total</dt>
                    <dd>{{ usd(providerUsage.total.cost_usd) }}</dd>
                </div>
                <div>
                    <dt>Local minus provider</dt>
                    <dd
                        :class="{ 'field-error': Number(difference_usd) !== 0 }"
                    >
                        {{ usd(difference_usd) }}
                    </dd>
                </div>
            </dl>
            <p
                v-if="Number(difference_usd) !== 0 || !dailyMatch"
                class="field-error"
            >
                Totals differ. Check pending generations and confirm this key is
                only used by this environment.
            </p>
            <p v-else class="match">
                Exact match across the total and every UTC day.
            </p>
        </section>
        <section v-if="providerUsage" class="report-section">
            <h2>Daily provider reconciliation</h2>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">UTC date</th>
                            <th scope="col">Local provider cost</th>
                            <th scope="col">Pixelforge cost</th>
                            <th scope="col">Difference</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="day in dailyComparison" :key="day.date">
                            <th scope="row">{{ day.date }}</th>
                            <td>{{ usd(day.local_usd) }}</td>
                            <td>{{ usd(day.provider_usd) }}</td>
                            <td
                                :class="{
                                    'field-error':
                                        Number(day.difference_usd) !== 0,
                                }"
                            >
                                {{ usd(day.difference_usd) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <section
            v-for="table in columns"
            :key="table.key"
            class="report-section"
        >
            <h2>{{ table.title }}</h2>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">
                                {{ table.key === "date" ? "UTC date" : "User" }}
                            </th>
                            <th scope="col">Generations</th>
                            <th scope="col">Charged</th>
                            <th scope="col">Provider cost</th>
                            <th scope="col">Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in table.rows" :key="row[table.key]">
                            <th scope="row">{{ row[table.key] }}</th>
                            <td>{{ row.count }}</td>
                            <td>{{ usd(row.charged_usd) }}</td>
                            <td>{{ usd(row.provider_usd) }}</td>
                            <td>{{ usd(row.profit_usd) }}</td>
                        </tr>
                        <tr v-if="!table.rows.length">
                            <td colspan="5" class="table-empty">
                                No completed generations in this range.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="report-section">
            <h2>By user and completion day (UTC)</h2>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">UTC date</th>
                            <th scope="col">User</th>
                            <th scope="col">Generations</th>
                            <th scope="col">Charged</th>
                            <th scope="col">Provider cost</th>
                            <th scope="col">Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, index) in userDays" :key="index">
                            <th scope="row">{{ row.date }}</th>
                            <td>{{ row.name }}</td>
                            <td>{{ row.count }}</td>
                            <td>{{ usd(row.charged_usd) }}</td>
                            <td>{{ usd(row.provider_usd) }}</td>
                            <td>{{ usd(row.profit_usd) }}</td>
                        </tr>
                        <tr v-if="!userDays.length">
                            <td colspan="6" class="table-empty">
                                No completed generations in this range.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AppShell>
</template>
