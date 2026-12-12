<script setup lang="ts">
import {
  ref,
  computed,
  onMounted,
  onUnmounted,
  toRaw,
  defineAsyncComponent,
  h,
  watch,
} from "vue";
import {
  Disc3,
  Clapperboard,
  ArrowUpRight,
  ArrowLeft,
  Bell,
  Menu,
  Ticket,
  Users,
  AudioLines,
  X,
} from "@lucide/vue";
import { toast } from "vue-sonner";
import { api, mock, type State, type Action } from "./data";
import { provideRelease } from "@/lib/release";
import { Button } from "@/components/ui/button";
import { Toaster } from "@/components/ui/sonner";
import { TooltipProvider } from "@/components/ui/tooltip";
import {
  Sheet,
  SheetContent,
  SheetTitle,
  SheetDescription,
  SheetTrigger,
} from "@/components/ui/sheet";
import {
  DropdownMenu,
  DropdownMenuTrigger,
  DropdownMenuContent,
  DropdownMenuLabel,
  DropdownMenuItem,
} from "@/components/ui/dropdown-menu";
import AccountMenu from "@/components/auth/AccountMenu.vue";
import Navigation from "@/components/Navigation.vue";
import PageSkeleton from "@/components/PageSkeleton.vue";
import Checkout from "@/components/Checkout.vue";
import Overview from "./screens/Overview.vue";
import "./style.css";

const props = defineProps<{ initial: State; offline?: boolean }>();
const store = props.offline ? mock(toRaw(props.initial)) : api;
const state = ref(props.initial);
const draft = provideRelease(props.initial);
const pages = [
  "Overview",
  "Release Studio",
  "Jackpot AI",
  "Artist Hub",
  "Sleeve Tickets",
  "Pagina artistei",
];
const routes = ["overview", "studio", "jackpot", "hub", "tickets", "artist"];
const readPage = () => Math.max(0, routes.indexOf(location.hash.slice(1))) - 1;
const page = ref(readPage());
const views = [
  () => import("./screens/Studio.vue"),
  () => import("./screens/Jackpot.vue"),
  () => import("./screens/Hub.vue"),
  () => import("./screens/Tickets.vue"),
].map((loader, i) =>
  defineAsyncComponent<import("vue").Component>({
    loader,
    delay: 0,
    loadingComponent: () => h(PageSkeleton, { page: i }),
    errorComponent: () =>
      h("div", { role: "alert", class: "problem" }, [
        "Pagina nu s-a încărcat. ",
        h("button", { onClick: () => location.reload() }, "Reîncarcă"),
      ]),
  }),
);
const isPublic = computed(() => page.value === 4);
const menu = ref(false),
  seen = ref(false);
const source = ref<number>(),
  error = ref(""),
  busy = ref(false);
const tierId = ref<number>(),
  confirmed = ref(false);
const tier = computed(() =>
  state.value.tiers.find((t) => t.id === tierId.value),
);
const demandCount = computed(() =>
  Object.values(state.value.demands).reduce((a, b) => a + b, 0),
);
watch(page, () => (document.title = pages[page.value + 1] + " · Sleeve"), {
  immediate: true,
});
function navigate() {
  menu.value = false;
  tierId.value = undefined;
  page.value = readPage();
  if (page.value < 2) source.value = undefined;
  window.scrollTo(0, 0);
}
function go(index: number, id?: number) {
  if (id !== undefined) source.value = id;
  const hash = "#" + routes[index + 1];
  if (location.hash !== hash) history.pushState(null, "", hash);
  navigate();
}
function checkout(id: number) {
  confirmed.value = false;
  tierId.value = id;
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
  }
}
onMounted(() => {
  window.addEventListener("hashchange", navigate);
  if (!props.offline) {
    timer = window.setInterval(() => {
      if (
        !busy.value &&
        !document.hidden &&
        (page.value >= 2 || page.value === -1 || error.value)
      )
        refresh();
    }, 3000);
  }
});
onUnmounted(() => {
  clearInterval(timer);
  window.removeEventListener("hashchange", navigate);
});
async function send(action: Action) {
  if (busy.value) return;
  version++;
  busy.value = true;
  error.value = "";
  try {
    state.value = await store.send(action);
    seen.value = false;
    if (action.path === "publish") {
      toast.success("Lansare publicată în demo.", {
        description: `Trimis în simulare: ${draft.destinations.length > 2 ? `${draft.destinations.length} platforme` : draft.destinations.join(", ")}. Nicio trimitere reală.`,
        action: {
          label: "Detalii",
          onClick: () => {
            draft.step = "distribution";
            go(0);
          },
        },
      });
      go(1);
    }
    if (action.path === "reservations") {
      confirmed.value = true;
      toast.success("Rezervare înregistrată.");
    }
    if (action.path === "demands")
      toast.success("Cerere înregistrată.", {
        description: "Fiecare adresă este numărată o singură dată pe oraș.",
      });
  } catch (e) {
    toast.error((e as Error).message);
    if (!props.offline) void refresh();
  } finally {
    busy.value = false;
  }
}
</script>
<template>
  <TooltipProvider :delay-duration="200">
    <div class="shell">
      <aside v-if="!isPublic" class="sidebar">
        <Navigation
          :page="page"
          :artist="state.artist"
          :offline="offline"
          @go="go"
        />
      </aside>
      <div :class="{ 'main-shell': !isPublic }">
        <main class="wrap" :class="{ public: isPublic }">
          <header class="heading" v-if="!isPublic">
            <div class="inline-label">
              <Sheet v-model:open="menu">
                <SheetTrigger as-child
                  ><Button
                    variant="ghost"
                    size="icon"
                    class="mobile-menu -ml-2"
                    aria-label="Meniu"
                    ><Menu class="size-6" /></Button
                ></SheetTrigger>
                <SheetContent
                  side="left"
                  class="max-w-72 bg-navy text-white border-none overflow-auto gap-0"
                >
                  <SheetTitle class="sr-only">Meniu Sleeve</SheetTitle
                  ><SheetDescription class="sr-only"
                    >Navigare între module</SheetDescription
                  >
                  <Navigation
                    :page="page"
                    :artist="state.artist"
                    :offline="offline"
                    @go="go"
                  />
                </SheetContent>
              </Sheet>
              <h1 :key="page" aria-live="polite">
                {{ pages[page + 1]
                }}<span v-if="page === -1" class="heading-dot">.</span>
              </h1>
            </div>
            <div class="inline-label">
              <AccountMenu v-if="!offline" />
              <DropdownMenu
                @update:open="
                  (open) => {
                    if (open) seen = true;
                  }
                "
              >
                <DropdownMenuTrigger as-child
                  ><Button
                    aria-label="Notificări"
                    variant="outline"
                    size="icon-lg"
                    class="bell"
                    ><Bell class="size-[19px]" /><i v-if="!seen"></i></Button
                ></DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="max-w-[90vw] p-2">
                  <DropdownMenuLabel>Activitate recentă</DropdownMenuLabel>
                  <DropdownMenuItem @select="go(0)"
                    ><AudioLines />{{ draft.title }} ·
                    {{
                      state.published ? "Publicat în demo" : "Ciornă"
                    }}</DropdownMenuItem
                  >
                  <DropdownMenuItem @select="go(3)"
                    ><Users />{{ demandCount }} cereri de
                    concert</DropdownMenuItem
                  >
                  <DropdownMenuItem @select="go(3)"
                    ><Ticket />{{ state.event.venue }} ·
                    {{ state.event.funded }} € din
                    {{ state.event.target }} €</DropdownMenuItem
                  >
                </DropdownMenuContent>
              </DropdownMenu>
              <Button
                size="lg"
                class="public-button"
                aria-label="Pagina artistei"
                @click="go(4)"
                ><span>Pagina artistei</span><ArrowUpRight class="size-[18px]"
              /></Button>
            </div>
          </header>
          <div class="between py-5" v-else>
            <Button size="sm" variant="ghost" @click="go(2)"
              ><ArrowLeft /> Artist Hub</Button
            >
            <span class="hint">Pagină publică · Demo</span>
          </div>
          <div role="alert" v-if="error" class="problem between mb-5">
            {{ error
            }}<button aria-label="Închide" @click="error = ''"><X /></button>
          </div>
          <nav
            v-if="!offline && (page === 0 || page === -1)"
            class="engine-links"
            aria-label="Editoare media"
          >
            <a href="/album-demo"><Disc3 :size="18" /> Editor album</a>
            <a href="/jackpot-demo"
              ><Clapperboard :size="18" /> Export video A/B</a
            >
          </nav>
          <KeepAlive>
            <Overview
              key="overview"
              v-if="page === -1"
              :data="state"
              @go="go"
            />
            <component
              v-else
              :key="page"
              :is="views[isPublic ? 2 : page]"
              :data="state"
              :busy="busy"
              :public-view="isPublic"
              @go="go"
              @send="send"
              @checkout="checkout"
            />
          </KeepAlive>
        </main>
      </div>
    </div>
    <Checkout
      v-if="tier"
      :tier="tier"
      :event="state.event"
      :busy="busy"
      :confirmed="confirmed"
      :public-view="isPublic"
      @close="tierId = undefined"
      @tickets="go(3)"
      @confirm="
        send({ path: 'reservations', tierId: tier!.id, sourceVideoId: source })
      "
    />
    <Toaster position="bottom-center" close-button />
  </TooltipProvider>
</template>
<style scoped>
.bell {
  position: relative;
  background: white;
  box-shadow: none;
}
.bell i {
  position: absolute;
  background: var(--chart-1);
  width: 9px;
  height: 9px;
  border: 1.5px solid white;
  right: 9px;
  top: 8px;
  border-radius: 50%;
}
.public {
  max-width: 1170px;
}
@media (min-width: 961px) {
  .mobile-menu {
    display: none;
  }
}
@media (max-width: 620px) {
  h1 {
    font-size: 1.375rem;
  }
  .heading {
    gap: 6px;
  }
  .public-button span {
    display: none;
  }
  .public-button {
    width: 38px;
    height: 38px;
    padding: 0;
  }
  .inline-label {
    gap: 6px;
  }
}
</style>
