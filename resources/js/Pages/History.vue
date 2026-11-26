<script setup>
import { ref, watch } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import AppShell from "../Components/AppShell.vue";
import HistoryTable from "../Components/HistoryTable.vue";
import { useGenerations } from "../useGenerations";
const props = defineProps({ history: Object, filters: Object });
const items = ref(props.history.data);
const status = ref(props.filters.status);
const perPage = ref(props.filters.per_page);
watch(
    () => props.filters,
    (filters) => {
        status.value = filters.status;
        perPage.value = filters.per_page;
    },
);
watch(
    () => props.history,
    (history) => {
        items.value = history.data;
    },
);
const { error } = useGenerations(items, () => {
    // A completed row may leave a filtered page; refresh counts and pagination too.
    if (status.value !== "all") router.reload({ only: ["history", "auth"] });
});
function filter() {
    router.get(
        "/history",
        { status: status.value, per_page: perPage.value },
        { preserveState: true, preserveScroll: true },
    );
}
</script>

<template>
    <Head title="History" />
    <AppShell
        title="Your generation history."
        subtitle="Every prompt, progress update and final charge in one place."
    >
        <div class="history-toolbar">
            <p>
                {{ history.total }}
                {{ history.total === 1 ? "generation" : "generations" }}
                <span v-if="filters.status !== 'all'"
                    >with {{ filters.status }} status</span
                >
            </p>
            <form class="history-filters" @submit.prevent="filter">
                <label
                    >Status<select v-model="status" @change="filter">
                        <option value="all">All statuses</option>
                        <option value="submitting">Submitting</option>
                        <option value="queued">Queued</option>
                        <option value="processing">Processing</option>
                        <option value="succeeded">Succeeded</option>
                        <option value="failed">Failed</option>
                    </select></label
                >
                <label
                    >Rows per page<select v-model="perPage" @change="filter">
                        <option :value="10">10</option>
                        <option :value="25">25</option>
                        <option :value="50">50</option>
                    </select></label
                >
            </form>
        </div>
        <p v-if="error" class="error-banner" role="status">
            {{ error }} Updates retry automatically.
        </p>
        <HistoryTable :items="items" />
        <div class="history-pagination">
            <p>
                Showing {{ history.from || 0 }}–{{ history.to || 0 }} of
                {{ history.total }}
            </p>
            <nav class="pagination" aria-label="History pages">
                <Link
                    v-if="history.prev_page_url"
                    :href="history.prev_page_url"
                    preserve-scroll
                    >Previous</Link
                ><span v-else aria-disabled="true" class="disabled"
                    >Previous</span
                >
                <span aria-current="page"
                    >Page {{ history.current_page }} of
                    {{ history.last_page }}</span
                >
                <Link
                    v-if="history.next_page_url"
                    :href="history.next_page_url"
                    preserve-scroll
                    >Next</Link
                ><span v-else aria-disabled="true" class="disabled">Next</span>
            </nav>
        </div>
        <p
            v-if="!history.total && filters.status === 'all'"
            class="history-start"
        >
            Ready for your first image?
            <Link href="/studio">Create an image</Link>.
        </p>
    </AppShell>
</template>
