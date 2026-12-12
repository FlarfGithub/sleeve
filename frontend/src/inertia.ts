import { createInertiaApp } from "@inertiajs/vue3";
import { createApp, h, defineComponent, type DefineComponent } from "vue";
import App from "./App.vue";
import Marketing from "./pages/Marketing.vue";
import Auth from "./pages/Auth.vue";
import Workspace from "./pages/Workspace.vue";
import Hub from "./pages/Hub.vue";
import PublicEvent from "./pages/PublicEvent.vue";
import TicketsWorkspace from "./pages/TicketsWorkspace.vue";
import "./style.css";

// The hash routes belong to the same workspace. Keep its local media and
// editor state mounted when Inertia restores a page from browser history.
const SleevePage: DefineComponent = defineComponent({
  layout: App,
  render: () => null,
});

createInertiaApp({
  resolve: (name) => {
    const pages = { Sleeve: SleevePage, Marketing, Auth, Workspace, Hub, PublicEvent, TicketsWorkspace };
    const page = pages[name as keyof typeof pages];
    if (!page) throw new Error("Unknown page: " + name);
    return page as unknown as DefineComponent;
  },
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el!);
  },
});
