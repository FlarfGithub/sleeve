import { createApp } from "vue";
import App from "./App.vue";
import { api } from "./data";
import demo from "../../contracts/demo.json";

async function start() {
  const offline = import.meta.env.MODE !== "api";
  const initial = offline ? demo : await api.load();
  createApp(App, { initial, offline }).mount("#app");
}
start().catch(() => {
  document.getElementById("app")!.textContent =
    "API indisponibil. Pornește Laravel și reîncarcă pagina.";
});
