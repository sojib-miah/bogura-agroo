<script setup>
import { Link, useForm } from "@inertiajs/vue3";
import { ledger, date, dateTime, money, payName } from "../../lib/format";
import Field from "../../ui/Field.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Status from "../../ui/Status.vue";

defineProps({ balance: Number, transactions: Object, withdrawals: Array, payout: Object, minimum: Number, methods: Object });
const form = useForm({ amount: "" });
</script>

<template>
    <PageHead :title="t('Wallet')" />
    <div class="mb-6 grid items-start gap-5 lg:grid-cols-2">
        <section class="card p-5">
            <p class="text-mute">{{ balance < 0 ? t('You owe the platform') : t('You can withdraw') }}</p>
            <p class="num font-sign text-5xl font-bold" :class="balance < 0 ? 'text-rani' : 'text-leaf'">{{ money(Math.abs(balance)) }}</p>
            <p v-if="balance < 0" class="mt-2 text-mute">{{ t("This is commission on cash you collected yourself. Later sales pay it off, or you can pay the platform directly.") }}</p>
            <p v-else-if="!payout.payout_account" class="mt-3"><Link href="/seller/settings" class="link">{{ t("Add a payout account") }}</Link> {{ t("to withdraw.") }}</p>
            <form v-else class="mt-4 grid gap-3" @submit.prevent="form.post('/seller/wallet/withdraw', { preserveScroll: true, onSuccess: () => form.reset() })">
                <Field v-model="form.amount" :label="t('Amount')" type="number" required suffix="৳" :hint="t('Smallest withdrawal is :minimum. It goes to :payoutmethod :payoutaccount.', { minimum: money(minimum), payoutmethod: payName(payout.payout_method), payoutaccount: payout.payout_account })" :error="form.errors.amount" />
                <div class="flex gap-2.5"><button class="btn" :disabled="form.processing || balance < minimum">{{ t("Withdraw") }}</button><button type="button" class="btn-line" :disabled="balance < minimum" @click="form.amount = balance">{{ t("All of it") }}</button></div>
            </form>
        </section>
        <section class="card p-5"><h2 class="mb-2 text-xl">{{ t("Withdrawals") }}</h2><p v-if="!withdrawals.length" class="text-mute">{{ t("None yet.") }}</p><div v-for="w in withdrawals" :key="w.id" class="num flex items-center gap-3 border-b border-line py-2.5 last:border-0"><span class="flex-1"><b>{{ money(w.amount) }}</b><span class="block text-sm text-mute">{{ date(w.created_at) }}, {{ payName(w.method) }} {{ w.account }}<template v-if="w.note"><br />{{ w.note }}</template></span></span><Status :value="w.status" /></div></section>
    </div>
    <h2 class="mb-2 text-xl">{{ t("Every taka in and out") }}</h2>
    <div class="table-box"><table><thead><tr><th>{{ t("When") }}</th><th>{{ t("What") }}</th><th class="text-right">{{ t("Amount") }}</th></tr></thead><tbody>
        <tr v-for="x in transactions.data" :key="x.id"><td class="num whitespace-nowrap">{{ dateTime(x.created_at) }}</td><td><Link v-if="x.order_id" :href="`/seller/orders/${x.order_id}`" class="link">{{ ledger(x.note) }}</Link><template v-else>{{ ledger(x.note) }}</template></td><td class="num text-right font-bold" :class="x.amount < 0 ? 'text-rani' : 'text-leaf'">{{ x.amount > 0 ? "+" : "" }}{{ money(x.amount) }}</td></tr>
        <tr v-if="!transactions.data.length"><td colspan="3" class="text-mute">{{ t("Your first delivered order shows up here.") }}</td></tr>
    </tbody></table></div>
    <Pager :data="transactions" />
</template>
