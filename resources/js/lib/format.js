import { lang, num, t } from "./i18n";

const numbers = lang === "bn" ? "bn-BD" : "en-IN";
const dates = lang === "bn" ? "bn-BD" : "en-GB";
const whole = new Intl.NumberFormat(numbers, { maximumFractionDigits: 0 });
const exact = new Intl.NumberFormat(numbers, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function money(value) {
    const n = Math.round((Number(value) || 0) * 100) / 100;
    return `${n < 0 ? "−" : ""}৳${(Number.isInteger(n) ? whole : exact).format(Math.abs(n))}`;
}
export const img = (path) => (path ? `/storage/${path}` : null);
export const date = (d) => (d ? new Date(d).toLocaleDateString(dates, { day: "numeric", month: "short", year: "numeric" }) : "");
const clock = (s) => (lang === "bn" ? s.replace(/AM/i, "এএম").replace(/PM/i, "পিএম") : s);
export const dateTime = (d) => (d ? clock(new Date(d).toLocaleString(dates, { day: "numeric", month: "short", hour: "numeric", minute: "2-digit", hour12: true })) : "");
export const pct = (n) => num(`${Number(n)}%`);

// Each shop keeps the same colour everywhere
const shades = ["#c8174f", "#0b7a59", "#1d5fbf", "#d9541e", "#7a3bb5", "#0a7d8c", "#b3261e", "#3f7d20"];
export const shade = (id) => shades[Number(id || 0) % shades.length];

/** Copy an object without empty values, for clean URLs. */
export const clean = (o) => Object.fromEntries(Object.entries(o).filter(([, v]) => v !== "" && v !== null && v !== undefined && v !== false));

/** "1 item", "5 items": pass both English forms, already with :n in them. */
export const count = (n, one, many) => t(Number(n) === 1 ? one : many, { n: Number(n) });
export const payName = (key) => t({ cod: "Cash on delivery", bkash: "bKash", nagad: "Nagad", rocket: "Rocket", bank: "Bank account" }[key] ?? key);

/** The fields of a delivery address, as the forms hold them. `a` is a saved address, or nothing for an empty form. */
export const delivery = (a) => Object.fromEntries(["name", "phone", "division", "district", "upozilla", "union_name", "city_corporation", "pouroshova", "word_number", "address"].map((k) => [k, a?.[k] ?? ""]));
export const roleName = (r) => t({ sup_admin: "Super admin", admin: "Admin", sub_admin: "Sub admin", vendor: "Seller", user: "Customer" }[r] ?? r);

/** Messages written by the server: stored in English, translated here. Anything a person typed stays as it is. */
export const notice = (text, put) => t(text, { ...put, ...(put?.place && { place: t(put.place) }), ...(put?.amount && { amount: num(put.amount) }) });
export function ledger(note) {
    const [, what, ref] = /^(Sale|Commission on|Returned|Withdrawal refused:) (.+)$/.exec(note) ?? [];
    return what ? t(`${what} :ref`, { ref }) : t(note);
}
