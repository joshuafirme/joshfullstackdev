import "../css/app.css";
import "@fontsource/manrope/400.css";
import "@fontsource/manrope/500.css";
import "@fontsource/manrope/600.css";
import "@fontsource/manrope/700.css";
import "@fontsource/jetbrains-mono/400.css";
import { createSSRApp, createApp, h } from "vue";
import { createInertiaApp, router } from "@inertiajs/vue3";

// Clear any public-page analytics runtime before entering the private admin app.
router.on("before", (event) => {
    const target = event.detail.visit.url;
    const privatePath = (path) => /^\/admin(?:\/|$)/.test(path);
    if (
        target.origin === window.location.origin &&
        privatePath(target.pathname) !== privatePath(window.location.pathname)
    ) {
        window.location.assign(target.href);
        return false;
    }
});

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
