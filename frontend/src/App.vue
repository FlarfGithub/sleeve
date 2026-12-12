<script setup lang="ts">
import { ref, onMounted, onUnmounted, toRaw } from "vue";
import {
  Disc3,
  AudioLines,
  Clapperboard,
  Globe,
  Ticket,
  RotateCcw,
} from "@lucide/vue";
import { api, mock, type State, type Action } from "./data";
import Studio from "./screens/Studio.vue";
import Jackpot from "./screens/Jackpot.vue";
import Hub from "./screens/Hub.vue";
import Tickets from "./screens/Tickets.vue";
import AccountMenu from "./components/auth/AccountMenu.vue";
import "./style.css";

const props = defineProps<{ initial: State; offline?: boolean }>();
const store = props.offline ? mock(toRaw(props.initial)) : api;
const state = ref(props.initial);
const tabs = [
  { name: "Studio", icon: AudioLines, title: "Studio lansare", view: Studio },
  { name: "Jackpot", icon: Clapperboard, title: "Jackpot AI", view: Jackpot },
  { name: "Artist Hub", icon: Globe, title: "Artist Hub", view: Hub },
  { name: "Tickets", icon: Ticket, title: "Sleeve Tickets", view: Tickets },
];
const page = ref(0),
  source = ref<number>(),
  error = ref(""),
  notice = ref(""),
  busy = ref(false);
function go(index: number, id?: number) {
  page.value = index;
  notice.value = "";
  if (id) source.value = id;
  window.scrollTo(0, 0);
}
let version = 0,
  timer: number;
async function refresh() {
  const ticket = ++version;
  try {
    const data = await store.load();
    if (ticket === version) {
      state.value = data;
      error.value = "";
    }
  } catch {
    if (ticket === version)
      error.value = "Conexiunea cu API-ul a eșuat. Verifică serverul Laravel.";
  } finally {
    if (ticket === version) busy.value = false;
  }
}
onMounted(() => {
  if (!props.offline) {
    timer = window.setInterval(() => {
      if (!busy.value && (page.value >= 2 || error.value)) refresh();
    }, 3000);
  }
});
onUnmounted(() => clearInterval(timer));
async function send(action: Action) {
  if (busy.value) return;
  version++;
  busy.value = true;
  notice.value = "";
  error.value = "";
  try {
    state.value = await store.send(action);
    if (action.path === "publish") go(1);
    if (action.path === "reservations") {
      go(3);
      notice.value = "Rezervare înregistrată.";
    }
    if (action.path === "demands") notice.value = "Cerere înregistrată.";
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
function reset() {
  location.reload();
}
</script>
<template>
  <header>
    <div class="wrap flex items-center justify-between gap-4 flex-wrap">
      <strong class="logo"><i></i>sleeve</strong>
      <nav>
        <button
          v-for="(tab, i) in tabs"
          :key="tab.name"
          :class="{ active: page === i }"
          @click="go(i)"
        >
          <component :is="tab.icon" />{{ tab.name }}
        </button>
      </nav>
      <div class="flex items-center gap-3">
        <AccountMenu v-if="!offline" />
        <button v-if="offline" title="Resetează demo" @click="reset">
          <RotateCcw /> Demo local</button
        ><span v-else>API</span><b class="avatar">MV</b>
      </div>
    </div>
  </header>
  <main class="wrap">
    <div class="heading">
      <div>
        <small>{{ state.artist }} &nbsp; / &nbsp; {{ state.title }}</small>
        <h1>{{ tabs[page].title }}</h1>
      </div>
      <span class="tag"
        >{{ state.published ? "Publicat în demo" : "Ciornă" }}
      </span>
    </div>
    <nav v-if="!offline && page === 0" class="engine-links" aria-label="Editoare media">
      <a href="/album-demo"><Disc3 :size="18" /> Editor album</a>
      <a href="/jackpot-demo"><Clapperboard :size="18" /> Export video A/B</a>
    </nav>
    <p role="alert" v-if="error">{{ error }}</p>
    <p v-if="notice" role="status">{{ notice }}</p>
    <KeepAlive
      ><component
        :is="tabs[page].view"
        :data="state"
        :busy="busy"
        :source="source"
        @go="go"
        @send="send"
    /></KeepAlive>
  </main>
</template>
