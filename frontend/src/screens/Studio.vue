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
import { useRelease, stores, sample, revoke } from "@/lib/release";
import type { State, Action } from "@/data";
const props = defineProps<{ data: State; busy: boolean }>();
const emit = defineEmits<{ send: [Action]; go: [number] }>();
const draft = useRelease();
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
    draft.destinations.length &&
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
          <p class="hint">
            Lasă data liberă pentru lansare imediată. Metadatele și destinațiile
            sunt locale. Publicarea salvează doar starea demo.
          </p>
          <div>
            <h3>Platforme de distribuție</h3>
            <label
              v-for="platform of stores"
              :key="platform"
              class="row cursor-pointer"
            >
              <span class="inline-label"
                ><input
                  type="checkbox"
                  :value="platform"
                  v-model="draft.destinations"
                />{{ platform }}</span
              >
              <Badge
                :variant="
                  draft.destinations.includes(platform)
                    ? 'secondary'
                    : 'outline'
                "
                >{{
                  !draft.destinations.includes(platform)
                    ? "Exclus"
                    : data.published
                      ? "Simulare"
                      : "Selectat"
                }}</Badge
              >
            </label>
          </div>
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
.step {
  height: 48px;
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
    height: 42px;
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
