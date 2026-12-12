<script setup lang="ts">
import { computed, ref } from "vue";
import {
  Check,
  ArrowRight,
  ArrowLeft,
  Lock,
  LockOpen,
  Layers,
  Shuffle,
  Send,
  ScanEye,
  Search,
  CircleCheck,
} from "@lucide/vue";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { Input } from "@/components/ui/input";
import {
  Select,
  SelectTrigger,
  SelectValue,
  SelectContent,
  SelectItem,
} from "@/components/ui/select";
import { Progress } from "@/components/ui/progress";
import Cover from "@/Cover.vue";
import AudioEditor from "@/components/AudioEditor.vue";
import Upload from "@/components/Upload.vue";
import { useRelease, sample, revoke } from "@/lib/release";
import platforms from "../../../contracts/platforms.json";
import type { State, Action } from "@/data";
const props = defineProps<{ data: State; busy: boolean }>();
const emit = defineEmits<{ send: [Action]; go: [number] }>();
const draft = useRelease();
const query = ref("");
const selected = computed(() =>
  platforms.filter(({ label }) => draft.destinations.includes(label)),
);
const matches = computed(() => {
  const term = query.value.trim().toLowerCase();
  return platforms.filter(({ label }) => label.toLowerCase().includes(term));
});
function selectAll(all: boolean) {
  draft.destinations = all ? platforms.map(({ label }) => label) : [];
  query.value = "";
}
const steps = [
  ["audio", "Audio"],
  ["art", "Artwork"],
  ["distribution", "Distribuție"],
];
const stepIndex = computed(() => steps.findIndex((s) => s[0] === draft.step));
const completed = computed(() => [
  draft.audioReady,
  draft.artworkReady,
  props.data.published,
]);
const done = computed(() => completed.value.filter(Boolean).length);
const artError = ref(""),
  reading = ref(false);
const today = new Date().toLocaleDateString("sv-SE");
const valid = computed(
  () =>
    draft.audioReady &&
    draft.artworkReady &&
    draft.title.trim() &&
    draft.artist.trim() &&
    selected.value.length > 0 &&
    (!draft.date || draft.date >= today),
);
function changeStep(index: number) {
  draft.step = steps[index][0];
  window.scrollTo(0, 0);
}
function choose(mode: "photo" | "lines") {
  revoke(draft.image);
  draft.image = sample.image;
  draft.artMode = mode;
  draft.showTitle = true;
  draft.alternate = false;
  artError.value = "";
}
async function setImage(file: File) {
  const url = URL.createObjectURL(file);
  const img = new Image();
  img.src = url;
  draft.artworkReady = false;
  reading.value = true;
  try {
    if (!/^image\/(png|jpeg|webp)$/.test(file.type)) throw Error();
    await img.decode();
    revoke(draft.image);
    draft.image = url;
    draft.artMode = "upload";
    draft.alternate = false;
    draft.showTitle = false;
    artError.value = "";
  } catch {
    revoke(url);
    artError.value =
      "Imaginea nu a putut fi deschisă. Coperta anterioară a fost păstrată.";
  } finally {
    draft.artworkReady = true;
    reading.value = false;
  }
}
function publish() {
  if (props.data.published) emit("go", 1);
  else if (valid.value) emit("send", { path: "publish" });
}
</script>
<template>
  <div class="stack enter">
    <Tabs v-model="draft.step" class="workflow">
      <TabsList
        class="w-full bg-white border h-auto p-1.5 rounded-2xl"
        aria-label="Etapele lansării"
      >
        <TabsTrigger
          v-for="([value, label], i) of steps"
          :key="value"
          :value="value"
          class="step"
        >
          <span
            ><Check v-if="completed[i]" :size="15" /><template v-else>{{
              i + 1
            }}</template></span
          >{{ label }}
        </TabsTrigger>
      </TabsList>
    </Tabs>
    <div class="grid2 studio" :class="{ editing: draft.step === 'art' }">
      <div class="stack">
        <div class="panel" v-show="draft.step === 'audio'"><AudioEditor /></div>
        <div class="panel stack" v-if="draft.step === 'art'">
          <h2><Layers /> Editor de copertă</h2>
          <div class="grid grid-cols-2 gap-3">
            <Button
              v-for="mode of ['photo', 'lines'] as const"
              :key="mode"
              :disabled="reading"
              :variant="draft.artMode === mode ? 'default' : 'outline'"
              @click="choose(mode)"
              >{{ mode === "photo" ? "Portret" : "Unde" }}</Button
            >
          </div>
          <Upload
            accept="image/png,image/jpeg,image/webp"
            label="Încarcă o copertă"
            hint="JPG, PNG sau WebP · Previzualizare pătrată"
            :disabled="reading"
            @file="setImage"
          />
          <p class="problem" v-if="artError" role="alert">{{ artError }}</p>
          <div class="actions">
            <Button variant="outline" @click="draft.locked = !draft.locked"
              ><Lock v-if="draft.locked" /><LockOpen v-else />{{
                draft.locked ? "Text blocat" : "Text liber"
              }}</Button
            >
            <Button
              variant="secondary"
              :aria-pressed="draft.alternate"
              @click="draft.alternate = !draft.alternate"
              ><Shuffle /> Schimbă paleta</Button
            >
          </div>
          <template v-if="!draft.locked">
            <label class="field"
              >Titlu<Input
                v-model="draft.title"
                maxlength="36"
                placeholder="Numele piesei"
            /></label>
            <div class="actions">
              <label v-if="draft.artMode !== 'lines'" class="inline-label"
                ><input type="checkbox" v-model="draft.showTitle" />Arată
                textul</label
              >
              <Button
                variant="outline"
                @click="
                  draft.position = draft.position === 'top' ? 'bottom' : 'top'
                "
                >Mută textul</Button
              >
            </div>
          </template>
        </div>
        <form
          v-if="draft.step === 'distribution'"
          class="panel stack"
          id="metadata"
          @submit.prevent="publish"
        >
          <h2><Send /> Detaliile lansării</h2>
          <div class="fields">
            <label class="field"
              >Titlu<Input required maxlength="36" v-model="draft.title"
            /></label>
            <label class="field"
              >Artist<Input required maxlength="50" v-model="draft.artist"
            /></label>
            <div class="field">
              Gen muzical
              <Select v-model="draft.genre"
                ><SelectTrigger class="w-full" aria-label="Gen muzical"
                  ><SelectValue
                /></SelectTrigger>
                <SelectContent
                  ><SelectItem
                    v-for="g in [
                      'Alternative',
                      'Pop',
                      'Electronic',
                      'Hip-hop',
                      'Rock',
                      'R&B',
                    ]"
                    :key="g"
                    :value="g"
                    >{{ g }}</SelectItem
                  ></SelectContent
                >
              </Select>
            </div>
            <label class="field"
              >Data lansării<Input
                type="date"
                :min="today"
                v-model="draft.date"
            /></label>
          </div>
          <section v-if="data.published" class="receipt stack">
            <h3><CircleCheck aria-hidden="true" /> Trimis în simulare</h3>
            <p>Doar în demo. Nicio platformă nu a primit fișiere sau date.</p>
            <ul aria-label="Platforme selectate în simulare" class="actions">
              <li v-for="item in selected" :key="item.platform">
                <Check :size="14" aria-hidden="true" /> {{ item.label }}
              </li>
            </ul>
          </section>
          <fieldset v-else :disabled="busy" class="destinations">
            <legend>Platforme de distribuție</legend>
            <p class="hint">
              Simulare locală. Nu trimitem fișiere sau date către platforme.
              Fără o dată aleasă, simulăm lansarea imediată.
            </p>
            <label class="search">
              <Search :size="17" aria-hidden="true" />
              <Input
                v-model="query"
                type="search"
                aria-label="Caută o platformă"
                placeholder="Caută o platformă"
                class="pl-10 h-11"
                @keydown.enter.prevent
              />
            </label>
            <div class="actions picker-tools">
              <span role="status"
                >{{ selected.length }} din
                {{ platforms.length }} selectate</span
              >
              <button
                type="button"
                @click="selectAll(selected.length !== platforms.length)"
              >
                {{
                  selected.length === platforms.length
                    ? "Deselectează toate"
                    : "Selectează toate"
                }}
              </button>
            </div>
            <div class="platforms" :key="query">
              <label v-for="item in matches" :key="item.platform">
                <input
                  type="checkbox"
                  :value="item.label"
                  v-model="draft.destinations"
                />
                {{ item.label }}
              </label>
              <p v-if="!matches.length" role="status">
                Nicio platformă găsită.
              </p>
            </div>
          </fieldset>
          <p v-if="!valid" class="problem" role="alert">
            Verifică piesa, coperta, titlul, artistul și data. Alege cel puțin o
            platformă.
          </p>
        </form>
        <div class="actions">
          <Button
            v-if="stepIndex"
            variant="outline"
            @click="changeStep(stepIndex - 1)"
            ><ArrowLeft /> Înapoi</Button
          >
          <Button
            v-if="stepIndex < 2"
            size="lg"
            class="ml-auto"
            @click="changeStep(stepIndex + 1)"
            >Continuă la {{ steps[stepIndex + 1][1] }} <ArrowRight
          /></Button>
          <Button
            v-else
            size="lg"
            form="metadata"
            type="submit"
            :disabled="busy || !valid"
            >{{ data.published ? "Deschide Jackpot" : "Publică în demo"
            }}<ArrowRight
          /></Button>
        </div>
      </div>
      <div class="panel stack preview">
        <div class="between">
          <h3><ScanEye /> Previzualizare</h3>
          <Badge variant="secondary">{{
            data.published ? "Publicat în demo" : "Ciornă"
          }}</Badge>
        </div>
        <div class="artwork">
          <Cover :title="draft.title" :artist="draft.artist" />
        </div>
        <div class="text-center wrap-anywhere">
          <strong class="text-2xl tracking-tight">{{ draft.title }}</strong>
          <p>{{ draft.artist }} · Single · {{ draft.genre }}</p>
        </div>
        <div class="between hint">
          <b>Progresul lansării</b><span>{{ done }} din 3</span>
        </div>
        <Progress
          aria-label="Progresul lansării"
          :model-value="(done / 3) * 100"
          class="-mt-2"
        />
      </div>
    </div>
  </div>
</template>
<style scoped>
.destinations {
  min-width: 0;
  border-top: 1px solid var(--border);
}
.destinations legend {
  padding-right: 12px;
  font-weight: 800;
  font-size: 17px;
  margin-bottom: 8px;
}
.search {
  display: block;
  position: relative;
  margin-top: 14px;
}
.search svg {
  position: absolute;
  top: 13px;
  left: 13px;
  color: var(--deep-blue);
}
.picker-tools {
  gap: 0 12px;
  font-size: 13px;
  font-weight: 700;
  padding-block: 6px;
  font-variant-numeric: tabular-nums;
}
.picker-tools button {
  min-height: 44px;
  color: var(--deep-blue);
  text-decoration: underline;
  text-underline-offset: 3px;
}
.platforms {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr));
  gap: 7px;
  max-height: min(36svh, 310px);
  overflow: auto;
  padding: 4px;
  margin: -4px;
  scrollbar-color: var(--light-blue) transparent;
}
.platforms label,
.receipt li {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 8px 10px;
  border-radius: 9px;
  font-size: 13px;
  font-weight: 700;
}
.platforms label {
  min-height: 44px;
  cursor: pointer;
  border: 1px solid var(--border);
  transition:
    background-color 0.18s,
    border-color 0.18s;
}
.platforms label:has(:checked) {
  background: var(--ice-blue);
  border-color: var(--light-blue);
  color: var(--deep-blue);
}
.platforms input {
  flex: none;
}
.platforms label:is(:hover, :focus-within) {
  border-color: var(--ring);
}
.receipt {
  background: var(--navy);
  padding: 18px;
  border-radius: var(--radius);
  gap: 10px;
  color: white;
}
.receipt h3 svg,
.receipt li svg {
  color: #91edda;
}
.receipt p {
  color: #c0d7f4;
}
.receipt ul {
  justify-content: flex-start;
  gap: 6px;
}
.receipt li {
  background: var(--sidebar-accent);
}

.step {
  height: 48px;
  transition:
    background-color 0.24s,
    color 0.24s;
  display: flex;
  gap: 12px;
  border-radius: 12px;
  font-weight: 750;
  color: var(--muted-foreground);
}
.step span {
  height: 24px;
  width: 24px;
  display: grid;
  place-items: center;
  background: var(--ice-blue);
  color: var(--deep-blue);
  border-radius: 50%;
  font-size: 12px;
}
.step[data-state="active"] {
  background: var(--navy);
  color: white;
}
.step[data-state="active"] span {
  background: var(--light-blue);
}
.artwork {
  border-radius: 14px;
  width: min(100%, 328px);
  margin: auto;
  box-shadow: 0 10px 24px #101f3e20;
}
.field {
  display: grid;
  gap: 8px;
  font-weight: 700;
  min-width: 0;
  grid-template-columns: minmax(0, 1fr);
}
.fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}
input[type="checkbox"] {
  accent-color: var(--deep-blue);
  width: 17px;
  height: 17px;
}
@media (prefers-reduced-motion: no-preference) {
  .studio > .stack > .panel,
  .receipt {
    animation: sleeve-rise 0.34s var(--sleeve-ease);
  }
  .step[data-state="active"] span {
    animation: sleeve-land 0.36s var(--sleeve-ease);
  }
}
@media (max-width: 380px) {
  .workflow .step span {
    display: none;
  }
}
@media (min-width: 761px) {
  .preview {
    position: sticky;
    top: 20px;
  }
}
@media (max-width: 760px) {
  .step {
    gap: 5px;
    font-size: 12px;
    padding: 0 4px;
    height: 44px;
  }
  .step span {
    width: 18px;
    height: 18px;
  }
  .artwork {
    width: min(60%, 240px);
  }
  .studio.editing .preview {
    order: -1;
  }
}
@media (max-width: 500px) {
  .fields {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
