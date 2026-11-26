// Preserve the server's exact decimal string; formatting never rounds currency.
export function usd(value) {
    const [whole, fraction = ""] = String(value).split(".");
    const decimal = fraction.replace(/0+$/, "").padEnd(2, "0");
    return `$${whole.replace(/\B(?=(\d{3})+(?!\d))/g, ",")}.${decimal}`;
}
