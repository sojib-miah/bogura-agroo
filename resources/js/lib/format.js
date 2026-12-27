const whole = new Intl.NumberFormat("en-IN", { maximumFractionDigits: 0 });
const exact = new Intl.NumberFormat("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function money(value) {
    const n = Math.round((Number(value) || 0) * 100) / 100;
    return `${n < 0 ? "−" : ""}৳${(Number.isInteger(n) ? whole : exact).format(Math.abs(n))}`;
}
export const img = (path) => (path ? `/storage/${path}` : null);
export const date = (d) => (d ? new Date(d).toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric" }) : "");
export const dateTime = (d) => (d ? new Date(d).toLocaleString("en-GB", { day: "numeric", month: "short", hour: "numeric", minute: "2-digit", hour12: true }) : "");
export const pct = (n) => `${Number(n)}%`;

// Each shop keeps the same colour everywhere
const shades = ["#c8174f", "#0b7a59", "#1d5fbf", "#d9541e", "#7a3bb5", "#0a7d8c", "#b3261e", "#3f7d20"];
export const shade = (id) => shades[Number(id || 0) % shades.length];

/** Copy an object without empty values, for clean URLs. */
export const clean = (o) => Object.fromEntries(Object.entries(o).filter(([, v]) => v !== "" && v !== null && v !== undefined && v !== false));
