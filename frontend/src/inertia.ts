import { createInertiaApp, usePage } from "@inertiajs/vue3";
import { createApp, h, defineComponent } from "vue";
import App from "./App.vue";
createInertiaApp({
  resolve: () =>
    defineComponent({
      setup() {
        const page = usePage<{ initial: import("./data").State }>();
        return () => h(App, { initial: page.props.initial });
      },
    }),
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el!);
  },
});
