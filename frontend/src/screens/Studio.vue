<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount, onDeactivated } from "vue";
import {
  Play,
  Pause,
  Upload,
  Lock,
  LockOpen,
  ArrowRight,
  Disc3,
  Layers,
  Shuffle,
} from "@lucide/vue";
import WaveSurfer from "wavesurfer.js";
import Cover from "../Cover.vue";
import type { State, Action } from "../data";
import audio from "../demo.mp3";
defineProps<{ data: State; busy: boolean }>();
defineEmits<{ send: [Action] }>();
const wave = ref<HTMLElement>(),
  playing = ref(false),
  duration = ref(0),
  progress = ref(0),
  filename = ref("unde-scurte.mp3"),
  alternate = ref(false),
  locked = ref(true),
  failed = ref(false);
let player: WaveSurfer;
const time = (s: number) =>
  Math.floor(s / 60) + ":" + String(Math.floor(s % 60)).padStart(2, "0");
onMounted(() => {
  player = WaveSurfer.create({
    container: wave.value!,
    waveColor: "#262621",
    progressColor: "#fc5024",
    cursorColor: "#fc5024",
    barWidth: 3,
    barGap: 2,
    barRadius: 2,
    height: 110,
    normalize: true,
    url: audio,
  });
  player.on("play", () => (playing.value = true));
  player.on("pause", () => (playing.value = false));
  player.on("ready", (s) => (duration.value = s));
  player.on("timeupdate", (s) => (progress.value = s));
  player.on("error", () => (failed.value = true));
});
onDeactivated(() => player.pause());
onBeforeUnmount(() => player.destroy());
async function upload(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0];
  if (!file) return;
  filename.value = file.name;
  failed.value = false;
  try {
    await player.loadBlob(file);
  } catch {
    failed.value = true;
  }
}
</script>
<template>
  <div class="grid2 studio">
    <section>
      <h2><Disc3 />Piesă audio</h2>
      <div class="track">
        <div class="flex items-center gap-4">
          <button
            class="play"
            :aria-label="playing ? 'Pauză' : 'Redă'"
            @click="player.playPause()"
          >
            <Pause v-if="playing" /><Play v-else />
          </button>
          <div class="min-w-0">
            <h3>{{ data.title }}</h3>
            <p class="truncate">{{ filename }}</p>
          </div>
        </div>
        <div ref="wave" class="my-6"></div>
        <div class="flex justify-between font-mono text-xs">
          <span>{{ time(progress) }}</span
          ><span>{{ time(duration) }}</span>
        </div>
      </div>
      <p v-if="failed">Fișierul nu poate fi redat.</p>
      <label class="upload"
        ><Upload /> Încarcă altă piesă<input
          type="file"
          accept="audio/*"
          class="sr-only"
          @change="upload"
      /></label>
      <p class="text-center">Previzualizare locală · WAV sau MP3</p>
    </section>
    <section>
      <h2><Layers />Copertă</h2>
      <Cover
        :title="data.title"
        :artist="data.artist"
        :alternate="alternate"
        :free="!locked && alternate"
      />
      <div class="flex items-center justify-between mt-5 flex-wrap gap-2">
        <button @click="locked = !locked">
          <Lock v-if="locked" /><LockOpen v-else />{{
            locked ? "Text blocat" : "Text liber"
          }}</button
        ><button @click="alternate = !alternate"><Shuffle />Paletă</button>
      </div>
    </section>
  </div>
  <footer>
    <span>Single · {{ data.artist }}</span
    ><button
      class="primary"
      :disabled="busy"
      @click="$emit('send', { path: 'publish' })"
    >
      {{ data.published ? "Deschide Jackpot" : "Publică în demo" }}
      <ArrowRight />
    </button>
  </footer>
</template>
