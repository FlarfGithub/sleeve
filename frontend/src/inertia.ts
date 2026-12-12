import { createInertiaApp } from "@inertiajs/vue3";
import { createApp, h, defineComponent, type DefineComponent } from "vue";
import App from "./App.vue";

// The hash routes belong to the same workspace. Keep its local media and
// editor state mounted when Inertia restores a page from browser history.
const SleevePage: DefineComponent = defineComponent({
  layout: App,
  render: () => null,
});

createInertiaApp({
  resolve: () => SleevePage,
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el!);
  },
});
