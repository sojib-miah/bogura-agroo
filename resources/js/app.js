import { createApp, h } from "vue";
import { createInertiaApp } from "@inertiajs/vue3";
import { num, ready, t } from "./lib/i18n";
import ShopLayout from "./Layouts/ShopLayout.vue";

const pages = import.meta.glob("./Pages/**/*.vue");
const panel = () => import("./Layouts/PanelLayout.vue");
const site = document.body.dataset.site;

const start = () => createInertiaApp({
    title: (title) => (title ? `${title} · ${site}` : site),

    resolve: async (name) => {
        const page = (await pages[`./Pages/${name}.vue`]()).default;

        // Sellers and admins get the panel; it is a separate download that customers never pay for
        if (page.layout === undefined) {
            page.layout = /^(Seller|Admin)\//.test(name) ? (await panel()).default : ShopLayout;
        }
        return page;
    },

    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mixin({ methods: { t, num } }).mount(el);
    },

    progress: { color: "#ffb81c", showSpinner: false },
});

ready.finally(start);
