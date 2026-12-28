/* The site in English or Bangla. English sentences are the keys; lang/bn.json holds the Bangla ones and is only
   downloaded when it is needed. Names and descriptions typed by sellers and admins are never translated. */
export const lang = document.documentElement.lang === "bn" ? "bn" : "en";
const bn = lang === "bn";
let words = {};
export const ready = bn ? import("../../../lang/bn.json").then((m) => (words = { ...m.default, ...JSON.parse(document.getElementById("area-names")?.textContent ?? "{}") })) : Promise.resolve();

/** A division or district that was just added or renamed: use its Bangla name without loading the page again. */
export const learn = (name, bnName) => bn && (words[name] = bnName);

/** Bangla digits when the site is in Bangla. */
export const num = (v) => (bn ? String(v ?? "").replace(/\d/g, (d) => "০১২৩৪৫৬৭৮৯"[d]) : v);

/** t("Only :n left", { n: 3 }). Numbers get Bangla digits, text is put in as it is. */
export function t(text, put) {
    const line = (typeof text === "string" && words[text]) || text;
    return put ? line.replace(/:([a-z]+)/g, (all, key) => (key in put ? (typeof put[key] === "number" ? num(put[key]) : (put[key] ?? "")) : all)) : line;
}
