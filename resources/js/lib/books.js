import { t } from "./i18n";

export const accountName = (a) => ({ cash: t("Cash"), bkash: t("bKash"), nagad: t("Nagad"), rocket: t("Rocket"), bank: t("Bank account") })[a] ?? a;
export const accountList = (accounts) => accounts.map((a) => [a, accountName(a)]);

/** What a line in the books of one customer or supplier is called. */
export const billName = (type) => ({ sale: t("Sale"), sale_return: t("Sale returned"), waiver: t("Due let go"), purchase: t("Purchase"), purchase_return: t("Purchase returned"), money_in: t("Money received"), money_out: t("Money paid") })[type] ?? type;
export const billUrl = (type, id) => `/seller/${type.startsWith("purchase") ? "purchases" : "sales"}/${id}`;

/** Round to whole poisha, so sums never show 0.30000000000000004. */
export const cents = (n) => Math.round((Number(n) || 0) * 100 + 1e-7) / 100;
