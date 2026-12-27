<script setup>
import { Link, useForm } from "@inertiajs/vue3";
import { date, dateTime, money } from "../../lib/format";
import Field from "../../ui/Field.vue";
import PageHead from "../../ui/PageHead.vue";
import Pager from "../../ui/Pager.vue";
import Status from "../../ui/Status.vue";

defineProps({ balance: Number, transactions: Object, withdrawals: Array, payout: Object, minimum: Number, methods: Object });
const form = useForm({ amount: "" });
</script>

<template>
    <PageHead title="Wallet" />
    <div class="mb-6 grid items-start gap-5 lg:grid-cols-2">
        <section class="card p-5">
            <p class="text-mute">{{ balance < 0 ? "You owe the platform" : "You can withdraw" }}</p>
            <p class="num font-sign text-5xl font-bold" :class="balance < 0 ? 'text-rani' : 'text-leaf'">{{ money(Math.abs(balance)) }}</p>
            <p v-if="balance < 0" class="mt-2 text-mute">This is commission on cash you collected yourself. Later sales pay it off, or you can pay the platform directly.</p>
            <p v-else-if="!payout.payout_account" class="mt-3"><Link href="/seller/settings" class="link">Add a payout account</Link> to withdraw.</p>
            <form v-else class="mt-4 grid gap-3" @submit.prevent="form.post('/seller/wallet/withdraw', { preserveScroll: true, onSuccess: () => form.reset() })">
                <Field v-model="form.amount" label="Amount" type="number" required suffix="৳" :hint="`Smallest withdrawal is ${money(minimum)}. It goes to ${methods[payout.payout_method]} ${payout.payout_account}.`" :error="form.errors.amount" />
                <div class="flex gap-2.5"><button class="btn" :disabled="form.processing || balance < minimum">Withdraw</button><button type="button" class="btn-line" :disabled="balance < minimum" @click="form.amount = balance">All of it</button></div>
            </form>
        </section>
        <section class="card p-5"><h2 class="mb-2 text-xl">Withdrawals</h2><p v-if="!withdrawals.length" class="text-mute">None yet.</p><div v-for="w in withdrawals" :key="w.id" class="num flex items-center gap-3 border-b border-line py-2.5 last:border-0"><span class="flex-1"><b>{{ money(w.amount) }}</b><span class="block text-sm text-mute">{{ date(w.created_at) }}, {{ methods[w.method] }} {{ w.account }}<template v-if="w.note"><br />{{ w.note }}</template></span></span><Status :value="w.status" /></div></section>
    </div>
    <h2 class="mb-2 text-xl">Every taka in and out</h2>
    <div class="table-box"><table><thead><tr><th>When</th><th>What</th><th class="text-right">Amount</th></tr></thead><tbody>
        <tr v-for="t in transactions.data" :key="t.id"><td class="num whitespace-nowrap">{{ dateTime(t.created_at) }}</td><td><Link v-if="t.order_id" :href="`/seller/orders/${t.order_id}`" class="link">{{ t.note }}</Link><template v-else>{{ t.note }}</template></td><td class="num text-right font-bold" :class="t.amount < 0 ? 'text-rani' : 'text-leaf'">{{ t.amount > 0 ? "+" : "" }}{{ money(t.amount) }}</td></tr>
        <tr v-if="!transactions.data.length"><td colspan="3" class="text-mute">Your first delivered order shows up here.</td></tr>
    </tbody></table></div>
    <Pager :data="transactions" />
</template>
