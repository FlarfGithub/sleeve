<script setup lang="ts">
import { ref, onDeactivated } from "vue";
import { Play, Pause } from "@lucide/vue";
import { toast } from "vue-sonner";
import { time } from "@/lib/release";
defineProps<{ src: string; title: string; seek?: boolean }>();
const playing = defineModel<boolean>("playing", { default: false });
const audio = ref<HTMLAudioElement>(),
  current = ref(0),
  duration = ref(0);
function toggle() {
  const el = audio.value!;
  if (!el.paused) el.pause();
  else
    el.play().catch(() =>
      toast.error("Redarea audio a eșuat. Verifică piesa din Studio."),
    );
}
onDeactivated(() => audio.value?.pause());
</script>
<template>
  <audio
    ref="audio"
    :src="src"
    preload="metadata"
    @play="playing = true"
    @pause="playing = false"
    @emptied="
      playing = false;
      current = 0;
      duration = 0;
    "
    @timeupdate="
      current = ($event.currentTarget as HTMLAudioElement).currentTime
    "
    @loadedmetadata="
      duration = ($event.currentTarget as HTMLAudioElement).duration
    "
  ></audio>
  <button
    class="play shrink-0"
    :aria-label="(playing ? 'Pauză ' : 'Redă ') + title"
    @click="toggle"
  >
    <Pause v-if="playing" /><Play v-else />
  </button>
  <template v-if="seek">
    <input
      type="range"
      min="0"
      :max="duration"
      step="0.1"
      :value="current"
      aria-label="Poziție în piesă"
      class="min-w-0 flex-1 accent-chart-1"
      @input="
        audio!.currentTime = Number(($event.target as HTMLInputElement).value)
      "
    />
    <span class="text-xs tabular-nums"
      >{{ time(current) }} / {{ time(duration) }}</span
    >
  </template>
</template>
