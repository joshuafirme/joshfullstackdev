import "../css/app.css";
import "@fontsource/manrope/400.css";
import "@fontsource/manrope/500.css";
import "@fontsource/manrope/600.css";
import "@fontsource/manrope/700.css";
import "@fontsource/jetbrains-mono/400.css";
import { createSSRApp, createApp, h } from "vue";
import { createInertiaApp } from "@inertiajs/vue3";

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob("./pages/**/*.vue");
        return pages["./pages/" + name + ".vue"]();
    },
    setup({ el, App, props, plugin }) {
        (el.hasChildNodes() ? createSSRApp : createApp)({
            render: () => h(App, props),
        })
            .use(plugin)
            .mount(el);
    },
    progress: { color: "#2DD4BF", showSpinner: false },
});
