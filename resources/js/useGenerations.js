import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { usePage } from "@inertiajs/vue3";

export function useGenerations(items, onUpdate) {
    const page = usePage();
    const error = ref("");
    const pending = computed(() =>
        items.value.some((g) =>
            ["submitting", "queued", "processing"].includes(g.status),
        ),
    );
    let timer,
        controller,
        disposed = false;
    async function poll() {
        if (disposed) return;
        if (!document.hidden && pending.value) {
            controller = new AbortController();
            try {
                const query = new URLSearchParams();
                items.value.forEach((g) => query.append("ids[]", g.id));
                const response = await fetch(`/generations/status?${query}`, {
                    credentials: "same-origin",
                    signal: controller.signal,
                    headers: { Accept: "application/json" },
                });
                if (!response.ok)
                    throw new Error(
                        "Status updates paused. Check your connection or sign in again.",
                    );
                const data = await response.json();
                const updates = new Map(data.items.map((g) => [g.id, g]));
                items.value = items.value.map((g) => updates.get(g.id) || g);
                page.props.auth.balance_usd = data.balance_usd;
                error.value = "";
                onUpdate?.();
            } catch (e) {
                if (e.name !== "AbortError") error.value = e.message;
            }
        }
        if (!disposed) timer = setTimeout(poll, error.value ? 12000 : 4000);
    }
    onMounted(() => {
        timer = setTimeout(poll, 4000);
    });
    onBeforeUnmount(() => {
        disposed = true;
        clearTimeout(timer);
        controller?.abort();
    });
    return { error, pending };
}

export const statusLabel = (status) =>
    ({
        submitting: "Submitting",
        queued: "Queued",
        processing: "Processing",
        succeeded: "Succeeded",
        failed: "Failed",
    })[status] || status;
